<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Core\Database;
use Exception;

class RbacService
{
    /**
     * Security-critical permissions that operational Full Access must NEVER grant.
     */
    public const SECURITY_CRITICAL_PERMISSIONS = [
        'roles.manage',
        'permissions.manage',
        'users.full_access',
        'security.super_admin',
        'production.self_approve',
    ];

    /**
     * Permissions that qualify a user to enter the operational/admin panel.
     */
    public const PANEL_ENTRY_PERMISSIONS = [
        'orders.view',
        'customers.view',
        'pricing.view',
        'payments.view',
        'production.view',
        'delivery.view',
        'employees.view',
        'attendance.view',
        'reports.view',
        'roles.view',
        'audit_logs.view',
    ];

    /**
     * Per-request memoization caches (cleared whenever roles/permissions change).
     */
    private static array $roleIdsCache = [];
    private static array $roleNamesCache = [];
    private static array $permissionsCache = [];

    public static function clearCache(?int $userId = null): void
    {
        if ($userId === null) {
            self::$roleIdsCache = [];
            self::$roleNamesCache = [];
            self::$permissionsCache = [];
            return;
        }
        unset(self::$roleIdsCache[$userId], self::$roleNamesCache[$userId], self::$permissionsCache[$userId]);
    }

    public static function isSuperAdmin(?User $user): bool
    {
        if (!$user || !$user->is_active) {
            return false;
        }
        $roles = self::getUserRoleNames($user);
        return in_array('Super Admin', $roles, true);
    }

    public static function isFullAccess(?User $user): bool
    {
        if (!$user || !$user->is_active) {
            return false;
        }
        // Always read live value from DB to ensure revocation takes immediate effect
        $row = Database::fetch('SELECT is_full_access, is_active FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1', [$user->id]);
        if (!$row || !(bool) $row['is_active']) {
            return false;
        }
        return (bool) $row['is_full_access'];
    }

    /**
     * Consistent multi-role union: primary users.role_id + user_roles pivot (only active roles).
     */
    public static function getUserRoleIds(User $user): array
    {
        $uid = (int) $user->id;
        if (isset(self::$roleIdsCache[$uid])) {
            return self::$roleIdsCache[$uid];
        }
        $rows = Database::fetchAll(
            'SELECT DISTINCT r.id
             FROM roles r
             WHERE r.is_active = 1
               AND (
                   r.id = (SELECT u.role_id FROM users u WHERE u.id = ? AND u.deleted_at IS NULL AND u.is_active = 1 LIMIT 1)
                   OR r.id IN (SELECT ur.role_id FROM user_roles ur WHERE ur.user_id = ?)
               )',
            [$uid, $uid]
        );
        return self::$roleIdsCache[$uid] = array_map(fn($r) => (int) $r['id'], $rows);
    }

    public static function getUserRoleNames(User $user): array
    {
        $uid = (int) $user->id;
        if (isset(self::$roleNamesCache[$uid])) {
            return self::$roleNamesCache[$uid];
        }
        $rows = Database::fetchAll(
            'SELECT DISTINCT r.name
             FROM roles r
             WHERE r.is_active = 1
               AND (
                   r.id = (SELECT u.role_id FROM users u WHERE u.id = ? AND u.deleted_at IS NULL AND u.is_active = 1 LIMIT 1)
                   OR r.id IN (SELECT ur.role_id FROM user_roles ur WHERE ur.user_id = ?)
               )',
            [$uid, $uid]
        );
        return self::$roleNamesCache[$uid] = array_map(fn($r) => (string) $r['name'], $rows);
    }

