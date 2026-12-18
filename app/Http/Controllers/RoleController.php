<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Core\Request;
use Core\Response;

class RoleController extends Controller
{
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

        $roles = Role::paginateQuery(
            'SELECT *',
            'FROM roles',
            $where,
            $params,
            'ORDER BY name ASC',
            10
        );

        view('roles.index', compact('roles', 'search'));
    }

    public function store(Request $request): void
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $role = Role::create($request->all());

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Role berhasil ditambahkan.',
                'data' => $role,
            ], 201);
        }

        redirect_route('settings.roles.index', [], ['success' => 'Role berhasil ditambahkan.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $role = Role::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($role);
        }
        redirect_route('settings.roles.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $role = Role::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $role->update($request->all());

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Role berhasil diperbarui.',
                'data' => $role,
            ]);
        }

        redirect_route('settings.roles.index', [], ['success' => 'Role berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $role = Role::findOrFail($id);

        if ($role->usersCount() > 0) {
            $msg = 'Tidak dapat menghapus peran ini karena sedang digunakan oleh pengguna sistem.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $role->delete();

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Role berhasil dihapus.']);
        }

        redirect_route('settings.roles.index', [], ['success' => 'Role berhasil dihapus.']);
    }
}
