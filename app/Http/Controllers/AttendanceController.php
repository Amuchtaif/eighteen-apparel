<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\RbacService;
use Core\Auth;
use Core\Request;
use Core\Response;
use Exception;

class AttendanceController extends Controller
{
    public function index(Request $request): void
    {
        if (!RbacService::canAny(Auth::user(), ['attendance.view', 'attendance.manage'])) {
            Response::abort(403, 'Anda tidak memiliki izin melihat riwayat absensi.');
        }

        $search = trim((string) ($request->input('search') ?? ''));
        $date = trim((string) ($request->input('date') ?? ''));
        $status = trim((string) ($request->input('status') ?? ''));
        $locationStatus = trim((string) ($request->input('location_status') ?? ''));

        $whereClauses = ['1=1'];
        $params = [];

        if ($search !== '') {
            $like = "%{$search}%";
            $whereClauses[] = '(e.employee_code LIKE ? OR u.name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $whereClauses[] = 'DATE(a.check_in_time) = ?';
            $params[] = $date;
        } else {
            $date = '';
        }

        if (in_array($status, ['Hadir', 'Terlambat'], true)) {
            $whereClauses[] = 'a.attendance_status = ?';
            $params[] = $status;
        } else {
            $status = '';
        }

        if (in_array($locationStatus, ['valid', 'bypass'], true)) {
            $whereClauses[] = 'a.location_validation_status = ?';
            $params[] = $locationStatus;
        } else {
            $locationStatus = '';
        }

        $whereSql = implode(' AND ', $whereClauses);

        $attendances = Attendance::paginateQuery(
            'SELECT a.*',
            'FROM attendances a LEFT JOIN employees e ON e.id = a.employee_id LEFT JOIN users u ON u.id = e.user_id',
            $whereSql,
            $params,
            'ORDER BY a.check_in_time DESC',
            10
        );

        if ($request->expectsJson()) {
            Response::json([
                'data' => $attendances->items(),
                'total' => $attendances->total(),
                'current_page' => $attendances->currentPage(),
                'last_page' => $attendances->lastPage(),
            ]);
        }

        view('attendances.index', compact('attendances', 'search', 'date', 'status', 'locationStatus'));
    }

    public function clock(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::abort(403, 'Sesi autentikasi tidak valid. Silakan login kembali.');
        }

        if (!RbacService::canAny($user, ['attendance.create', 'attendance.manage'])) {
            Response::abort(403, 'Anda tidak memiliki izin melakukan absensi.');
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'action' => 'required|in:check_in,check_out',
            'office_id' => 'nullable|exists:offices,id',
            'notes' => 'nullable|string|max:255',
        ]);

        // Derive employee identity strictly from authenticated session, never client input
        $employee = Employee::firstWhere('user_id', Auth::id());
        if (!$employee) {
            $errorMsg = 'Profil karyawan tidak ditemukan untuk akun Anda.';
            if ($request->expectsJson()) {
                Response::json(['status' => 'error', 'message' => $errorMsg], 404);
            }
            Response::back(['error_message' => $errorMsg], true);
        }

        $lat = (float) $request->input('latitude');
        $lng = (float) $request->input('longitude');

        // Reject out-of-range or uninitialized (0, 0) coordinates
        if (
            !is_finite($lat) || !is_finite($lng)
            || $lat < -90.0 || $lat > 90.0
            || $lng < -180.0 || $lng > 180.0
            || (abs($lat) < 0.00001 && abs($lng) < 0.00001)
        ) {
            $errorMsg = 'Koordinat GPS tidak valid atau berada di luar rentang yang diizinkan.';
            if ($request->expectsJson()) {
                Response::json([
                    'status' => 'error',
                    'message' => $errorMsg,
                    'errors' => ['latitude' => [$errorMsg]],
                ], 422);
            }
            Response::back(['error_message' => $errorMsg], true);
        }

        $employeeId = (int) $employee->id;
        $rawNotes = $request->input('notes');
        $notes = (is_string($rawNotes) && trim($rawNotes) !== '') ? trim($rawNotes) : null;
        $action = (string) $request->input('action');
        $officeId = $request->filled('office_id') ? (int) $request->input('office_id') : null;

        try {
            $attendanceService = new AttendanceService();

            if ($action === 'check_in') {
                $attendance = $attendanceService->checkIn($employeeId, $lat, $lng, $notes, $officeId);
                $msg = 'Sukses! Berhasil melakukan absen masuk.';
            } else {
                $attendance = $attendanceService->checkOut($employeeId, $lat, $lng, $notes, $officeId);
                $msg = 'Sukses! Berhasil melakukan absen keluar.';
            }

            if ($request->expectsJson()) {
                Response::json([
                    'status' => 'success',
                    'message' => $msg,
                    'data' => [
                        'id' => $attendance->id,
                        'employee_id' => $attendance->employee_id,
                        'office_id' => $attendance->office_id,
                        'action' => $action,
                        'attendance_status' => $attendance->attendance_status,
                        'location_validation_status' => $attendance->location_validation_status,
                        'check_in_time' => $attendance->check_in_time ? $attendance->check_in_time->toDateTimeString() : null,
                        'check_in_latitude' => $attendance->check_in_latitude,
                        'check_in_longitude' => $attendance->check_in_longitude,
                        'check_in_distance' => $attendance->check_in_distance,
                        'check_out_time' => $attendance->check_out_time ? $attendance->check_out_time->toDateTimeString() : null,
                        'check_out_latitude' => $attendance->check_out_latitude,
                        'check_out_longitude' => $attendance->check_out_longitude,
                        'check_out_distance' => $attendance->check_out_distance,
                    ],
                ], 200);
            }

            redirect_route('employee.dashboard', [], ['success_message' => $msg]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
            Response::back(['error_message' => $e->getMessage()], true);
        }
    }
}