    /**
     * Compute effective live permission codes for a user (default deny).
     */
    public static function getUserPermissions(User $user): array
    {
        $uid = (int) $user->id;
        if (isset(self::$permissionsCache[$uid])) {
            return self::$permissionsCache[$uid];
        }

        $fresh = Database::fetch('SELECT id, role_id, is_active, is_full_access FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1', [$uid]);
        if (!$fresh || !(bool) $fresh['is_active']) {
            return self::$permissionsCache[$uid] = [];
        }

        $roleNames = self::getUserRoleNames($user);
        if (in_array('Super Admin', $roleNames, true)) {
            $all = Database::fetchAll('SELECT code FROM permissions');
            return self::$permissionsCache[$uid] = array_map(fn($r) => (string) $r['code'], $all);
        }

        $granted = [];

        // 1. Operational Full Access grants all non-security-critical permissions
        if ((bool) $fresh['is_full_access']) {
            $opPerms = Database::fetchAll('SELECT code FROM permissions WHERE is_security_critical = 0');
            foreach ($opPerms as $p) {
                $granted[(string) $p['code']] = true;
            }
        }

        // 2. Role-based permissions (union of primary role + additional user_roles)
        $roleIds = self::getUserRoleIds($user);
        if (!empty($roleIds)) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $rolePerms = Database::fetchAll(
                "SELECT DISTINCT p.code
                 FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 WHERE rp.role_id IN ({$placeholders})",
                $roleIds
            );
            foreach ($rolePerms as $p) {
                $granted[(string) $p['code']] = true;
            }
        }

        // 3. Individual user_permissions overrides (explicit grant or deny)
        $overrides = Database::fetchAll(
            'SELECT p.code, up.granted, p.is_security_critical
             FROM user_permissions up
             JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?',
            [$uid]
        );
        foreach ($overrides as $ov) {
            $code = (string) $ov['code'];
            if ((bool) $ov['granted']) {
                $granted[$code] = true;
            } else {
                unset($granted[$code]);
            }
        }

        // 4. Hard guardrail: non-Super-Admin users with Full Access cannot hold security.super_admin or users.full_access unless explicitly super admin
        if (!in_array('Super Admin', $roleNames, true)) {
            unset($granted['security.super_admin'], $granted['users.full_access']);
        }

