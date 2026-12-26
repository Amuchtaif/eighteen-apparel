<?php

namespace App\Http\Controllers;

use App\Models\WorkShift;
use Core\Auth;
use Core\Request;
use Core\Response;

class WorkShiftController extends Controller
{
    private function requireManage(Request $request): void
    {
        $user = Auth::user();
        if (!$user || !$user->can('attendance.manage')) {
            $msg = 'Akses ditolak: Anda tidak memiliki izin (attendance.manage).';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    public function index(): void
    {
        $shifts = WorkShift::paginateQuery('SELECT *', 'FROM work_shifts', '1=1', [], 'ORDER BY id ASC', 10);
        view('work-shifts.index', compact('shifts'));
    }

    public function store(Request $request): void
    {
        $this->requireManage($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'late_tolerance_minutes' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        WorkShift::create($validated);

        redirect_route('work-shifts.index', [], ['success' => 'Shift Kerja berhasil ditambahkan.']);
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $workShift = WorkShift::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required|date_format:H:i:s,H:i',
            'end_time' => 'required|date_format:H:i:s,H:i',
            'late_tolerance_minutes' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $workShift->update($validated);

        redirect_route('work-shifts.index', [], ['success' => 'Shift Kerja berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $workShift = WorkShift::findOrFail($id);
        if ($workShift->employeesCount() > 0) {
            redirect_route('work-shifts.index', [], ['error' => 'Gagal menghapus Shift Kerja karena masih digunakan oleh pegawai.']);
        }
        $workShift->delete();
        redirect_route('work-shifts.index', [], ['success' => 'Shift Kerja berhasil dihapus.']);
    }
}
