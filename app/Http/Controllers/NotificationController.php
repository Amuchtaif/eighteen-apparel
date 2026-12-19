<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationService;
use Core\Request;
use Core\Response;

class NotificationController extends Controller
{
    private function requireAuth(Request $request): User
    {
        $user = auth_user();
        if (!$user || !(bool) $user->is_active) {
            Response::json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return $user;
    }

    public function index(Request $request): void
    {
        $user = $this->requireAuth($request);
        $userId = (int) $user->id;

        // Release PHP file-session lock immediately so fast realtime polling never blocks concurrent requests
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        $rawLimit = $request->query('limit', 20);
        $limit = is_numeric($rawLimit) ? (int) $rawLimit : 20;
        $limit = max(1, min(50, $limit));

        $rawSinceId = $request->query('since_id', null);
        $hasSinceId = $rawSinceId !== null && $rawSinceId !== '' && is_numeric($rawSinceId);
        $sinceId = $hasSinceId ? max(0, (int) $rawSinceId) : 0;

        $notifications = NotificationService::getForUser($userId, $limit);
        $unreadCount = NotificationService::getUnreadCount($userId);
        $latestId = !empty($notifications)
            ? max(array_map(static fn(array $n): int => (int) $n['id'], $notifications))
            : NotificationService::getLatestId($userId);
        $newNotifications = $hasSinceId
            ? NotificationService::getUnreadAfterId($userId, $sinceId, 10)
            : [];

        Response::json([
            'success' => true,
            'unread_count' => $unreadCount,
            'latest_id' => $latestId,
            'notifications' => $notifications,
            'new_notifications' => $newNotifications,
        ]);
    }

    public function markRead(Request $request, int|string $id): void
    {
        $user = $this->requireAuth($request);
        $notificationId = (int) $id;
        $userId = (int) $user->id;

        if ($notificationId <= 0 || !NotificationService::markAsRead($notificationId, $userId)) {
            Response::json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        Response::json([
            'success' => true,
            'unread_count' => NotificationService::getUnreadCount($userId),
        ]);
    }

    public function markAllRead(Request $request): void
    {
        $user = $this->requireAuth($request);
        $count = NotificationService::markAllAsRead((int) $user->id);

        Response::json([
            'success' => true,
            'unread_count' => 0,
            'updated' => $count,
        ]);
    }
}
