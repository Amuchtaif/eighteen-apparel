<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Core\Auth;
use Core\Request;
use Core\Response;

class PackageController extends Controller
{
    private function requirePermission(Request $request, string $permission): void
    {
        $user = Auth::user();
        if (!$user || !$user->can($permission)) {
            $msg = "Akses ditolak: Anda tidak memiliki izin ({$permission}).";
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
            $where = '(p.name LIKE ? OR p.description LIKE ?)';
            $params = [$like, $like];
        }

        $packages = Package::paginateQuery(
            'SELECT p.*, (SELECT COUNT(*) FROM orders o WHERE o.package_id = p.id AND o.deleted_at IS NULL) AS orders_count',
            'FROM packages p',
            $where,
            $params,
            'ORDER BY p.name ASC',
            10
        );

        view('packages.index', compact('packages', 'search'));
    }

    public function show(Request $request, int|string $id): void
    {
        $package = Package::findOrFail($id);
        $package->orders_count = $package->ordersCount();
        if ($request->expectsJson()) {
            Response::json($package);
        }
        redirect_route('packages.index');
    }

    public function store(Request $request): void
    {
        $this->requirePermission($request, 'pricing.manage');

        $request->validate([
            'name' => 'required|string|unique:packages,name|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $data = $request->only(['name', 'description']);
        $data['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;

        $package = Package::create($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Paket berhasil dibuat.',
                'data' => $package,
            ], 201);
        }

        redirect_route('packages.index', [], ['success' => 'Paket berhasil dibuat.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'pricing.manage');

        $package = Package::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($package);
        }
        redirect_route('packages.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'pricing.manage');

        $package = Package::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255|unique:packages,name,' . $package->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $data = $request->only(['name', 'description']);
        $data['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : $package->is_active;

        $package->update($data);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Paket berhasil diperbarui.',
                'data' => $package,
            ]);
        }

        redirect_route('packages.index', [], ['success' => 'Paket berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'pricing.manage');

        $package = Package::findOrFail($id);
        if ($package->ordersCount() > 0) {
            $msg = 'Tidak dapat menghapus paket. Paket ini memiliki pesanan aktif.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $package->delete();

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Paket berhasil dihapus.']);
        }

        redirect_route('packages.index', [], ['success' => 'Paket berhasil dihapus.']);
    }
}
