<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\AuditLogService;
use App\Services\RbacService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class RoleController extends Controller
{
    private const MODULE_GROUP_MAP = [
        'attendance'         => ['key' => 'attendance', 'label' => 'Attendance (Absensi)', 'order' => 1],
        'customers'          => ['key' => 'customers', 'label' => 'Customers (Pelanggan)', 'order' => 2],
        'orders'             => ['key' => 'orders', 'label' => 'Orders (Pesanan)', 'order' => 3],
        'order_items'        => ['key' => 'orders', 'label' => 'Orders (Pesanan)', 'order' => 3],
        'pricing'            => ['key' => 'pricing', 'label' => 'Pricing (Paket & Harga)', 'order' => 4],
        'payments'           => ['key' => 'payments', 'label' => 'Payments (Faktur & Pembayaran)', 'order' => 5],
        'production'         => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_design'  => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_layout'  => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_print'   => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_press'   => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_pattern' => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_sewing'  => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'production_qc'      => ['key' => 'production_stages', 'label' => 'Production Stages (Tahapan Produksi)', 'order' => 6],
        'delivery'           => ['key' => 'delivery', 'label' => 'Delivery (Pengiriman & Pickup)', 'order' => 7],
        'employees'          => ['key' => 'employees', 'label' => 'Employees (Karyawan & SDM)', 'order' => 8],
        'reports'            => ['key' => 'reports', 'label' => 'Reports (Laporan)', 'order' => 9],
        'audit_logs'         => ['key' => 'audit_logs', 'label' => 'Audit Logs (Log Audit)', 'order' => 10],
        'roles'              => ['key' => 'security', 'label' => 'Security (Keamanan & RBAC)', 'order' => 11],
        'permissions'        => ['key' => 'security', 'label' => 'Security (Keamanan & RBAC)', 'order' => 11],
        'users'              => ['key' => 'security', 'label' => 'Security (Keamanan & RBAC)', 'order' => 11],
        'security'           => ['key' => 'security', 'label' => 'Security (Keamanan & RBAC)', 'order' => 11],
    ];

    private function requirePermission(Request $request, string $permission): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::can($user, $permission)) {
            $msg = "Akses ditolak: Anda tidak memiliki izin ({$permission}).";
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function requireAnyPermission(Request $request, array $permissions): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::canAny($user, $permissions)) {
            $msg = 'Akses ditolak: Anda tidak memiliki izin untuk mengakses sumber daya ini.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function denyForbidden(Request $request, string $message): never
    {
        if ($request->expectsJson()) {
            Response::json(['success' => false, 'message' => $message], 403);
        }
        Response::abort(403, $message);
    }

    private function assertCanTouchRole(Request $request, Role $role): void
    {
        if ($role->name === 'Super Admin' && !RbacService::isSuperAdmin(Auth::user())) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang mengubah atau mengelola role Super Admin.');
        }
    }

    public function index(Request $request): void
    {
        $this->requirePermission($request, 'roles.view');

        $search = trim((string) $request->input('search', ''));
        $where = '1=1';
        $params = [];
        if ($search !== '') {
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
            15
        );

        $roleIds = array_map(fn($r) => (int) $r->id, $roles->items());
        $permissionCounts = [];
        $userCounts = [];
        $totalPermissions = (int) Database::fetchColumn('SELECT COUNT(*) FROM permissions');

        if (!empty($roleIds)) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $permRows = Database::fetchAll(
                "SELECT role_id, COUNT(*) AS cnt FROM role_permissions WHERE role_id IN ({$placeholders}) GROUP BY role_id",
                $roleIds
            );
            foreach ($permRows as $row) {
                $permissionCounts[(int) $row['role_id']] = (int) $row['cnt'];
            }

            $userRows = Database::fetchAll(
                "SELECT r.id AS role_id, COUNT(DISTINCT u.id) AS cnt
                 FROM roles r
                 LEFT JOIN users u ON u.deleted_at IS NULL AND (
                     u.role_id = r.id
                     OR EXISTS (SELECT 1 FROM user_roles ur WHERE ur.user_id = u.id AND ur.role_id = r.id)
                 )
                 WHERE r.id IN ({$placeholders})
                 GROUP BY r.id",
                $roleIds
            );
            foreach ($userRows as $row) {
                $userCounts[(int) $row['role_id']] = (int) $row['cnt'];
            }
        }

        view('roles.index', compact('roles', 'search', 'permissionCounts', 'userCounts', 'totalPermissions'));
    }

    public function store(Request $request): void
    {
        $this->requirePermission($request, 'roles.manage');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ]);

        $cleanName = trim((string) $validated['name']);
        if (strcasecmp($cleanName, 'Super Admin') === 0 && !RbacService::isSuperAdmin(Auth::user())) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang membuat role Super Admin.');
        }

        $isActive = (bool) $validated['is_active'];

        $role = Database::transaction(function () use ($cleanName, $validated, $isActive) {
            $role = Role::create([
                'name' => $cleanName,
                'description' => $validated['description'],
                'is_active' => $isActive ? 1 : 0,
            ]);

            AuditLogService::record(
                'role.created',
                'role',
                $role->id,
                null,
                [
                    'name' => $role->name,
                    'description' => $role->description,
                    'is_active' => (bool) $role->is_active,
                ]
            );

            return $role;
        });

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
        $this->requirePermission($request, 'roles.manage');

        $role = Role::findOrFail($id);
        $this->assertCanTouchRole($request, $role);

        if ($request->expectsJson()) {
            Response::json($role);
        }
        redirect_route('settings.roles.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'roles.manage');

        $role = Role::findOrFail($id);
        $this->assertCanTouchRole($request, $role);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'description' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ]);

        $cleanName = trim((string) $validated['name']);
        $isActive = (bool) $validated['is_active'];

        // Prevent non-Super-Admin from escalating any role name to Super Admin
        if (strcasecmp($cleanName, 'Super Admin') === 0 && !RbacService::isSuperAdmin(Auth::user())) {
            $this->denyForbidden($request, 'Anda tidak berwenang menggunakan nama role Super Admin.');
        }

        // Guard Super Admin role integrity so system cannot be locked out
        if ($role->name === 'Super Admin') {
            if ($cleanName !== 'Super Admin') {
                $msg = 'Nama role Super Admin tidak dapat diubah.';
                if ($request->expectsJson()) {
                    Response::json(['success' => false, 'message' => $msg, 'errors' => ['name' => [$msg]]], 422);
                }
                Response::back(['error' => $msg]);
            }
            if (!$isActive) {
                $msg = 'Role Super Admin tidak dapat dinonaktifkan.';
                if ($request->expectsJson()) {
                    Response::json(['success' => false, 'message' => $msg, 'errors' => ['is_active' => [$msg]]], 422);
                }
                Response::back(['error' => $msg]);
            }
        }

        $before = [
            'name' => $role->name,
            'description' => $role->description,
            'is_active' => (bool) $role->is_active,
        ];

        Database::transaction(function () use ($role, $cleanName, $validated, $isActive, $before) {
            $role->update([
                'name' => $cleanName,
                'description' => $validated['description'],
                'is_active' => $isActive ? 1 : 0,
            ]);

            AuditLogService::record(
                'role.updated',
                'role',
                $role->id,
                $before,
                [
                    'name' => $role->name,
                    'description' => $role->description,
                    'is_active' => (bool) $role->is_active,
                ]
            );
        });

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
        $this->requirePermission($request, 'roles.manage');

        $role = Role::findOrFail($id);
        $this->assertCanTouchRole($request, $role);

        if ($role->name === 'Super Admin') {
            $msg = 'Role Super Admin adalah peran inti sistem dan tidak dapat dihapus.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $pivotUsersCount = (int) Database::fetchColumn(
            'SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur JOIN users u ON u.id = ur.user_id WHERE ur.role_id = ? AND u.deleted_at IS NULL',
            [$role->id]
        );

        if ($role->usersCount() > 0 || $pivotUsersCount > 0) {
            $msg = 'Tidak dapat menghapus peran ini karena sedang digunakan oleh pengguna sistem.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $assignedPerms = Database::fetchAll(
            'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? ORDER BY p.code ASC',
            [$role->id]
        );
        $before = [
            'name' => $role->name,
            'description' => $role->description,
            'is_active' => (bool) $role->is_active,
            'permissions' => array_map(fn($r) => (string) $r['code'], $assignedPerms),
        ];

        Database::transaction(function () use ($role, $before) {
            $roleId = $role->id;
            $role->delete();

            AuditLogService::record(
                'role.deleted',
                'role',
                $roleId,
                $before,
                null
            );
        });

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Role berhasil dihapus.']);
        }

        redirect_route('settings.roles.index', [], ['success' => 'Role berhasil dihapus.']);
    }

    public function permissions(Request $request, int|string $id): void
    {
        $this->requireAnyPermission($request, ['roles.view', 'permissions.manage']);

        $role = Role::findOrFail($id);
        $actor = Auth::user();

        if ($role->name === 'Super Admin' && !RbacService::isSuperAdmin($actor) && RbacService::can($actor, 'permissions.manage')) {
            // Allow read inspection only if user has roles.view, otherwise deny edit fetch
            if (!RbacService::can($actor, 'roles.view')) {
                $this->denyForbidden($request, 'Hanya Super Admin yang dapat mengelola permission role Super Admin.');
            }
        }

        $allPerms = Database::fetchAll(
            'SELECT id, code, module, action, description, is_security_critical FROM permissions ORDER BY module ASC, id ASC'
        );
        $assignedRows = Database::fetchAll(
            'SELECT permission_id FROM role_permissions WHERE role_id = ?',
            [$role->id]
        );
        $assignedIds = array_map(fn($r) => (int) $r['permission_id'], $assignedRows);

        $grouped = [];
        foreach ($allPerms as $perm) {
            $mod = (string) $perm['module'];
            $meta = self::MODULE_GROUP_MAP[$mod] ?? [
                'key' => $mod,
                'label' => ucwords(str_replace('_', ' ', $mod)),
                'order' => 99,
            ];
            $gKey = $meta['key'];
            if (!isset($grouped[$gKey])) {
                $grouped[$gKey] = [
                    'key' => $gKey,
                    'label' => $meta['label'],
                    'order' => $meta['order'],
                    'permissions' => [],
                ];
            }
            $grouped[$gKey]['permissions'][] = [
                'id' => (int) $perm['id'],
                'code' => (string) $perm['code'],
                'module' => $mod,
                'action' => (string) $perm['action'],
                'description' => (string) ($perm['description'] ?? $perm['code']),
                'is_security_critical' => (bool) $perm['is_security_critical'],
            ];
        }

        usort($grouped, fn($a, $b) => $a['order'] <=> $b['order']);

        $groups = array_map(function ($g) {
            unset($g['order']);
            return $g;
        }, $grouped);

        $permissionsByModule = [];
        foreach ($groups as $g) {
            $permissionsByModule[$g['key']] = $g['permissions'];
        }

        Response::json([
            'success' => true,
            'role' => [
                'id' => (int) $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_active' => (bool) $role->is_active,
                'is_super_admin' => $role->name === 'Super Admin',
            ],
            'can_manage' => RbacService::can($actor, 'permissions.manage')
                && ($role->name !== 'Super Admin' || RbacService::isSuperAdmin($actor)),
            'can_manage_security_critical' => RbacService::isSuperAdmin($actor),
            'assigned_permission_ids' => $assignedIds,
            'groups' => $groups,
            'permissions_by_module' => $permissionsByModule,
            'total_permissions' => count($allPerms),
        ]);
    }

    public function updatePermissions(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'permissions.manage');

        $role = Role::findOrFail($id);
        $actor = Auth::user();

        if ($role->name === 'Super Admin' && !RbacService::isSuperAdmin($actor)) {
            $this->denyForbidden($request, 'Hanya Super Admin yang dapat mengubah permission Super Admin.');
        }

        $rawIds = $request->input('permission_ids', []);
        if (!is_array($rawIds)) {
            $msg = 'Daftar permission_ids harus berupa array.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $permissionIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            fn($v) => $v > 0
        )));

        try {
            RbacService::syncRolePermissions($actor, $role, $permissionIds);
        } catch (Exception $e) {
            $status = str_contains($e->getMessage(), 'Super Admin') || str_contains($e->getMessage(), 'tidak memiliki izin') ? 403 : 422;
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], $status);
            }
            Response::back(['error' => $e->getMessage()]);
        }

        $assignedCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM role_permissions WHERE role_id = ?',
            [$role->id]
        );

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => "Permission peran {$role->name} berhasil diperbarui ({$assignedCount} izin aktif).",
                'data' => [
                    'role_id' => (int) $role->id,
                    'permission_count' => $assignedCount,
                ],
            ]);
        }

        redirect_route('settings.roles.index', [], ['success' => "Permission peran {$role->name} berhasil diperbarui."]);
    }
}
