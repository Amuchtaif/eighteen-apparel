<?php

namespace App\Http\Controllers;

use App\Models\Office;
use Core\Request;

class OfficeController extends Controller
{
    public function index(): void
    {
        $offices = Office::paginateQuery('SELECT *', 'FROM offices', '1=1', [], 'ORDER BY id ASC', 10);
        view('offices.index', compact('offices'));
    }

    public function store(Request $request): void
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        Office::create($validated);

        redirect_route('offices.index', [], ['success' => 'Lokasi Kantor berhasil ditambahkan.']);
    }

    public function update(Request $request, int|string $id): void
    {
        $office = Office::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $office->update($validated);

        redirect_route('offices.index', [], ['success' => 'Lokasi Kantor berhasil diperbarui.']);
    }

    public function destroy(int|string $id): void
    {
        $office = Office::findOrFail($id);
        if ($office->employeesCount() > 0) {
            redirect_route('offices.index', [], ['error' => 'Gagal menghapus Lokasi Kantor karena masih memiliki pegawai.']);
        }
        $office->delete();
        redirect_route('offices.index', [], ['success' => 'Lokasi Kantor berhasil dihapus.']);
    }
}
