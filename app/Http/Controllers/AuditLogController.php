<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\RbacService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;

/**
 * Strictly read-only Audit Log Viewer.
 * Audit logs are immutable; no create, edit, update, or delete operations exist here.
 */
class AuditLogController extends Controller
{
    private function requireAuditPermission(Request $request): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::can($user, 'audit_logs.view')) {
            $msg = 'Akses ditolak: Anda tidak memiliki izin melihat catatan audit sistem (audit_logs.view).';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function decodeJsonField(mixed $raw): mixed
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : (string) $raw;
    }

    public function index(Request $request): void
    {
        $this->requireAuditPermission($request);

        $search       = trim((string) $request->input('search', ''));
        $resourceType = trim((string) $request->input('resource_type', ''));
        $actorUserId  = trim((string) $request->input('actor_user_id', ''));
        $dateFrom     = trim((string) $request->input('date_from', ''));
        $dateTo       = trim((string) $request->input('date_to', ''));

        $whereClauses = ['1=1'];
        $params = [];

        if ($search !== '') {
            $like = "%{$search}%";
            $whereClauses[] = '(al.action LIKE ? OR al.resource_type LIKE ? OR al.resource_id LIKE ? OR al.reason LIKE ? OR al.request_id LIKE ? OR u.name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        if ($resourceType !== '') {
            $whereClauses[] = 'al.resource_type = ?';
            $params[] = $resourceType;
        }

        if ($actorUserId !== '' && ctype_digit($actorUserId)) {
            $whereClauses[] = 'al.actor_user_id = ?';
            $params[] = (int) $actorUserId;
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $whereClauses[] = 'DATE(al.created_at) >= ?';
            $params[] = $dateFrom;
        } else {
            $dateFrom = '';
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $whereClauses[] = 'DATE(al.created_at) <= ?';
            $params[] = $dateTo;
        } else {
            $dateTo = '';
        }

        $whereSql = implode(' AND ', $whereClauses);

        $logs = AuditLog::paginateQuery(
            'SELECT al.*, u.name AS actor_name, u.email AS actor_email, r.name AS actor_role_name',
            'FROM audit_logs al LEFT JOIN users u ON u.id = al.actor_user_id LEFT JOIN roles r ON r.id = u.role_id',
            $whereSql,
            $params,
            'ORDER BY al.created_at DESC, al.id DESC',
            20
        );

        $resourceTypeRows = Database::fetchAll(
            'SELECT DISTINCT resource_type FROM audit_logs WHERE resource_type IS NOT NULL AND resource_type != "" ORDER BY resource_type ASC'
        );
        $resourceTypes = array_map(fn($r) => (string) $r['resource_type'], $resourceTypeRows);

        $actors = Database::fetchAll(
            'SELECT DISTINCT u.id, u.name, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL
                OR u.id IN (SELECT DISTINCT actor_user_id FROM audit_logs WHERE actor_user_id IS NOT NULL)
             ORDER BY u.name ASC'
        );

        $filters = [
            'search' => $search,
            'resource_type' => $resourceType,
            'actor_user_id' => $actorUserId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        if ($request->expectsJson()) {
            $items = [];
            foreach ($logs as $log) {
                $items[] = [
                    'id' => (int) $log->id,
                    'created_at' => (string) $log->getRawAttribute('created_at', ''),
                    'actor_user_id' => $log->actor_user_id ? (int) $log->actor_user_id : null,
                    'actor_name' => $log->actor_name ?: 'Sistem',
                    'actor_role_name' => $log->actor_role_name ?: '-',
                    'action' => (string) $log->action,
                    'resource_type' => (string) $log->resource_type,
                    'resource_id' => $log->resource_id,
                    'before_values' => $this->decodeJsonField($log->getRawAttribute('before_values')),
                    'after_values' => $this->decodeJsonField($log->getRawAttribute('after_values')),
                    'reason' => $log->reason,
                    'request_id' => $log->request_id,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                ];
            }

            Response::json([
                'success' => true,
                'data' => $items,
                'meta' => [
                    'total' => $logs->total(),
                    'per_page' => $logs->perPage(),
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                ],
            ]);
        }

        view('audit-logs.index', compact('logs', 'filters', 'resourceTypes', 'actors'));
    }

    public function show(Request $request, int|string $id): void
    {
        $this->requireAuditPermission($request);

        $row = Database::fetch(
            'SELECT al.*, u.name AS actor_name, u.email AS actor_email, r.name AS actor_role_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.actor_user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE al.id = ?
             LIMIT 1',
            [$id]
        );

        if (!$row) {
            Response::abort(404, 'Catatan audit tidak ditemukan.');
        }

        $payload = [
            'id' => (int) $row['id'],
            'created_at' => (string) ($row['created_at'] ?? ''),
            'actor_user_id' => $row['actor_user_id'] ? (int) $row['actor_user_id'] : null,
            'actor_name' => $row['actor_name'] ?: 'Sistem',
            'actor_email' => $row['actor_email'] ?: null,
            'actor_role_name' => $row['actor_role_name'] ?: '-',
            'action' => (string) $row['action'],
            'resource_type' => (string) $row['resource_type'],
            'resource_id' => $row['resource_id'],
            'before_values' => $this->decodeJsonField($row['before_values'] ?? null),
            'after_values' => $this->decodeJsonField($row['after_values'] ?? null),
            'reason' => $row['reason'],
            'request_id' => $row['request_id'],
            'ip_address' => $row['ip_address'],
            'user_agent' => $row['user_agent'],
        ];

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'data' => $payload]);
        }

        Response::redirect(url('/audit-logs'));
    }
}
