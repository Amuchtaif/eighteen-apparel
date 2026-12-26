<?php

namespace App\Http\Controllers;

use App\Models\Position;
use Core\Auth;
use Core\Request;
use Core\Response;

class PositionController extends Controller
{
    private function requireManage(Request $request): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAny(['employees.edit', 'roles.manage'])) {
            $msg = 'Akses ditolak: Anda tidak memiliki izin mengelola jabatan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = '1=1';
        $params = [];
        if ($search) {
            $like = "%{$search}%";
            $where = '(name LIKE ? OR description LIKE ?)';
            $params = [$like, $like];
        }

        $positions = Position::paginateQuery(
            'SELECT *',
            'FROM positions',
            $where,
            $params,
            'ORDER BY name ASC',
            10
        );

        view('positions.index', compact('positions', 'search'));
    }

    public function store(Request $request): void
    {
        $this->requireManage($request);

        $request->validate([
            'name' => 'required|string|max:255|unique:positions,name',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $data = $request->only(['name', 'description', 'is_active']);
        $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $data['is_active'];
        $position = Position::create($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Jabatan berhasil ditambahkan.',
                'data' => $position,
            ], 201);
        }

        redirect_route('settings.positions.index', [], ['success' => 'Jabatan berhasil ditambahkan.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $position = Position::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($position);
        }
        redirect_route('settings.positions.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $position = Position::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255|unique:positions,name,' . $position->id,
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $data = $request->only(['name', 'description', 'is_active']);
        $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $data['is_active'];
        $position->update($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Jabatan berhasil diperbarui.',
                'data' => $position,
            ]);
        }

        redirect_route('settings.positions.index', [], ['success' => 'Jabatan berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $position = Position::findOrFail($id);

        if ($position->employeesCount() > 0) {
            $msg = 'Tidak dapat menghapus jabatan ini karena sedang digunakan oleh karyawan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $position->delete();

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Jabatan berhasil dihapus.']);
        }

        redirect_route('settings.positions.index', [], ['success' => 'Jabatan berhasil dihapus.']);
    }
}
