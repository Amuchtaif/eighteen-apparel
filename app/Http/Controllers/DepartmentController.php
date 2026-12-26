<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Core\Auth;
use Core\Request;
use Core\Response;

class DepartmentController extends Controller
{
    private function requireManage(Request $request): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAny(['employees.edit', 'roles.manage'])) {
            $msg = 'Akses ditolak: Anda tidak memiliki izin mengelola departemen.';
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

        $departments = Department::paginateQuery(
            'SELECT *',
            'FROM departments',
            $where,
            $params,
            'ORDER BY name ASC',
            10
        );

        view('departments.index', compact('departments', 'search'));
    }

    public function store(Request $request): void
    {
        $this->requireManage($request);

        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $data = $request->only(['name', 'description', 'is_active']);
        $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $data['is_active'];
        $department = Department::create($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Departemen berhasil ditambahkan.',
                'data' => $department,
            ], 201);
        }

        redirect_route('settings.departments.index', [], ['success' => 'Departemen berhasil ditambahkan.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $department = Department::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($department);
        }
        redirect_route('settings.departments.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $department = Department::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $data = $request->only(['name', 'description', 'is_active']);
        $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $data['is_active'];
        $department->update($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Departemen berhasil diperbarui.',
                'data' => $department,
            ]);
        }

        redirect_route('settings.departments.index', [], ['success' => 'Departemen berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requireManage($request);

        $department = Department::findOrFail($id);

        if ($department->employeesCount() > 0) {
            $msg = 'Tidak dapat menghapus departemen ini karena sedang digunakan oleh karyawan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $department->delete();

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Departemen berhasil dihapus.']);
        }

        redirect_route('settings.departments.index', [], ['success' => 'Departemen berhasil dihapus.']);
    }
}
