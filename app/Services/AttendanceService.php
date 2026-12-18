<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Office;
use Core\Database;
use Core\DateTimeHelper;
use Exception;

class AttendanceService
{
    /**
     * Validate GPS coordinate format, range, and reject uninitialized (0, 0) coordinates.
     *
     * @throws Exception
     */
    public static function validateCoordinates(float $lat, float $lng): void
    {
        if (!is_finite($lat) || !is_finite($lng)) {
            throw new Exception('Koordinat GPS tidak valid.');
        }

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            throw new Exception('Koordinat GPS berada di luar rentang yang valid (latitude -90 s.d. 90, longitude -180 s.d. 180).');
        }

        if (abs($lat) < 0.00001 && abs($lng) < 0.00001) {
            throw new Exception('Koordinat GPS tidak valid (0, 0). Pastikan izin dan layanan lokasi perangkat aktif.');
        }
    }

    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);

        $a = min(1.0, max(0.0, $a));
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($earthRadius * $c);
    }

    private function bypassGeofence(): bool
    {
        return (bool) env('BYPASS_GEOFENCE', false);
    }

    private function clientMetadata(): array
    {
        try {
            $req = request();
            return [
                'ip' => $req->ip(),
                'ua' => $req->userAgent(),
            ];
        } catch (\Throwable) {
            return [
                'ip' => '127.0.0.1',
                'ua' => '',
            ];
        }
    }

    public function checkIn(int $employeeId, float $lat, float $lng, ?string $notes = null, ?int $officeId = null): Attendance
    {
        self::validateCoordinates($lat, $lng);

        $lat = round($lat, 8);
        $lng = round($lng, 8);

        return Database::transaction(function () use ($employeeId, $lat, $lng, $notes, $officeId) {
            $employee = Employee::find($employeeId);
            if (!$employee) {
                throw new Exception('Data karyawan tidak ditemukan.');
            }

            if ($officeId !== null) {
                $office = Office::find($officeId);
                if (!$office) {
                    throw new Exception('Lokasi kantor yang dipilih tidak ditemukan.');
                }
                if (!$office->is_active) {
                    throw new Exception('Lokasi kantor yang dipilih sudah tidak aktif.');
                }
            } else {
                $office = $employee->office;
            }

            $workShift = $employee->workShift;

            if (!$office || !$workShift) {
                throw new Exception('Karyawan belum memiliki penempatan Lokasi atau Shift Kerja.');
            }

            $distance = $this->calculateDistance($lat, $lng, (float) $office->latitude, (float) $office->longitude);
            $isOutsideRadius = $distance > (int) $office->radius_meter;

            if ($isOutsideRadius && !$this->bypassGeofence()) {
                throw new Exception("Anda berada di luar radius kantor {$office->name} ({$distance}m / {$office->radius_meter}m).");
            }

            $locationValidationStatus = ($this->bypassGeofence() && $isOutsideRadius) ? 'bypass' : 'valid';

            $now = now();
            $today = $now->toDateString();
            $existing = Database::fetch(
                'SELECT * FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ? LIMIT 1 FOR UPDATE',
                [$employeeId, $today]
            );

            if ($existing) {
                throw new Exception('Anda sudah melakukan absen masuk hari ini.');
            }

            $shiftStart = DateTimeHelper::parse((string) $workShift->start_time)
                ->setDate($now->year, $now->month, $now->day);
            $lateTolerance = (int) $workShift->late_tolerance_minutes;

            $status = 'Hadir';
            if ($now->greaterThan($shiftStart->copy()->addMinutes($lateTolerance))) {
                $status = 'Terlambat';
            }

            $meta = $this->clientMetadata();
            $cleanNotes = ($notes !== null && trim($notes) !== '') ? trim($notes) : null;

            $attendance = Attendance::create([
                'employee_id' => $employeeId,
                'office_id' => $office->id,
                'work_shift_id' => $employee->work_shift_id,
                'check_in_time' => $now->toDateTimeString(),
                'check_in_latitude' => $lat,
                'check_in_longitude' => $lng,
                'check_in_distance' => $distance,
                'attendance_status' => $status,
                'location_validation_status' => $locationValidationStatus,
                'notes' => $cleanNotes,
                'ip_address' => $meta['ip'],
                'user_agent' => $meta['ua'],
            ]);

            ActivityLog::create([
                'user_id' => $employee->user_id,
                'module' => 'Attendance',
                'action' => 'Check In',
                'description' => "Employee {$employee->employee_code} checked in at lat: {$lat}, lng: {$lng}. Distance: {$distance}m ({$locationValidationStatus}).",
                'ip_address' => $meta['ip'],
            ]);

            AuditLogService::record(
                'attendance.check_in',
                'attendance',
                $attendance->id,
                null,
                [
                    'employee_id' => $employeeId,
                    'employee_code' => $employee->employee_code,
                    'office_id' => $office->id,
                    'office_name' => $office->name,
                    'check_in_time' => $now->toDateTimeString(),
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'distance_meter' => $distance,
                    'office_radius_meter' => (int) $office->radius_meter,
                    'attendance_status' => $status,
                    'location_validation_status' => $locationValidationStatus,
                ],
                null,
                $employee->user_id ? (int) $employee->user_id : null
            );

            return $attendance;
        });
    }

    public function checkOut(int $employeeId, float $lat, float $lng, ?string $notes = null, ?int $officeId = null): Attendance
    {
        self::validateCoordinates($lat, $lng);

        $lat = round($lat, 8);
        $lng = round($lng, 8);

        return Database::transaction(function () use ($employeeId, $lat, $lng, $notes, $officeId) {
            $employee = Employee::find($employeeId);
            if (!$employee) {
                throw new Exception('Data karyawan tidak ditemukan.');
            }

            $now = now();
            $today = $now->toDateString();

            $row = Database::fetch(
                'SELECT * FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ? AND check_out_time IS NULL LIMIT 1 FOR UPDATE',
                [$employeeId, $today]
            );

            if (!$row) {
                throw new Exception('Tidak ditemukan sesi absen masuk yang aktif untuk hari ini.');
            }

            $attendance = Attendance::hydrate($row);

            if ($officeId !== null) {
                $office = Office::find($officeId);
                if (!$office) {
                    throw new Exception('Lokasi kantor yang dipilih tidak ditemukan.');
                }
                if (!$office->is_active) {
                    throw new Exception('Lokasi kantor yang dipilih sudah tidak aktif.');
                }
            } else {
                $office = ($attendance->office_id ? Office::find($attendance->office_id) : null) ?? $employee->office;
            }

            if (!$office) {
                throw new Exception('Karyawan belum memiliki penempatan Lokasi Kantor.');
            }

            $distance = $this->calculateDistance($lat, $lng, (float) $office->latitude, (float) $office->longitude);
            $isOutsideRadius = $distance > (int) $office->radius_meter;

            if ($isOutsideRadius && !$this->bypassGeofence()) {
                throw new Exception("Anda berada di luar radius kantor {$office->name} ({$distance}m / {$office->radius_meter}m).");
            }

            $checkoutValidationStatus = ($this->bypassGeofence() && $isOutsideRadius) ? 'bypass' : 'valid';
            $locationValidationStatus = ($attendance->location_validation_status === 'bypass' || $checkoutValidationStatus === 'bypass')
                ? 'bypass'
                : 'valid';

            $updatedNotes = $attendance->notes;
            if ($notes !== null && trim($notes) !== '') {
                $trimmed = trim($notes);
                $updatedNotes = ($updatedNotes !== null && trim($updatedNotes) !== '')
                    ? $updatedNotes . ' | Checkout: ' . $trimmed
                    : 'Checkout: ' . $trimmed;
            }

            $attendance->update([
                'check_out_time' => $now->toDateTimeString(),
                'check_out_latitude' => $lat,
                'check_out_longitude' => $lng,
                'check_out_distance' => $distance,
                'location_validation_status' => $locationValidationStatus,
                'notes' => $updatedNotes,
            ]);

            $meta = $this->clientMetadata();

            ActivityLog::create([
                'user_id' => $employee->user_id,
                'module' => 'Attendance',
                'action' => 'Check Out',
                'description' => "Employee {$employee->employee_code} checked out at lat: {$lat}, lng: {$lng}. Distance: {$distance}m ({$checkoutValidationStatus}).",
                'ip_address' => $meta['ip'],
            ]);

            AuditLogService::record(
                'attendance.check_out',
                'attendance',
                $attendance->id,
                null,
                [
                    'employee_id' => $employeeId,
                    'employee_code' => $employee->employee_code,
                    'office_id' => $office->id,
                    'office_name' => $office->name,
                    'check_out_time' => $now->toDateTimeString(),
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'distance_meter' => $distance,
                    'office_radius_meter' => (int) $office->radius_meter,
                    'checkout_location_status' => $checkoutValidationStatus,
                    'location_validation_status' => $locationValidationStatus,
                ],
                null,
                $employee->user_id ? (int) $employee->user_id : null
            );

            return $attendance;
        });
    }
}
