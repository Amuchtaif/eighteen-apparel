<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Core\Request;
use Core\Response;
use Exception;

class AttendanceController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = '1=1';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where = '(e.employee_code LIKE ? OR u.name LIKE ?)';
            $params = [$like, $like];
        }

        $attendances = Attendance::paginateQuery(
            'SELECT a.*',
            'FROM attendances a LEFT JOIN employees e ON e.id = a.employee_id LEFT JOIN users u ON u.id = e.user_id',
            $where,
            $params,
            'ORDER BY a.check_in_time DESC',
            10
        );

        view('attendances.index', compact('attendances', 'search'));
    }

    public function clock(Request $request): void
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'action' => 'required|in:check_in,check_out',
            'selfie_file' => 'required|image|max:2048',
            'notes' => 'nullable|string|max:255',
            'office_id' => 'nullable|exists:offices,id',
        ]);

        $employee = \App\Models\Employee::firstWhere('user_id', \Core\Auth::id());
        if (!$employee) {
            Response::back(['error_message' => 'Profil karyawan tidak ditemukan untuk akun Anda.'], true);
        }

        $employeeId = (int) $employee->id;
        $lat = (float) $request->input('latitude');
        $lng = (float) $request->input('longitude');
        $notes = $request->input('notes');
        $action = (string) $request->input('action');
        $officeId = $request->input('office_id') ? (int) $request->input('office_id') : null;

        try {
            $attendanceService = new AttendanceService();
            $file = $request->file('selfie_file');
            if (!$file || !$file->isValid()) {
                throw new Exception('Foto selfie wajib dilampirkan untuk validasi absensi.');
            }
            $path = $file->store('attendance');

            if ($action === 'check_in') {
                $attendanceService->checkIn($employeeId, $lat, $lng, $path, $notes, $officeId);
                $msg = 'Sukses! Berhasil melakukan absen masuk.';
            } else {
                $attendanceService->checkOut($employeeId, $lat, $lng, $path, $notes, $officeId);
                $msg = 'Sukses! Berhasil melakukan absen keluar.';
            }

            redirect_route('employee.dashboard', [], ['success_message' => $msg]);
        } catch (Exception $e) {
            Response::back(['error_message' => $e->getMessage()], true);
        }
    }
}
