<?php

namespace App\Services;

use Core\Auth;
use Core\Database;

class AuditLogService
{
    private static ?string $requestId = null;

    public static function requestId(): string
    {
        if (self::$requestId === null) {
            self::$requestId = 'req_' . bin2hex(random_bytes(8));
        }
        return self::$requestId;
    }

    public static function record(
        string $action,
        string $resourceType,
        int|string|null $resourceId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $actorUserId = null
    ): void {
        $actorId = $actorUserId ?? Auth::id();
        $ip = null;
        $ua = null;
        try {
            $req = request();
            $ip = $req->ip();
            $ua = $req->userAgent();
        } catch (\Throwable) {
            // CLI test context
        }

        Database::query(
            'INSERT INTO audit_logs (actor_user_id, action, resource_type, resource_id, before_values, after_values, reason, request_id, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actorId,
                $action,
                $resourceType,
                $resourceId !== null ? (string) $resourceId : null,
                $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
                $reason,
                self::requestId(),
                $ip,
                $ua,
                date('Y-m-d H:i:s'),
            ]
        );
    }
}