        return self::$permissionsCache[$uid] = array_keys($granted);
    }

    public static function can(?User $user, string $permission): bool
    {
        if (!$user) {
            return false;
        }
        if (self::isSuperAdmin($user)) {
            return true;
        }
        $perms = self::getUserPermissions($user);
        return in_array($permission, $perms, true);
    }

    public static function canAny(?User $user, array $permissions): bool
    {
        if (!$user) {
            return false;
        }
        if (self::isSuperAdmin($user)) {
            return true;
        }
        $perms = self::getUserPermissions($user);
        foreach ($permissions as $perm) {
            if (in_array($perm, $perms, true)) {
                return true;
            }
        }
        return false;
    }

    public static function canAccessAdminPanel(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (self::isSuperAdmin($user) || self::isFullAccess($user)) {
            return true;
        }
        return self::canAny($user, self::PANEL_ENTRY_PERMISSIONS);
    }

    /**
     * Grant or revoke operational Full Access (Super Admin only).
     */
    public static function setFullAccess(User $actor, User $target, bool $enabled, ?string $reason = null): void
    {
        if (!self::isSuperAdmin($actor)) {
            throw new Exception('Hanya Super Admin yang berwenang mengatur Full Access.');
        }
        if (self::isSuperAdmin($target)) {
            throw new Exception('Akun Super Admin sudah memiliki akses penuh tertinggi.');
        }

        $before = ['is_full_access' => (bool) $target->is_full_access, 'user_name' => $target->name];
        $after  = ['is_full_access' => $enabled, 'user_name' => $target->name];

        Database::transaction(function () use ($actor, $target, $enabled, $before, $after, $reason) {
            Database::query(
                'UPDATE users SET is_full_access = ?, updated_at = ? WHERE id = ?',
                [$enabled ? 1 : 0, date('Y-m-d H:i:s'), $target->id]
            );
            $target->is_full_access = $enabled;
            self::clearCache((int) $target->id);

            AuditLogService::record(
                $enabled ? 'full_access.granted' : 'full_access.revoked',
                'user',
                $target->id,
                $before,
                $after,
                $reason ?: ($enabled ? 'Aktivasi Full Access operasional' : 'Pencabutan Full Access operasional'),
                (int) $actor->id
            );
        });
    }

    /**
     * Prevent privilege escalation when updating roles or users.
     */
    public static function assertCanAssignRole(User $actor, int $targetRoleId): void
    {
        $role = Role::find($targetRoleId);
        if (!$role) {
            throw new Exception('Role tidak ditemukan.');
        }
        if ($role->name === 'Super Admin' && !self::isSuperAdmin($actor)) {
            throw new Exception('Anda tidak berwenang memberikan atau mengelola role Super Admin.');
        }
    }

    public static function syncRolePermissions(User $actor, Role $role, array $permissionIds): void
    {
        if (!self::can($actor, 'permissions.manage')) {
            throw new Exception('Anda tidak memiliki izin mengelola permission role.');
        }
        if ($role->name === 'Super Admin' && !self::isSuperAdmin($actor)) {
            throw new Exception('Hanya Super Admin yang dapat mengubah permission Super Admin.');
        }

        $cleanIds = array_values(array_unique(array_map('intval', $permissionIds)));

        Database::transaction(function () use ($actor, $role, $cleanIds) {
            $beforeRows = Database::fetchAll(
                'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? ORDER BY p.code',
                [$role->id]
            );
            $beforeCodes = array_map(fn($r) => $r['code'], $beforeRows);

            Database::query('DELETE FROM role_permissions WHERE role_id = ?', [$role->id]);

            $now = date('Y-m-d H:i:s');
            foreach ($cleanIds as $pid) {
                $perm = Database::fetch('SELECT id, code, is_security_critical FROM permissions WHERE id = ? LIMIT 1', [$pid]);
                if (!$perm) continue;
                // Non-Super Admin cannot assign security-critical permissions
                if ((bool) $perm['is_security_critical'] && !self::isSuperAdmin($actor)) {
                    throw new Exception("Izin keamanan kritis '{$perm['code']}' hanya dapat diatur oleh Super Admin.");
                }
                Database::query(
                    'INSERT IGNORE INTO role_permissions (role_id, permission_id, created_at) VALUES (?, ?, ?)',
                    [$role->id, $pid, $now]
                );
            }
            self::clearCache();

            $afterRows = Database::fetchAll(
                'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? ORDER BY p.code',
                [$role->id]
            );
            $afterCodes = array_map(fn($r) => $r['code'], $afterRows);

            AuditLogService::record(
                'role_permissions.updated',
                'role',
                $role->id,
                ['role' => $role->name, 'permissions' => $beforeCodes],
                ['role' => $role->name, 'permissions' => $afterCodes],
                null,
                (int) $actor->id
            );
        });
    }

    public static function syncUserRoles(User $actor, User $target, array $roleIds): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));
        foreach ($cleanIds as $rid) {
            self::assertCanAssignRole($actor, $rid);
        }

        Database::transaction(function () use ($actor, $target, $cleanIds) {
            $before = self::getUserRoleNames($target);
            Database::query('DELETE FROM user_roles WHERE user_id = ?', [$target->id]);
            $now = date('Y-m-d H:i:s');
            foreach ($cleanIds as $rid) {
                Database::query('INSERT IGNORE INTO user_roles (user_id, role_id, created_at) VALUES (?, ?, ?)', [$target->id, $rid, $now]);
            }
            self::clearCache((int) $target->id);
            $after = self::getUserRoleNames($target);

            if ($before !== $after) {
                AuditLogService::record(
                    'user_roles.updated',
                    'user',
                    $target->id,
                    ['roles' => $before],
                    ['roles' => $after],
                    null,
                    (int) $actor->id
                );
            }
        });
    }
}
