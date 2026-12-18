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
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($earthRadius * $c);
    }

    private function bypassGeofence(): bool
    {
        return (bool) env('BYPASS_GEOFENCE', false);
    }

    public function checkIn(int $employeeId, float $lat, float $lng, ?string $selfiePath = null, ?string $notes = null, ?int $officeId = null): Attendance
    {
        return Database::transaction(function () use ($employeeId, $lat, $lng, $selfiePath, $notes, $officeId) {
            $employee = Employee::findOrFail($employeeId);

            $office = $officeId ? Office::find($officeId) : null;
            if (!$office) {
                $office = $employee->office;
            }
            $workShift = $employee->workShift;

            if (!$office || !$workShift) {
                throw new Exception('Karyawan belum memiliki penempatan Lokasi atau Shift Kerja.');
            }

            $distance = $this->calculateDistance($lat, $lng, (float) $office->latitude, (float) $office->longitude);

            if ($distance > (int) $office->radius_meter && !$this->bypassGeofence()) {
                throw new Exception("Anda berada di luar radius kantor {$office->name} ({$distance}m / {$office->radius_meter}m).");
            }

            $today = now()->toDateString();
            $existing = Database::fetch(
                'SELECT * FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ? LIMIT 1',
                [$employeeId, $today]
            );

            if ($existing) {
                throw new Exception('Anda sudah melakukan absen masuk hari ini.');
            }

            $now = now();
            $shiftStart = DateTimeHelper::parse((string) $workShift->start_time)
                ->setDate($now->year, $now->month, $now->day);
            $lateTolerance = (int) $workShift->late_tolerance_minutes;

            $status = 'Hadir';
            if ($now->greaterThan($shiftStart->copy()->addMinutes($lateTolerance))) {
                $status = 'Terlambat';
            }

            $attendance = Attendance::create([
                'employee_id' => $employeeId,
                'office_id' => $office->id,
                'work_shift_id' => $employee->work_shift_id,
                'check_in_time' => $now->toDateTimeString(),
                'check_in_latitude' => $lat,
                'check_in_longitude' => $lng,
                'check_in_distance' => $distance,
                'check_in_photo' => $selfiePath,
                'attendance_status' => $status,
                'notes' => $notes,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            ActivityLog::create([
                'user_id' => $employee->user_id,
                'module' => 'Attendance',
                'action' => 'Check In',
                'description' => "Employee {$employee->employee_code} checked in at lat: {$lat}, lng: {$lng}. Distance: {$distance}m.",
                'ip_address' => request()->ip(),
            ]);

            return $attendance;
        });
    }

    public function checkOut(int $employeeId, float $lat, float $lng, ?string $selfiePath = null, ?string $notes = null, ?int $officeId = null): Attendance
    {
        return Database::transaction(function () use ($employeeId, $lat, $lng, $selfiePath, $notes, $officeId) {
            $employee = Employee::findOrFail($employeeId);
            $today = now()->toDateString();

            $row = Database::fetch(
                'SELECT * FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ? AND check_out_time IS NULL LIMIT 1',
                [$employeeId, $today]
            );

            if (!$row) {
                throw new Exception('Tidak ditemukan sesi absen masuk yang aktif untuk hari ini.');
            }

            $attendance = Attendance::hydrate($row);

            $office = $officeId ? Office::find($officeId) : null;
            if (!$office) {
                $office = ($attendance->office_id ? Office::find($attendance->office_id) : null) ?? $employee->office;
            }

            if (!$office) {
                throw new Exception('Karyawan belum memiliki penempatan Lokasi Kantor.');
            }

            $distance = $this->calculateDistance($lat, $lng, (float) $office->latitude, (float) $office->longitude);

            if ($distance > (int) $office->radius_meter && !$this->bypassGeofence()) {
                throw new Exception("Anda berada di luar radius kantor {$office->name} ({$distance}m / {$office->radius_meter}m).");
            }

            $attendance->update([
                'check_out_time' => now()->toDateTimeString(),
                'check_out_latitude' => $lat,
                'check_out_longitude' => $lng,
                'check_out_distance' => $distance,
                'check_out_photo' => $selfiePath,
                'notes' => ($attendance->notes ?? '') . ($notes ? ' | Checkout: ' . $notes : ''),
            ]);

            ActivityLog::create([
                'user_id' => $employee->user_id,
                'module' => 'Attendance',
                'action' => 'Check Out',
                'description' => "Employee {$employee->employee_code} checked out at lat: {$lat}, lng: {$lng}. Distance: {$distance}m.",
                'ip_address' => request()->ip(),
            ]);

            return $attendance;
        });
    }
}
