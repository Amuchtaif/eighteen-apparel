<?php

namespace App\Http\Controllers;

use App\Models\WorkShift;
use Core\Request;

class WorkShiftController extends Controller
{
    public function index(): void
    {
        $shifts = WorkShift::paginateQuery('SELECT *', 'FROM work_shifts', '1=1', [], 'ORDER BY id ASC', 10);
        view('work-shifts.index', compact('shifts'));
    }

    public function store(Request $request): void
    {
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

    public function destroy(int|string $id): void
    {
        $workShift = WorkShift::findOrFail($id);
        if ($workShift->employeesCount() > 0) {
            redirect_route('work-shifts.index', [], ['error' => 'Gagal menghapus Shift Kerja karena masih digunakan oleh pegawai.']);
        }
        $workShift->delete();
        redirect_route('work-shifts.index', [], ['success' => 'Shift Kerja berhasil dihapus.']);
    }
}
