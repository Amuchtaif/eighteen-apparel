<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Core\Database;
use Core\DateTimeHelper;
use Throwable;

class NotificationService
{
    /**
     * Send a notification to a single active user.
     * Safely returns null if user is missing/inactive so it never breaks caller transactions.
     */
    public static function notify(
        int $userId,
        string $title,
        string $message,
        string $type = 'workflow',
        ?string $link = null
    ): ?Notification {
        if ($userId <= 0) {
            return null;
        }

        $cleanTitle = self::truncate(trim($title), 255);
        $cleanMessage = trim($message);
        if ($cleanTitle === '' || $cleanMessage === '') {
            return null;
        }

        $cleanType = self::truncate(trim($type) !== '' ? trim($type) : 'workflow', 50);
        $cleanLink = $link !== null && trim($link) !== ''
            ? self::truncate(trim($link), 255)
            : null;

        try {
            $activeUserId = Database::fetchColumn(
                'SELECT id FROM users WHERE id = ? AND deleted_at IS NULL AND is_active = 1 LIMIT 1',
                [$userId]
            );
            if (!$activeUserId) {
                return null;
            }

            $now = date('Y-m-d H:i:s');
            Database::query(
                'INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at)
                 VALUES (?, ?, ?, ?, ?, 0, ?)',
                [$userId, $cleanTitle, $cleanMessage, $cleanType, $cleanLink, $now]
            );

            $id = (int) Database::pdo()->lastInsertId();

            return Notification::hydrate([
                'id' => $id,
                'user_id' => $userId,
                'title' => $cleanTitle,
                'message' => $cleanMessage,
                'type' => $cleanType,
                'link' => $cleanLink,
                'is_read' => 0,
                'created_at' => $now,
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Send the same notification to multiple unique active user IDs.
     * Returns the total number of notifications inserted.
     */
    public static function notifyMany(
        array $userIds,
        string $title,
        string $message,
        string $type = 'workflow',
        ?string $link = null
    ): int {
        $uniqueIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            static fn(int $id): bool => $id > 0
        )));

        $inserted = 0;
        foreach ($uniqueIds as $uid) {
            if (self::notify($uid, $title, $message, $type, $link) !== null) {
                $inserted++;
            }
        }

        return $inserted;
    }

    /**
     * Retrieve active non-deleted user IDs holding a given permission.
     *
     * When $strictRoleOnly is false (default), includes any active user for whom $user->can($permission) is true
     * (including Super Admin, Full Access, role permissions, and user overrides).
     * When $strictRoleOnly is true, checks only explicit role_permissions (excluding Super Admin wildcard role)
     * and individual user_permissions overrides.
     *
     * @return int[]
     */
    public static function getUserIdsWithPermission(
        string $permission,
        array $excludeUserIds = [],
        bool $strictRoleOnly = false
    ): array {
        $permission = trim($permission);
        if ($permission === '') {
            return [];
        }

        $excludeMap = [];
        foreach ($excludeUserIds as $exId) {
            $intId = (int) $exId;
            if ($intId > 0) {
                $excludeMap[$intId] = true;
            }
        }

        $rows = Database::fetchAll('SELECT * FROM users WHERE deleted_at IS NULL AND is_active = 1');
        if (empty($rows)) {
            return [];
        }

        $users = User::hydrateMany($rows);
        $matched = [];

        if (!$strictRoleOnly) {
            foreach ($users as $user) {
                $uid = (int) $user->id;
                if ($uid <= 0 || isset($excludeMap[$uid])) {
                    continue;
                }
                if ($user->can($permission)) {
                    $matched[] = $uid;
                }
            }

            return array_values(array_unique($matched));
        }

        // Strict mode: check only explicit user_permissions overrides and non-Super-Admin role_permissions
        $permId = Database::fetchColumn(
            'SELECT id FROM permissions WHERE code = ? LIMIT 1',
            [$permission]
        );
        if (!$permId) {
            return [];
        }

        $permId = (int) $permId;

        $overrideRows = Database::fetchAll(
            'SELECT user_id, granted FROM user_permissions WHERE permission_id = ?',
            [$permId]
        );
        $overrides = [];
        foreach ($overrideRows as $ov) {
            $overrides[(int) $ov['user_id']] = (bool) $ov['granted'];
        }

        $roleRows = Database::fetchAll(
            "SELECT rp.role_id
             FROM role_permissions rp
             JOIN roles r ON r.id = rp.role_id
             WHERE rp.permission_id = ?
               AND r.is_active = 1
               AND r.name <> 'Super Admin'",
            [$permId]
        );
        $allowedRoleIds = [];
        foreach ($roleRows as $rr) {
            $allowedRoleIds[(int) $rr['role_id']] = true;
        }

        $extraRolesByUser = [];
        if (!empty($allowedRoleIds)) {
            $urRows = Database::fetchAll('SELECT user_id, role_id FROM user_roles');
            foreach ($urRows as $ur) {
                $extraRolesByUser[(int) $ur['user_id']][] = (int) $ur['role_id'];
            }
        }

        foreach ($users as $user) {
            $uid = (int) $user->id;
            if ($uid <= 0 || isset($excludeMap[$uid])) {
                continue;
            }

            if (array_key_exists($uid, $overrides)) {
                if ($overrides[$uid]) {
                    $matched[] = $uid;
                }
                continue;
            }

            $primaryRoleId = (int) ($user->role_id ?? 0);
            if ($primaryRoleId > 0 && isset($allowedRoleIds[$primaryRoleId])) {
                $matched[] = $uid;
                continue;
            }

            foreach ($extraRolesByUser[$uid] ?? [] as $rid) {
                if (isset($allowedRoleIds[$rid])) {
                    $matched[] = $uid;
                    break;
                }
            }
        }

        return array_values(array_unique($matched));
    }

    /**
     * Notify all active users holding a given permission.
     */
    public static function notifyUsersWithPermission(
        string $permission,
        string $title,
        string $message,
        string $type = 'workflow',
        ?string $link = null,
        array $excludeUserIds = [],
        bool $strictRoleOnly = false
    ): int {
        $userIds = self::getUserIdsWithPermission($permission, $excludeUserIds, $strictRoleOnly);
        if (empty($userIds)) {
            return 0;
        }

        return self::notifyMany($userIds, $title, $message, $type, $link);
    }

    /**
     * Fetch latest notifications for a user formatted for JSON/UI display.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForUser(int $userId, int $limit = 20): array
    {
        if ($userId <= 0) {
            return [];
        }

        $limit = max(1, min(50, $limit));

        $rows = Database::fetchAll(
            "SELECT id, user_id, title, message, type, link, is_read, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}",
            [$userId]
        );

        return self::formatRows($rows);
    }

    /**
     * Get the latest (highest) notification ID for a user, or 0 if none exist.
     */
    public static function getLatestId(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            return (int) Database::fetchColumn(
                'SELECT COALESCE(MAX(id), 0) FROM notifications WHERE user_id = ?',
                [$userId]
            );
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Fetch unread notifications strictly newer than $sinceId (ordered oldest -> newest for realtime toast/sound).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getUnreadAfterId(int $userId, int $sinceId, int $limit = 10): array
    {
        if ($userId <= 0 || $sinceId < 0) {
            return [];
        }

        $limit = max(1, min(20, $limit));

        $rows = Database::fetchAll(
            "SELECT id, user_id, title, message, type, link, is_read, created_at
             FROM notifications
             WHERE user_id = ? AND is_read = 0 AND id > ?
             ORDER BY id ASC
             LIMIT {$limit}",
            [$userId, $sinceId]
        );

        return self::formatRows($rows);
    }

    /**
     * Format raw notification rows consistently for JSON/UI display.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private static function formatRows(array $rows): array
    {
        $formatted = [];
        foreach ($rows as $row) {
            $createdAt = (string) ($row['created_at'] ?? '');
            $formatted[] = [
                'id' => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'message' => (string) ($row['message'] ?? ''),
                'type' => trim((string) ($row['type'] ?? '')) !== '' ? (string) $row['type'] : 'workflow',
                'link' => self::resolveLink($row['link'] ?? null),
                'is_read' => (bool) ($row['is_read'] ?? false),
                'created_at' => $createdAt,
                'time_ago' => self::formatTimeAgo($createdAt),
            ];
        }

        return $formatted;
    }

    /**
     * Count unread notifications for a user.
     */
    public static function getUnreadCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            return (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
                [$userId]
            );
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Mark a single notification as read, strictly scoped to its owner.
     * Returns true if the notification belongs to the user (even if already read), false otherwise.
     */
    public static function markAsRead(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        $row = Database::fetch(
            'SELECT id, is_read FROM notifications WHERE id = ? AND user_id = ? LIMIT 1',
            [$notificationId, $userId]
        );
        if (!$row) {
            return false;
        }

        if (!(bool) $row['is_read']) {
            Database::query(
                'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
                [$notificationId, $userId]
            );
        }

        return true;
    }

    /**
     * Mark all unread notifications for a user as read.
     * Returns the number of rows updated.
     */
    public static function markAllAsRead(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $stmt = Database::query(
            'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0',
            [$userId]
        );

        return $stmt->rowCount();
    }

    private static function resolveLink(?string $link): ?string
    {
        if ($link === null) {
            return null;
        }

        $clean = trim($link);
        if ($clean === '') {
            return null;
        }

        if (str_starts_with($clean, '/')) {
            $prefix = base_url_prefix();
            if ($prefix !== '' && ($clean === $prefix || str_starts_with($clean, $prefix . '/'))) {
                return $clean;
            }
            return url($clean);
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        return null;
    }

    private static function formatTimeAgo(?string $timestamp): string
    {
        if ($timestamp === null || trim($timestamp) === '') {
            return '';
        }

        $ts = strtotime($timestamp);
        if ($ts === false) {
            return '';
        }

        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            return intdiv($diff, 60) . ' menit lalu';
        }
        if ($diff < 86400) {
            return intdiv($diff, 3600) . ' jam lalu';
        }
        if ($diff <= 7 * 86400) {
            return intdiv($diff, 86400) . ' hari lalu';
        }

        try {
            return DateTimeHelper::parse($timestamp)->translatedFormat('d M Y H:i');
        } catch (Throwable) {
            return date('d M Y H:i', $ts);
        }
    }

    private static function truncate(string $value, int $maxLength): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        }
        return substr($value, 0, $maxLength);
    }
}
