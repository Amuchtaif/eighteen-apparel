<?php

namespace App\Services;

use App\Models\DeliveryRecord;
use App\Models\Order;
use App\Models\OrderProductionStage;
use App\Models\User;
use Core\Database;
use Core\Paginator;
use Core\Request;
use DateTimeImmutable;
use Exception;

class ProductionWorkflowService
{
    public const STATUSES = [
        'menunggu',
        'diproses',
        'menunggu_verifikasi',
        'disetujui',
        'revisi',
        'dibatalkan',
    ];

    public const PATTERN_PROCESSES = [
        'bordir',
        'sablon',
    ];

    public const SHIPPING_STATUSES = [
        'diproses',
        'dikirim',
        'diterima',
    ];

    public const STAGE_PERMISSION_MAP = [
        'input_pesanan'     => 'orders',
        'desain'            => 'production_design',
        'layouting'         => 'production_layout',
        'print_sublime'     => 'production_print',
        'press'             => 'production_press',
        'pola'              => 'production_pattern',
        'jahit'             => 'production_sewing',
        'finishing_qc'      => 'production_qc',
        'pengiriman_pickup' => 'delivery',
    ];

    public const LEGACY_STAGE_SEQUENCE_MAP = [
        'Menunggu Review'               => 1,
        'Antrian'                       => 1,
        'Input Pesanan'                 => 1,
        'Desain'                        => 2,
        'Layouting dan Verifikasi Data' => 3,
        'Print'                         => 4,
        'Print Sublime'                 => 4,
        'Press'                         => 5,
        'Pola'                          => 6,
        'Jahit'                         => 7,
        'Finish'                        => 8,
        'Finishing dan QC'              => 8,
        'Siap Kirim'                    => 9,
        'Pengiriman atau Pickup'        => 9,
        'Selesai'                       => 10,
    ];

    /**
     * Map a stage code to its RBAC permission prefix.
     */
    public static function stagePermissionPrefix(string $stageCode): string
    {
        if (isset(self::STAGE_PERMISSION_MAP[$stageCode])) {
            return self::STAGE_PERMISSION_MAP[$stageCode];
        }

        $row = Database::fetch(
            'SELECT permission_prefix FROM production_stages WHERE code = ? LIMIT 1',
            [$stageCode]
        );
        if ($row && !empty($row['permission_prefix'])) {
            return (string) $row['permission_prefix'];
        }

        return 'production';
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'menunggu'            => 'Menunggu',
            'diproses'            => 'Diproses',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui'           => 'Disetujui',
            'revisi'              => 'Revisi',
            'dibatalkan'          => 'Dibatalkan',
            default               => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'disetujui'           => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'diproses'            => 'bg-blue-50 text-[#005BB5] border-blue-200',
            'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
            'revisi'              => 'bg-red-50 text-red-700 border-red-200',
            'dibatalkan'          => 'bg-slate-100 text-slate-600 border-slate-300',
            default               => 'bg-gray-100 text-[#4B5563] border-gray-200',
        };
    }

    public static function deliveryStatusLabel(string $status): string
    {
        return match ($status) {
            'diproses' => 'Diproses',
            'dikirim'  => 'Dikirim',
            'diterima' => 'Diterima',
            'diambil'  => 'Diambil (Pickup)',
            default    => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'initialized'        => 'Inisialisasi Workflow',
            'assigned'           => 'Penugasan Pegawai',
            'handed_over'        => 'Oper Tugas',
            'started'            => 'Mulai Pengerjaan',
            'submitted'          => 'Submit Hasil',
            'approved'           => 'Disetujui Verifier',
            'revised'            => 'Dikembalikan Revisi',
            'overridden'         => 'Override Status',
            'delivery_updated'   => 'Update Pengiriman',
            'delivery_completed' => 'Serah Terima Selesai',
            default              => ucfirst(str_replace('_', ' ', $action)),
        };
    }

    /**
     * Ensure all 9 active production stages are initialized for the given order.
     *
     * @return OrderProductionStage[]
     */
    public function ensureStagesInitialized(int $orderId, ?int $actorId = null): array
    {
        $existing = Database::fetchAll(
            'SELECT * FROM order_production_stages WHERE order_id = ? ORDER BY sequence ASC, id ASC',
            [$orderId]
        );

        $masterStages = $this->getActiveMasterStages();
        if (empty($masterStages)) {
            return OrderProductionStage::hydrateMany($existing);
        }

        if (count($existing) >= count($masterStages)) {
            return OrderProductionStage::hydrateMany($existing);
        }

        return Database::transaction(function () use ($orderId, $actorId, $masterStages) {
            $forUpdate = $this->forUpdateSql();
            $order = Database::fetch(
                "SELECT id, status_produksi, created_at, created_by FROM orders WHERE id = ? AND deleted_at IS NULL{$forUpdate}",
                [$orderId]
            );
            if (!$order) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            $existingRows = Database::fetchAll(
                "SELECT stage_id FROM order_production_stages WHERE order_id = ?{$forUpdate}",
                [$orderId]
            );
            $existingStageIds = array_flip(array_map(fn($r) => (int) $r['stage_id'], $existingRows));

            $now = date('Y-m-d H:i:s');
            $createdAt = !empty($order['created_at']) ? (string) $order['created_at'] : $now;
            $initActor = $actorId ?? (!empty($order['created_by']) ? (int) $order['created_by'] : null);
            $currentSeq = self::LEGACY_STAGE_SEQUENCE_MAP[(string) ($order['status_produksi'] ?? '')] ?? 1;

            foreach ($masterStages as $st) {
                $stageId = (int) $st['id'];
                if (isset($existingStageIds[$stageId])) {
                    continue;
                }

                $seq = (int) $st['sequence'];
                $status = 'menunggu';
                $startedAt = null;
                $submittedAt = null;
                $verifiedAt = null;
                $executedBy = null;
                $verifiedBy = null;
                $workNotes = null;

                if ($seq < $currentSeq) {
                    $status = 'disetujui';
                    $startedAt = $createdAt;
                    $submittedAt = $createdAt;
                    $verifiedAt = $createdAt;
                    $executedBy = $initActor;
                    $verifiedBy = $initActor;
                } elseif ($seq === 1) {
                    // Stage 1 (Input Pesanan) is automatically completed once order exists
                    $status = 'disetujui';
                    $startedAt = $createdAt;
                    $submittedAt = $createdAt;
                    $verifiedAt = $createdAt;
                    $executedBy = $initActor;
                    $verifiedBy = $initActor;
                    $workNotes = 'Pesanan dan spesifikasi awal telah tersimpan.';
                } elseif ($seq === $currentSeq) {
                    $status = 'diproses';
                    $startedAt = $createdAt;
                    $executedBy = $initActor;
                }

                Database::query(
                    'INSERT IGNORE INTO order_production_stages
                        (order_id, stage_id, stage_code, stage_name, sequence, status, assigned_to, executed_by, verified_by, work_notes, started_at, submitted_at, verified_at, version, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
                    [
                        $orderId,
                        $stageId,
                        (string) $st['code'],
                        (string) $st['name'],
                        $seq,
                        $status,
                        $seq === 1 ? $initActor : null,
                        $executedBy,
                        $verifiedBy,
                        $workNotes,
                        $startedAt,
                        $submittedAt,
                        $verifiedAt,
                        $now,
                        $now,
                    ]
                );

                if ($seq === 1) {
                    $insertedId = (int) Database::pdo()->lastInsertId();
                    if ($insertedId > 0) {
                        $this->recordHistory(
                            $orderId,
                            $insertedId,
                            $stageId,
                            $initActor,
                            'initialized',
                            null,
                            'disetujui',
                            'Workflow 9 tahap diinisialisasi; Input Pesanan selesai.'
                        );
                    }
                }
            }

            $rows = Database::fetchAll(
                'SELECT * FROM order_production_stages WHERE order_id = ? ORDER BY sequence ASC, id ASC',
                [$orderId]
            );
            return OrderProductionStage::hydrateMany($rows);
        });
    }

    /**
     * Assign an employee to a production stage.
     */
    public function assignStage(
        int $orderStageId,
        int $assigneeUserId,
        User $actor,
        ?int $expectedVersion = null
    ): OrderProductionStage {
        if (!$actor->can('production.assign')) {
            throw new Exception('Anda tidak memiliki izin untuk menugaskan pegawai produksi.');
        }

        $assignee = User::find($assigneeUserId);
        if (!$assignee || !$assignee->is_active) {
            throw new Exception('Pegawai yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $notifData = null;

        $updatedStage = Database::transaction(function () use ($orderStageId, $assigneeUserId, $assignee, $actor, $expectedVersion, &$notifData) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            if (in_array((string) $stage['status'], ['disetujui', 'dibatalkan'], true)) {
                throw new Exception('Penugasan tidak dapat diubah pada tahap yang sudah disetujui atau dibatalkan.');
            }

            if (
                (string) $stage['status'] === 'diproses'
                && !empty($stage['assigned_to'])
                && (int) $stage['assigned_to'] !== $assigneeUserId
            ) {
                $currentOwnerRow = Database::fetch(
                    'SELECT name FROM users WHERE id = ? LIMIT 1',
                    [(int) $stage['assigned_to']]
                );
                $currentOwnerName = trim((string) ($currentOwnerRow['name'] ?? '')) ?: 'pegawai lain';
                throw new Exception(
                    "Tahap {$stage['stage_name']} sedang dikerjakan oleh {$currentOwnerName}. Tugas tidak dapat diambil alih atau dipindahkan selama masih dikerjakan, kecuali {$currentOwnerName} mengoper tugas ke pegawai lain."
                );
            }

            $stageCode = (string) $stage['stage_code'];
            if (!$this->canUserSubmitStage($assignee, $stageCode, false)) {
                $roleLabel = $this->getStageDefaultRoleName($stageCode);
                throw new Exception(
                    "Pegawai {$assignee->name} tidak sesuai dengan peran tahap {$stage['stage_name']}"
                    . ($roleLabel !== '' ? " (khusus role {$roleLabel})" : '')
                    . '.'
                );
            }

            $now = date('Y-m-d H:i:s');
            $before = [
                'assigned_to' => $stage['assigned_to'] !== null ? (int) $stage['assigned_to'] : null,
                'status'      => (string) $stage['status'],
                'version'     => (int) $stage['version'],
            ];

            Database::query(
                'UPDATE order_production_stages
                 SET assigned_to = ?, version = version + 1, updated_at = ?
                 WHERE id = ?',
                [$assigneeUserId, $now, $orderStageId]
            );

            $note = "Tahap {$stage['stage_name']} ditugaskan kepada {$assignee->name}.";
            $this->recordHistory(
                (int) $stage['order_id'],
                $orderStageId,
                (int) $stage['stage_id'],
                (int) $actor->id,
                'assigned',
                (string) $stage['status'],
                (string) $stage['status'],
                $note
            );

            AuditLogService::record(
                'production.assigned',
                'order_production_stage',
                $orderStageId,
                $before,
                [
                    'order_id'      => (int) $stage['order_id'],
                    'kode_order'    => (string) $order['kode_order'],
                    'stage_code'    => $stageCode,
                    'assigned_to'   => $assigneeUserId,
                    'assignee_name' => (string) $assignee->name,
                    'status'        => (string) $stage['status'],
                    'version'       => (int) $stage['version'] + 1,
                ],
                $note,
                (int) $actor->id
            );

            $notifData = [
                'order_id'         => (int) $stage['order_id'],
                'kode_order'       => (string) $order['kode_order'],
                'nama_team'        => trim((string) ($order['nama_team'] ?? '')),
                'stage_name'       => (string) $stage['stage_name'],
                'prev_assigned_to' => $before['assigned_to'],
            ];

            return OrderProductionStage::findOrFail($orderStageId);
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $assigneeUserId, $assignee, $actor): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $teamLabel = $notifData['nama_team'] !== '' ? " ({$notifData['nama_team']})" : '';
                $stageName = $notifData['stage_name'];
                $link = "/orders/{$orderId}#production";

                NotificationService::notify(
                    $assigneeUserId,
                    "Penugasan Tahap {$stageName}",
                    "Anda ditugaskan oleh {$actor->name} untuk mengerjakan tahap {$stageName} pada pesanan {$orderCode}{$teamLabel}.",
                    'assignment',
                    $link
                );

                if ($notifData['prev_assigned_to'] !== null && (int) $notifData['prev_assigned_to'] !== $assigneeUserId) {
                    NotificationService::notify(
                        (int) $notifData['prev_assigned_to'],
                        "Penugasan Dialihkan: {$stageName}",
                        "Tugas tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} telah dialihkan kepada {$assignee->name} oleh {$actor->name}.",
                        'assignment',
                        $link
                    );
                }
            });
        }

        return $updatedStage;
    }

    /**
     * Hand over ("Oper Tugas") an owned production stage to another eligible employee of the same stage role.
     */
    public function handoverStage(
        int $orderStageId,
        int $targetUserId,
        User $actor,
        ?string $reason = null,
        ?int $expectedVersion = null
    ): OrderProductionStage {
        $notifData = null;

        $updatedStage = Database::transaction(function () use ($orderStageId, $targetUserId, $actor, $reason, $expectedVersion, &$notifData) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            $currentOwnerId = !empty($stage['assigned_to'])
                ? (int) $stage['assigned_to']
                : (!empty($stage['executed_by']) ? (int) $stage['executed_by'] : 0);

            if ($currentOwnerId <= 0 || $currentOwnerId !== (int) $actor->id) {
                throw new Exception(
                    "Anda tidak memiliki izin mengoper tahap {$stage['stage_name']}. Hanya pegawai yang sedang memegang/mengerjakan tugas ini yang dapat mengoper tugas ke pegawai lain."
                );
            }

            $currentStatus = (string) $stage['status'];
            if (!in_array($currentStatus, ['menunggu', 'diproses', 'revisi'], true)) {
                throw new Exception(
                    "Tahap {$stage['stage_name']} tidak dapat dioper saat berstatus "
                    . self::statusLabel($currentStatus) . '.'
                );
            }

            if ($targetUserId === (int) $actor->id) {
                throw new Exception('Anda tidak dapat mengoper tugas kepada diri sendiri. Pilih rekan kerja lain yang sesuai.');
            }

            $targetUser = User::find($targetUserId);
            if (!$targetUser || !$targetUser->is_active) {
                throw new Exception('Pegawai tujuan oper tugas tidak ditemukan atau tidak aktif.');
            }

            $stageCode = (string) $stage['stage_code'];
            if (!$this->canUserSubmitStage($targetUser, $stageCode, false)) {
                $roleLabel = $this->getStageDefaultRoleName($stageCode);
                throw new Exception(
                    "Pegawai {$targetUser->name} tidak sesuai dengan peran tahap {$stage['stage_name']}"
                    . ($roleLabel !== '' ? " (khusus role {$roleLabel})" : '')
                    . '.'
                );
            }

            $now = date('Y-m-d H:i:s');
            $cleanReason = $reason !== null ? trim($reason) : '';

            $before = [
                'assigned_to' => $stage['assigned_to'] !== null ? (int) $stage['assigned_to'] : null,
                'executed_by' => $stage['executed_by'] !== null ? (int) $stage['executed_by'] : null,
                'status'      => $currentStatus,
                'version'     => (int) $stage['version'],
            ];

            Database::query(
                "UPDATE order_production_stages
                 SET assigned_to = ?,
                     executed_by = CASE WHEN status = 'diproses' THEN ? ELSE executed_by END,
                     version = version + 1,
                     updated_at = ?
                 WHERE id = ?",
                [$targetUserId, $targetUserId, $now, $orderStageId]
            );

            $newExecutedBy = $currentStatus === 'diproses'
                ? $targetUserId
                : ($stage['executed_by'] !== null ? (int) $stage['executed_by'] : null);

            $note = "Tugas tahap {$stage['stage_name']} dioper dari {$actor->name} kepada {$targetUser->name}."
                . ($cleanReason !== '' ? " Catatan: {$cleanReason}" : '');

            $this->recordHistory(
                (int) $stage['order_id'],
                $orderStageId,
                (int) $stage['stage_id'],
                (int) $actor->id,
                'handed_over',
                $currentStatus,
                $currentStatus,
                $note
            );

            AuditLogService::record(
                'production.handed_over',
                'order_production_stage',
                $orderStageId,
                $before,
                [
                    'order_id'         => (int) $stage['order_id'],
                    'kode_order'       => (string) $order['kode_order'],
                    'stage_code'       => $stageCode,
                    'from_user_id'     => (int) $actor->id,
                    'from_user_name'   => (string) $actor->name,
                    'assigned_to'      => $targetUserId,
                    'target_user_name' => (string) $targetUser->name,
                    'executed_by'      => $newExecutedBy,
                    'status'           => $currentStatus,
                    'reason'           => $cleanReason !== '' ? $cleanReason : null,
                    'version'          => (int) $stage['version'] + 1,
                ],
                $note,
                (int) $actor->id
            );

            $notifData = [
                'order_id'         => (int) $stage['order_id'],
                'kode_order'       => (string) $order['kode_order'],
                'nama_team'        => trim((string) ($order['nama_team'] ?? '')),
                'stage_name'       => (string) $stage['stage_name'],
                'target_user_name' => (string) $targetUser->name,
                'clean_reason'     => $cleanReason,
            ];

            return OrderProductionStage::findOrFail($orderStageId);
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $actor, $targetUserId): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $teamLabel = $notifData['nama_team'] !== '' ? " ({$notifData['nama_team']})" : '';
                $stageName = $notifData['stage_name'];
                $targetName = $notifData['target_user_name'];
                $cleanReason = $notifData['clean_reason'];
                $reasonSuffix = $cleanReason !== '' ? " Catatan: {$cleanReason}" : '';
                $link = "/orders/{$orderId}#production";

                NotificationService::notify(
                    $targetUserId,
                    "Oper Tugas: Tahap {$stageName}",
                    "{$actor->name} mengoper tugas tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} kepada Anda.{$reasonSuffix}",
                    'assignment',
                    $link
                );

                NotificationService::notifyUsersWithPermission(
                    'production.assign',
                    "Oper Tugas: Tahap {$stageName}",
                    "{$actor->name} mengoper tugas tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} kepada {$targetName}.{$reasonSuffix}",
                    'assignment',
                    $link,
                    [(int) $actor->id, $targetUserId]
                );
            });
        }

        return $updatedStage;
    }

    /**
     * Start working on a stage (menunggu / revisi -> diproses).
     */
    public function startStage(
        int $orderStageId,
        User $actor,
        ?string $notes = null,
        ?int $expectedVersion = null
    ): OrderProductionStage {
        $notifData = null;

        $updatedStage = Database::transaction(function () use ($orderStageId, $actor, $notes, $expectedVersion, &$notifData) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            $stageCode = (string) $stage['stage_code'];
            if (!$this->canUserSubmitStage($actor, $stageCode, true)) {
                $prefix = self::stagePermissionPrefix($stageCode);
                throw new Exception("Anda tidak memiliki izin ({$prefix}.submit) untuk memulai tahap {$stage['stage_name']}.");
            }

            if (!empty($stage['assigned_to']) && (int) $stage['assigned_to'] !== (int) $actor->id) {
                $ownerRow = Database::fetch('SELECT name FROM users WHERE id = ? LIMIT 1', [(int) $stage['assigned_to']]);
                $ownerName = trim((string) ($ownerRow['name'] ?? '')) ?: 'pegawai lain';
                throw new Exception(
                    "Tahap {$stage['stage_name']} sedang dikerjakan/ditugaskan kepada {$ownerName}. Pegawai lain tidak memiliki izin mengambil atau mengirimkan tahap ini kecuali tugas dioper oleh {$ownerName}."
                );
            }

            $this->assertPreviousStageApproved((int) $stage['order_id'], (int) $stage['sequence']);

            $fromStatus = (string) $stage['status'];
            if (!in_array($fromStatus, ['menunggu', 'revisi'], true)) {
                throw new Exception(
                    "Tahap {$stage['stage_name']} hanya dapat dimulai dari status Menunggu atau Revisi (saat ini: "
                    . self::statusLabel($fromStatus) . ').'
                );
            }

            $now = date('Y-m-d H:i:s');
            $cleanNotes = $notes !== null ? trim($notes) : '';
            $wasUnassigned = empty($stage['assigned_to']);
            $prevAssignedTo = !empty($stage['assigned_to']) ? (int) $stage['assigned_to'] : null;
            $assignedTo = $prevAssignedTo ?? (int) $actor->id;
            $newWorkNotes = $cleanNotes !== '' ? $cleanNotes : $stage['work_notes'];

            $before = [
                'status'      => $fromStatus,
                'assigned_to' => $prevAssignedTo,
                'executed_by' => $stage['executed_by'] !== null ? (int) $stage['executed_by'] : null,
                'version'     => (int) $stage['version'],
            ];

            Database::query(
                'UPDATE order_production_stages
                 SET status = ?, assigned_to = ?, executed_by = ?, work_notes = ?, started_at = ?, version = version + 1, updated_at = ?
                 WHERE id = ?',
                ['diproses', $assignedTo, (int) $actor->id, $newWorkNotes, $now, $now, $orderStageId]
            );

            Database::query(
                'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                [(string) $stage['stage_name'], (int) $actor->id, $now, (int) $stage['order_id']]
            );

            $historyNote = $cleanNotes !== '' ? $cleanNotes : "Pengerjaan tahap {$stage['stage_name']} dimulai.";
            $this->recordHistory(
                (int) $stage['order_id'],
                $orderStageId,
                (int) $stage['stage_id'],
                (int) $actor->id,
                'started',
                $fromStatus,
                'diproses',
                $historyNote
            );

            AuditLogService::record(
                'production.started',
                'order_production_stage',
                $orderStageId,
                $before,
                [
                    'order_id'    => (int) $stage['order_id'],
                    'kode_order'  => (string) $order['kode_order'],
                    'stage_code'  => $stageCode,
                    'status'      => 'diproses',
                    'assigned_to' => $assignedTo,
                    'executed_by' => (int) $actor->id,
                    'started_at'  => $now,
                    'version'     => (int) $stage['version'] + 1,
                ],
                $historyNote,
                (int) $actor->id
            );

            $notifData = [
                'order_id'         => (int) $stage['order_id'],
                'kode_order'       => (string) $order['kode_order'],
                'nama_team'        => trim((string) ($order['nama_team'] ?? '')),
                'stage_name'       => (string) $stage['stage_name'],
                'was_unassigned'   => $wasUnassigned,
                'prev_assigned_to' => $prevAssignedTo,
            ];

            return OrderProductionStage::findOrFail($orderStageId);
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $actor): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $teamLabel = $notifData['nama_team'] !== '' ? " ({$notifData['nama_team']})" : '';
                $stageName = $notifData['stage_name'];
                $link = "/orders/{$orderId}#production";
                $actionWord = $notifData['was_unassigned'] ? 'mengambil & mulai mengerjakan' : 'mulai mengerjakan';

                NotificationService::notifyUsersWithPermission(
                    'production.assign',
                    "Tahap Diambil: {$stageName}",
                    "{$actor->name} {$actionWord} tahap {$stageName} pada pesanan {$orderCode}{$teamLabel}.",
                    'claim',
                    $link,
                    [(int) $actor->id]
                );

                if ($notifData['prev_assigned_to'] !== null && (int) $notifData['prev_assigned_to'] !== (int) $actor->id) {
                    NotificationService::notify(
                        (int) $notifData['prev_assigned_to'],
                        "Tahap Dimulai: {$stageName}",
                        "{$actor->name} memulai pengerjaan tahap {$stageName} pada pesanan {$orderCode}{$teamLabel}.",
                        'claim',
                        $link
                    );
                }
            });
        }

        return $updatedStage;
    }

    /**
     * Submit stage work result for verification (diproses / menunggu / revisi -> menunggu_verifikasi).
     */
    public function submitStage(
        int $orderStageId,
        User $actor,
        array $payload = [],
        ?int $expectedVersion = null
    ): OrderProductionStage {
        $notifData = null;

        $updatedStage = Database::transaction(function () use ($orderStageId, $actor, $payload, $expectedVersion, &$notifData) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            $stageCode = (string) $stage['stage_code'];
            if (!$this->canUserSubmitStage($actor, $stageCode, false)) {
                $prefix = self::stagePermissionPrefix($stageCode);
                throw new Exception("Anda tidak memiliki izin ({$prefix}.submit) untuk mengirimkan hasil tahap {$stage['stage_name']}.");
            }

            if (!empty($stage['assigned_to']) && (int) $stage['assigned_to'] !== (int) $actor->id) {
                $ownerRow = Database::fetch('SELECT name FROM users WHERE id = ? LIMIT 1', [(int) $stage['assigned_to']]);
                $ownerName = trim((string) ($ownerRow['name'] ?? '')) ?: 'pegawai lain';
                throw new Exception(
                    "Tahap {$stage['stage_name']} sedang dikerjakan/ditugaskan kepada {$ownerName}. Pegawai lain tidak memiliki izin mengambil atau mengirimkan tahap ini kecuali tugas dioper oleh {$ownerName}."
                );
            }

            $this->assertPreviousStageApproved((int) $stage['order_id'], (int) $stage['sequence']);

            $fromStatus = (string) $stage['status'];
            if (!in_array($fromStatus, ['diproses', 'menunggu', 'revisi'], true)) {
                throw new Exception(
                    "Tahap {$stage['stage_name']} tidak dapat disubmit dari status "
                    . self::statusLabel($fromStatus) . '.'
                );
            }

            // Stage 6 (Pola) requires selecting Bordir or Sablon
            $patternProcess = $stage['pattern_process'];
            if ($stageCode === 'pola') {
                $incomingPattern = strtolower(trim((string) ($payload['pattern_process'] ?? $stage['pattern_process'] ?? '')));
                if (!in_array($incomingPattern, self::PATTERN_PROCESSES, true)) {
                    throw new Exception('Pada tahap Pola, Anda wajib memilih proses Bordir atau Sablon.');
                }
                $patternProcess = $incomingPattern;
            }

            $rawNotes = $payload['work_notes'] ?? $payload['notes'] ?? null;
            $cleanNotes = $rawNotes !== null ? trim((string) $rawNotes) : '';
            $finalWorkNotes = $cleanNotes !== '' ? $cleanNotes : $stage['work_notes'];

            $incomingEvidence = isset($payload['evidence_file']) ? trim((string) $payload['evidence_file']) : '';
            $finalEvidence = $incomingEvidence !== '' ? $incomingEvidence : $stage['evidence_file'];

            $now = date('Y-m-d H:i:s');
            $startedAt = !empty($stage['started_at']) ? (string) $stage['started_at'] : $now;
            $assignedTo = !empty($stage['assigned_to']) ? (int) $stage['assigned_to'] : (int) $actor->id;

            $before = [
                'status'          => $fromStatus,
                'executed_by'     => $stage['executed_by'] !== null ? (int) $stage['executed_by'] : null,
                'pattern_process' => $stage['pattern_process'],
                'work_notes'      => $stage['work_notes'],
                'evidence_file'   => $stage['evidence_file'],
                'version'         => (int) $stage['version'],
            ];

            Database::query(
                'UPDATE order_production_stages
                 SET status = ?, assigned_to = ?, executed_by = ?, pattern_process = ?, work_notes = ?, evidence_file = ?, started_at = ?, submitted_at = ?, version = version + 1, updated_at = ?
                 WHERE id = ?',
                [
                    'menunggu_verifikasi',
                    $assignedTo,
                    (int) $actor->id,
                    $patternProcess,
                    $finalWorkNotes,
                    $finalEvidence,
                    $startedAt,
                    $now,
                    $now,
                    $orderStageId,
                ]
            );

            // Mirror pattern_process to order_items when submitting Pola stage
            if ($stageCode === 'pola' && $patternProcess !== null) {
                Database::query(
                    'UPDATE order_items SET pattern_process = ?, updated_at = ? WHERE order_id = ?',
                    [$patternProcess, $now, (int) $stage['order_id']]
                );
            }

            Database::query(
                'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                [(string) $stage['stage_name'], (int) $actor->id, $now, (int) $stage['order_id']]
            );

            $historyParts = [];
            if ($stageCode === 'pola' && $patternProcess !== null) {
                $historyParts[] = 'Proses Pola: ' . ucfirst($patternProcess);
            }
            if ($cleanNotes !== '') {
                $historyParts[] = $cleanNotes;
            }
            $historyNote = !empty($historyParts)
                ? implode(' — ', $historyParts)
                : "Hasil tahap {$stage['stage_name']} dikirim untuk verifikasi.";

            $this->recordHistory(
                (int) $stage['order_id'],
                $orderStageId,
                (int) $stage['stage_id'],
                (int) $actor->id,
                'submitted',
                $fromStatus,
                'menunggu_verifikasi',
                $historyNote,
                $finalEvidence
            );

            AuditLogService::record(
                'production.submitted',
                'order_production_stage',
                $orderStageId,
                $before,
                [
                    'order_id'        => (int) $stage['order_id'],
                    'kode_order'      => (string) $order['kode_order'],
                    'stage_code'      => $stageCode,
                    'status'          => 'menunggu_verifikasi',
                    'executed_by'     => (int) $actor->id,
                    'pattern_process' => $patternProcess,
                    'work_notes'      => $finalWorkNotes,
                    'evidence_file'   => $finalEvidence,
                    'submitted_at'    => $now,
                    'version'         => (int) $stage['version'] + 1,
                ],
                $historyNote,
                (int) $actor->id
            );

            $notifData = [
                'order_id'   => (int) $stage['order_id'],
                'kode_order' => (string) $order['kode_order'],
                'nama_team'  => trim((string) ($order['nama_team'] ?? '')),
                'stage_name' => (string) $stage['stage_name'],
                'stage_code' => $stageCode,
            ];

            return OrderProductionStage::findOrFail($orderStageId);
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $actor): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $teamLabel = $notifData['nama_team'] !== '' ? " ({$notifData['nama_team']})" : '';
                $stageName = $notifData['stage_name'];
                $prefix = self::stagePermissionPrefix($notifData['stage_code']);
                $link = "/orders/{$orderId}#production";

                NotificationService::notifyUsersWithPermission(
                    "{$prefix}.verify",
                    "Menunggu Verifikasi: {$stageName}",
                    "{$actor->name} mengirimkan hasil tahap {$stageName} untuk pesanan {$orderCode}{$teamLabel}. Silakan lakukan verifikasi.",
                    'submitted',
                    $link,
                    [(int) $actor->id]
                );
            });
        }

        return $updatedStage;
    }

    /**
     * Verify a submitted stage: approve or send back for revision.
     */
    public function verifyStage(
        int $orderStageId,
        User $actor,
        string $decision,
        ?string $notes = null,
        ?int $expectedVersion = null
    ): OrderProductionStage {
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approve', 'revise'], true)) {
            throw new Exception("Keputusan verifikasi tidak valid. Gunakan 'approve' atau 'revise'.");
        }

        $cleanNotes = $notes !== null ? trim($notes) : '';
        if ($decision === 'revise' && $cleanNotes === '') {
            throw new Exception('Catatan revisi wajib diisi saat mengembalikan tahap untuk revisi.');
        }

        $notifData = null;

        $updatedStage = Database::transaction(function () use ($orderStageId, $actor, $decision, $cleanNotes, $expectedVersion, &$notifData) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            $stageCode = (string) $stage['stage_code'];
            if (!$this->canUserVerifyStage($actor, $stageCode)) {
                $prefix = self::stagePermissionPrefix($stageCode);
                throw new Exception("Anda tidak memiliki izin verifikasi ({$prefix}.verify) untuk tahap {$stage['stage_name']}.");
            }

            $fromStatus = (string) $stage['status'];
            if ($fromStatus !== 'menunggu_verifikasi') {
                throw new Exception(
                    "Tahap {$stage['stage_name']} hanya dapat diverifikasi saat berstatus Menunggu Verifikasi (saat ini: "
                    . self::statusLabel($fromStatus) . ').'
                );
            }

            // CRITICAL: Self-approval prevention
            $isSelfApproval = $stage['executed_by'] !== null && (int) $stage['executed_by'] === (int) $actor->id;
            if ($isSelfApproval && !$actor->can('production.self_approve')) {
                throw new Exception('Anda tidak dapat memverifikasi pekerjaan Anda sendiri. Diperlukan verifier lain.');
            }

            $now = date('Y-m-d H:i:s');
            $before = [
                'status'         => $fromStatus,
                'executed_by'    => $stage['executed_by'] !== null ? (int) $stage['executed_by'] : null,
                'verified_by'    => $stage['verified_by'] !== null ? (int) $stage['verified_by'] : null,
                'revision_notes' => $stage['revision_notes'],
                'version'        => (int) $stage['version'],
            ];

            $nextStage = null;

            if ($decision === 'approve') {
                Database::query(
                    'UPDATE order_production_stages
                     SET status = ?, verified_by = ?, verified_at = ?, revision_notes = NULL, version = version + 1, updated_at = ?
                     WHERE id = ?',
                    ['disetujui', (int) $actor->id, $now, $now, $orderStageId]
                );

                // Determine next order status_produksi
                $nextStage = Database::fetch(
                    'SELECT stage_name, stage_code FROM order_production_stages
                     WHERE order_id = ? AND sequence = ? LIMIT 1',
                    [(int) $stage['order_id'], (int) $stage['sequence'] + 1]
                );

                if ($nextStage) {
                    $newOrderStatus = (string) $nextStage['stage_name'];
                } elseif ($stageCode === 'pengiriman_pickup' && $this->hasRecordedHandover((int) $stage['order_id'])) {
                    $newOrderStatus = 'Selesai';
                } else {
                    $newOrderStatus = (string) $stage['stage_name'];
                }

                Database::query(
                    'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                    [$newOrderStatus, (int) $actor->id, $now, (int) $stage['order_id']]
                );

                $historyNote = $cleanNotes !== ''
                    ? $cleanNotes
                    : "Tahap {$stage['stage_name']} disetujui oleh verifier.";
                if ($isSelfApproval) {
                    $historyNote .= ' [Self-Approval dengan izin khusus]';
                }

                $this->recordHistory(
                    (int) $stage['order_id'],
                    $orderStageId,
                    (int) $stage['stage_id'],
                    (int) $actor->id,
                    'approved',
                    $fromStatus,
                    'disetujui',
                    $historyNote
                );

                AuditLogService::record(
                    'production.approved',
                    'order_production_stage',
                    $orderStageId,
                    $before,
                    [
                        'order_id'            => (int) $stage['order_id'],
                        'kode_order'          => (string) $order['kode_order'],
                        'stage_code'          => $stageCode,
                        'status'              => 'disetujui',
                        'verified_by'         => (int) $actor->id,
                        'verified_at'         => $now,
                        'order_status_after'  => $newOrderStatus,
                        'self_approval'       => $isSelfApproval,
                        'version'             => (int) $stage['version'] + 1,
                    ],
                    $historyNote,
                    (int) $actor->id
                );
            } else {
                Database::query(
                    'UPDATE order_production_stages
                     SET status = ?, verified_by = ?, verified_at = ?, revision_notes = ?, version = version + 1, updated_at = ?
                     WHERE id = ?',
                    ['revisi', (int) $actor->id, $now, $cleanNotes, $now, $orderStageId]
                );

                Database::query(
                    'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                    [(string) $stage['stage_name'], (int) $actor->id, $now, (int) $stage['order_id']]
                );

                $historyNote = $cleanNotes . ($isSelfApproval ? ' [Self-Approval dengan izin khusus]' : '');
                $this->recordHistory(
                    (int) $stage['order_id'],
                    $orderStageId,
                    (int) $stage['stage_id'],
                    (int) $actor->id,
                    'revised',
                    $fromStatus,
                    'revisi',
                    $historyNote
                );

                AuditLogService::record(
                    'production.revised',
                    'order_production_stage',
                    $orderStageId,
                    $before,
                    [
                        'order_id'       => (int) $stage['order_id'],
                        'kode_order'     => (string) $order['kode_order'],
                        'stage_code'     => $stageCode,
                        'status'         => 'revisi',
                        'verified_by'    => (int) $actor->id,
                        'verified_at'    => $now,
                        'revision_notes' => $cleanNotes,
                        'self_approval'  => $isSelfApproval,
                        'version'        => (int) $stage['version'] + 1,
                    ],
                    $cleanNotes,
                    (int) $actor->id
                );
            }

            $notifData = [
                'order_id'    => (int) $stage['order_id'],
                'kode_order'  => (string) $order['kode_order'],
                'nama_team'   => trim((string) ($order['nama_team'] ?? '')),
                'stage_name'  => (string) $stage['stage_name'],
                'executed_by' => $stage['executed_by'] !== null ? (int) $stage['executed_by'] : null,
                'assigned_to' => $stage['assigned_to'] !== null ? (int) $stage['assigned_to'] : null,
                'next_stage'  => $nextStage ?: null,
            ];

            return OrderProductionStage::findOrFail($orderStageId);
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $actor, $decision, $cleanNotes): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $teamLabel = $notifData['nama_team'] !== '' ? " ({$notifData['nama_team']})" : '';
                $stageName = $notifData['stage_name'];
                $link = "/orders/{$orderId}#production";

                $recipientIds = array_values(array_diff(
                    array_unique(array_filter([
                        (int) ($notifData['executed_by'] ?? 0),
                        (int) ($notifData['assigned_to'] ?? 0),
                    ])),
                    [(int) $actor->id]
                ));

                if ($decision === 'approve') {
                    if (!empty($recipientIds)) {
                        NotificationService::notifyMany(
                            $recipientIds,
                            "Tahap Disetujui: {$stageName}",
                            "Tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} telah disetujui oleh {$actor->name}.",
                            'approved',
                            $link
                        );
                    }

                    if (!empty($notifData['next_stage'])) {
                        $nextStage = $notifData['next_stage'];
                        $nextPrefix = self::stagePermissionPrefix((string) $nextStage['stage_code']);
                        $nextStageName = (string) $nextStage['stage_name'];
                        $nextTitle = "Tahap Siap Diambil: {$nextStageName}";
                        $nextMessage = "Tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} telah disetujui. Tahap {$nextStageName} kini terbuka dan siap diambil.";

                        $sent = NotificationService::notifyUsersWithPermission(
                            "{$nextPrefix}.submit",
                            $nextTitle,
                            $nextMessage,
                            'stage_ready',
                            $link,
                            [(int) $actor->id],
                            true
                        );
                        if ($sent === 0) {
                            NotificationService::notifyUsersWithPermission(
                                "{$nextPrefix}.submit",
                                $nextTitle,
                                $nextMessage,
                                'stage_ready',
                                $link,
                                [(int) $actor->id],
                                false
                            );
                        }
                    }
                } else {
                    if (!empty($recipientIds)) {
                        NotificationService::notifyMany(
                            $recipientIds,
                            "Perlu Revisi: {$stageName}",
                            "Tahap {$stageName} pada pesanan {$orderCode}{$teamLabel} dikembalikan untuk revisi oleh {$actor->name}. Catatan: {$cleanNotes}",
                            'revision',
                            $link
                        );
                    }
                }
            });
        }

        return $updatedStage;
    }

    /**
     * Override a stage's status directly (requires production.override permission + mandatory reason).
     */
    public function overrideStage(
        int $orderStageId,
        User $actor,
        string $targetStatus,
        string $reason,
        ?int $expectedVersion = null
    ): OrderProductionStage {
        if (!$actor->can('production.override')) {
            throw new Exception('Anda tidak memiliki izin (production.override) untuk melakukan override tahap produksi.');
        }

        $targetStatus = strtolower(trim($targetStatus));
        if (!in_array($targetStatus, self::STATUSES, true)) {
            throw new Exception('Status target override tidak valid.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new Exception('Alasan override wajib diisi.');
        }

        return Database::transaction(function () use ($orderStageId, $actor, $targetStatus, $cleanReason, $expectedVersion) {
            [$order, $stage] = $this->lockOrderAndStage($orderStageId, $expectedVersion);

            $fromStatus = (string) $stage['status'];
            $now = date('Y-m-d H:i:s');

            $before = [
                'status'          => $fromStatus,
                'override_reason' => $stage['override_reason'],
                'verified_by'     => $stage['verified_by'] !== null ? (int) $stage['verified_by'] : null,
                'version'         => (int) $stage['version'],
            ];

            $verifiedBy = $stage['verified_by'];
            $verifiedAt = $stage['verified_at'];
            $startedAt = $stage['started_at'];
            $submittedAt = $stage['submitted_at'];
            $executedBy = $stage['executed_by'];
            $revisionNotes = $stage['revision_notes'];

            if ($targetStatus === 'disetujui') {
                $verifiedBy = (int) $actor->id;
                $verifiedAt = $now;
                $startedAt = $startedAt ?: $now;
                $submittedAt = $submittedAt ?: $now;
                $revisionNotes = null;
            } elseif ($targetStatus === 'revisi') {
                $verifiedBy = (int) $actor->id;
                $verifiedAt = $now;
                $revisionNotes = $cleanReason;
            } elseif ($targetStatus === 'diproses') {
                $startedAt = $startedAt ?: $now;
                $executedBy = $executedBy ?: (int) $actor->id;
            } elseif ($targetStatus === 'menunggu_verifikasi') {
                $startedAt = $startedAt ?: $now;
                $submittedAt = $submittedAt ?: $now;
                $executedBy = $executedBy ?: (int) $actor->id;
            } elseif ($targetStatus === 'menunggu') {
                $verifiedBy = null;
                $verifiedAt = null;
            }

            Database::query(
                'UPDATE order_production_stages
                 SET status = ?, executed_by = ?, verified_by = ?, revision_notes = ?, override_reason = ?, started_at = ?, submitted_at = ?, verified_at = ?, version = version + 1, updated_at = ?
                 WHERE id = ?',
                [
                    $targetStatus,
                    $executedBy,
                    $verifiedBy,
                    $revisionNotes,
                    $cleanReason,
                    $startedAt,
                    $submittedAt,
                    $verifiedAt,
                    $now,
                    $orderStageId,
                ]
            );

            $newOrderStatus = $this->syncOrderProductionStatus((int) $stage['order_id'], (int) $actor->id, $now);

            $this->recordHistory(
                (int) $stage['order_id'],
                $orderStageId,
                (int) $stage['stage_id'],
                (int) $actor->id,
                'overridden',
                $fromStatus,
                $targetStatus,
                "Override: {$cleanReason}"
            );

            AuditLogService::record(
                'production.overridden',
                'order_production_stage',
                $orderStageId,
                $before,
                [
                    'order_id'           => (int) $stage['order_id'],
                    'kode_order'         => (string) $order['kode_order'],
                    'stage_code'         => (string) $stage['stage_code'],
                    'status'             => $targetStatus,
                    'override_reason'    => $cleanReason,
                    'order_status_after' => $newOrderStatus,
                    'version'            => (int) $stage['version'] + 1,
                ],
                $cleanReason,
                (int) $actor->id
            );

            return OrderProductionStage::findOrFail($orderStageId);
        });
    }

    /**
     * Record or update delivery (kirim) or pickup handover for an order.
     * Enforces stage 8 (finishing_qc) == 'disetujui' and sets order status to 'Selesai' ONLY once handover is recorded.
     */
    public function recordDelivery(
        int $orderId,
        User $actor,
        array $payload,
        ?string $proofFile = null
    ): DeliveryRecord {
        if (!$actor->can('delivery.submit') && !$actor->can('delivery.verify')) {
            throw new Exception('Anda tidak memiliki izin (delivery.submit / delivery.verify) untuk mencatat pengiriman atau pickup.');
        }

        $type = strtolower(trim((string) ($payload['fulfillment_type'] ?? '')));
        if (!in_array($type, ['kirim', 'pickup'], true)) {
            throw new Exception('Jenis pemenuhan harus dipilih: Kirim atau Pickup.');
        }

        $notifData = null;

        $delivery = Database::transaction(function () use ($orderId, $actor, $payload, $proofFile, $type, &$notifData) {
            $forUpdate = $this->forUpdateSql();
            $order = Database::fetch(
                "SELECT * FROM orders WHERE id = ? AND deleted_at IS NULL{$forUpdate}",
                [$orderId]
            );
            if (!$order) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            $this->ensureStagesInitialized($orderId, (int) $actor->id);

            $stage8 = Database::fetch(
                "SELECT * FROM order_production_stages WHERE order_id = ? AND stage_code = 'finishing_qc' LIMIT 1{$forUpdate}",
                [$orderId]
            );
            if (!$stage8 || (string) $stage8['status'] !== 'disetujui') {
                throw new Exception('Pengiriman atau pickup hanya dapat dicatat setelah tahap Finishing dan QC disetujui.');
            }

            $stage9 = Database::fetch(
                "SELECT * FROM order_production_stages WHERE order_id = ? AND stage_code = 'pengiriman_pickup' LIMIT 1{$forUpdate}",
                [$orderId]
            );
            if (!$stage9) {
                throw new Exception('Tahap Pengiriman atau Pickup tidak ditemukan pada pesanan ini.');
            }

            $existing = Database::fetch(
                "SELECT * FROM delivery_records WHERE order_id = ? LIMIT 1{$forUpdate}",
                [$orderId]
            );

            $now = date('Y-m-d H:i:s');
            $incomingProof = $proofFile !== null && trim($proofFile) !== ''
                ? trim($proofFile)
                : (isset($payload['handover_proof_file']) ? trim((string) $payload['handover_proof_file']) : '');
            $finalProof = $incomingProof !== '' ? $incomingProof : ($existing['handover_proof_file'] ?? null);

            $notes = isset($payload['notes']) ? trim((string) $payload['notes']) : null;
            if ($notes === '') {
                $notes = null;
            }

            $recordData = [
                'order_id'            => $orderId,
                'fulfillment_type'    => $type,
                'recipient_name'      => null,
                'recipient_phone'     => null,
                'shipping_address'    => null,
                'courier_name'        => null,
                'shipped_at'          => null,
                'tracking_number'     => null,
                'delivery_status'     => 'diproses',
                'pickup_person_name'  => null,
                'picked_up_at'        => null,
                'handed_over_by'      => (int) $actor->id,
                'handover_proof_file' => $finalProof,
                'notes'               => $notes,
            ];

            if ($type === 'kirim') {
                $shippingAddress = trim((string) ($payload['shipping_address'] ?? ''));
                $recipientName = trim((string) ($payload['recipient_name'] ?? ''));
                if ($shippingAddress === '') {
                    throw new Exception('Alamat tujuan pengiriman wajib diisi.');
                }
                if ($recipientName === '') {
                    throw new Exception('Nama penerima wajib diisi.');
                }

                $deliveryStatus = strtolower(trim((string) ($payload['delivery_status'] ?? 'diproses')));
                if (!in_array($deliveryStatus, self::SHIPPING_STATUSES, true)) {
                    throw new Exception('Status pengiriman tidak valid. Pilih: diproses, dikirim, atau diterima.');
                }

                $shippedAt = $this->parseDateTimeOrNull($payload['shipped_at'] ?? null, 'Tanggal pengiriman');
                if ($shippedAt === null && in_array($deliveryStatus, ['dikirim', 'diterima'], true)) {
                    $shippedAt = $existing['shipped_at'] ?? $now;
                }

                $recipientPhone = trim((string) ($payload['recipient_phone'] ?? ''));
                $courierName = trim((string) ($payload['courier_name'] ?? ''));
                $trackingNumber = trim((string) ($payload['tracking_number'] ?? ''));

                $recordData['recipient_name'] = $recipientName;
                $recordData['recipient_phone'] = $recipientPhone !== '' ? $recipientPhone : null;
                $recordData['shipping_address'] = $shippingAddress;
                $recordData['courier_name'] = $courierName !== '' ? $courierName : null;
                $recordData['shipped_at'] = $shippedAt;
                $recordData['tracking_number'] = $trackingNumber !== '' ? $trackingNumber : null;
                $recordData['delivery_status'] = $deliveryStatus;

                $isHandoverRecorded = ($deliveryStatus === 'diterima');
                $summary = "Pengiriman kepada {$recipientName}"
                    . ($recordData['courier_name'] ? " via {$recordData['courier_name']}" : '')
                    . ($recordData['tracking_number'] ? " (Resi: {$recordData['tracking_number']})" : '')
                    . ' — Status: ' . self::deliveryStatusLabel($deliveryStatus) . '.';
            } else {
                $pickupPerson = trim((string) ($payload['pickup_person_name'] ?? ''));
                if ($pickupPerson === '') {
                    throw new Exception('Nama pengambil (pickup) wajib diisi.');
                }

                $pickedUpAt = $this->parseDateTimeOrNull($payload['picked_up_at'] ?? null, 'Waktu pickup');
                if ($pickedUpAt === null) {
                    throw new Exception('Waktu pickup wajib diisi.');
                }

                $recordData['pickup_person_name'] = $pickupPerson;
                $recordData['picked_up_at'] = $pickedUpAt;
                $recordData['delivery_status'] = 'diambil';
                $recordData['handed_over_by'] = (int) $actor->id;

                $isHandoverRecorded = true;
                $summary = "Pickup diambil oleh {$pickupPerson} pada {$pickedUpAt} (diserahkan oleh {$actor->name}).";
            }

            if ($existing) {
                Database::query(
                    'UPDATE delivery_records
                     SET fulfillment_type = ?, recipient_name = ?, recipient_phone = ?, shipping_address = ?,
                         courier_name = ?, shipped_at = ?, tracking_number = ?, delivery_status = ?,
                         pickup_person_name = ?, picked_up_at = ?, handed_over_by = ?, handover_proof_file = ?,
                         notes = ?, updated_at = ?
                     WHERE id = ?',
                    [
                        $recordData['fulfillment_type'],
                        $recordData['recipient_name'],
                        $recordData['recipient_phone'],
                        $recordData['shipping_address'],
                        $recordData['courier_name'],
                        $recordData['shipped_at'],
                        $recordData['tracking_number'],
                        $recordData['delivery_status'],
                        $recordData['pickup_person_name'],
                        $recordData['picked_up_at'],
                        $recordData['handed_over_by'],
                        $recordData['handover_proof_file'],
                        $recordData['notes'],
                        $now,
                        (int) $existing['id'],
                    ]
                );
            } else {
                Database::query(
                    'INSERT INTO delivery_records
                        (order_id, fulfillment_type, recipient_name, recipient_phone, shipping_address,
                         courier_name, shipped_at, tracking_number, delivery_status,
                         pickup_person_name, picked_up_at, handed_over_by, handover_proof_file,
                         notes, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $orderId,
                        $recordData['fulfillment_type'],
                        $recordData['recipient_name'],
                        $recordData['recipient_phone'],
                        $recordData['shipping_address'],
                        $recordData['courier_name'],
                        $recordData['shipped_at'],
                        $recordData['tracking_number'],
                        $recordData['delivery_status'],
                        $recordData['pickup_person_name'],
                        $recordData['picked_up_at'],
                        $recordData['handed_over_by'],
                        $recordData['handover_proof_file'],
                        $recordData['notes'],
                        $now,
                        $now,
                    ]
                );
            }

            // Update Stage 9 & Order status strictly per completion rule
            $fromStage9Status = (string) $stage9['status'];
            $stage9Assigned = !empty($stage9['assigned_to']) ? (int) $stage9['assigned_to'] : (int) $actor->id;
            $stage9Executed = !empty($stage9['executed_by']) ? (int) $stage9['executed_by'] : (int) $actor->id;
            $stage9Started = !empty($stage9['started_at']) ? (string) $stage9['started_at'] : $now;
            $stage9Evidence = $finalProof ?: $stage9['evidence_file'];

            if ($isHandoverRecorded) {
                $newStage9Status = 'disetujui';
                $newOrderStatus = 'Selesai';

                Database::query(
                    'UPDATE order_production_stages
                     SET status = ?, assigned_to = ?, executed_by = ?, verified_by = ?, work_notes = ?,
                         evidence_file = ?, revision_notes = NULL, started_at = ?, submitted_at = ?,
                         verified_at = ?, version = version + 1, updated_at = ?
                     WHERE id = ?',
                    [
                        $newStage9Status,
                        $stage9Assigned,
                        $stage9Executed,
                        (int) $actor->id,
                        $summary . ($notes ? " Catatan: {$notes}" : ''),
                        $stage9Evidence,
                        $stage9Started,
                        !empty($stage9['submitted_at']) ? (string) $stage9['submitted_at'] : $now,
                        $now,
                        $now,
                        (int) $stage9['id'],
                    ]
                );
            } else {
                $newStage9Status = 'diproses';
                $newOrderStatus = 'Pengiriman atau Pickup';

                Database::query(
                    'UPDATE order_production_stages
                     SET status = ?, assigned_to = ?, executed_by = ?, verified_by = NULL, verified_at = NULL,
                         work_notes = ?, evidence_file = ?, started_at = ?, version = version + 1, updated_at = ?
                     WHERE id = ?',
                    [
                        $newStage9Status,
                        $stage9Assigned,
                        (int) $actor->id,
                        $summary . ($notes ? " Catatan: {$notes}" : ''),
                        $stage9Evidence,
                        $stage9Started,
                        $now,
                        (int) $stage9['id'],
                    ]
                );
            }

            Database::query(
                'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                [$newOrderStatus, (int) $actor->id, $now, $orderId]
            );

            $this->recordHistory(
                $orderId,
                (int) $stage9['id'],
                (int) $stage9['stage_id'],
                (int) $actor->id,
                $isHandoverRecorded ? 'delivery_completed' : 'delivery_updated',
                $fromStage9Status,
                $newStage9Status,
                $summary . ($notes ? " Catatan: {$notes}" : ''),
                $finalProof
            );

            AuditLogService::record(
                'delivery.recorded',
                'delivery',
                $orderId,
                $existing ?: null,
                array_merge($recordData, [
                    'kode_order'         => (string) $order['kode_order'],
                    'handover_completed' => $isHandoverRecorded,
                    'order_status_after' => $newOrderStatus,
                ]),
                $summary,
                (int) $actor->id
            );

            $delivery = DeliveryRecord::firstWhere('order_id', $orderId);
            if (!$delivery) {
                throw new Exception('Gagal memuat ulang catatan pengiriman/pickup.');
            }

            $notifData = [
                'order_id'             => $orderId,
                'kode_order'           => (string) $order['kode_order'],
                'is_handover_recorded' => $isHandoverRecorded,
                'summary'              => $summary,
            ];

            return $delivery;
        });

        if ($notifData !== null) {
            $this->dispatchNotification(function () use ($notifData, $actor): void {
                $orderId = (int) $notifData['order_id'];
                $orderCode = $notifData['kode_order'];
                $isHandoverRecorded = (bool) $notifData['is_handover_recorded'];
                $summary = $notifData['summary'];
                $link = "/orders/{$orderId}#production";

                NotificationService::notifyUsersWithPermission(
                    'production.assign',
                    $isHandoverRecorded ? "Pesanan Selesai: {$orderCode}" : "Pembaruan Pengiriman: {$orderCode}",
                    "{$actor->name} mencatat: {$summary}",
                    'delivery',
                    $link,
                    [(int) $actor->id]
                );
            });
        }

        return $delivery;
    }

    public function hasRecordedHandover(int $orderId): bool
    {
        $row = Database::fetch(
            'SELECT fulfillment_type, delivery_status, picked_up_at FROM delivery_records WHERE order_id = ? LIMIT 1',
            [$orderId]
        );
        if (!$row) {
            return false;
        }
        if ($row['fulfillment_type'] === 'pickup' && !empty($row['picked_up_at'])) {
            return true;
        }
        if ($row['fulfillment_type'] === 'kirim' && $row['delivery_status'] === 'diterima') {
            return true;
        }
        return false;
    }

    public function getDeliveryRecord(int $orderId): ?DeliveryRecord
    {
        return DeliveryRecord::firstWhere('order_id', $orderId);
    }

    public function getOrderHistories(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT h.*, ops.stage_code, ops.stage_name, ops.sequence AS stage_sequence, u.name AS actor_name
             FROM production_stage_histories h
             LEFT JOIN order_production_stages ops ON ops.id = h.order_production_stage_id
             LEFT JOIN users u ON u.id = h.actor_user_id
             WHERE h.order_id = ?
             ORDER BY h.created_at DESC, h.id DESC',
            [$orderId]
        );
    }

    public function getActiveMasterStages(): array
    {
        return Database::fetchAll(
            'SELECT id, code, name, sequence, default_role_name, permission_prefix, requires_verification
             FROM production_stages
             WHERE is_active = 1
             ORDER BY sequence ASC, id ASC'
        );
    }

    public function getAssignableUsers(): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.name, u.email, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL AND u.is_active = 1
             ORDER BY u.name ASC'
        );
    }

    /**
     * Get active employees authorized to execute a specific production stage,
     * sorted with primary-role specialists first, then other authorized users alphabetically.
     */
    public function getAssignableUsersForStage(string $stageCode): array
    {
        $stageMeta = Database::fetch(
            'SELECT default_role_name FROM production_stages WHERE code = ? LIMIT 1',
            [$stageCode]
        );
        $defaultRoleName = trim((string) ($stageMeta['default_role_name'] ?? ''));

        $userRows = Database::fetchAll(
            'SELECT u.*, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL AND u.is_active = 1
             ORDER BY u.name ASC'
        );

        $hydratedUsers = [];
        foreach ($userRows as $idx => $row) {
            $hydratedUsers[$idx] = User::hydrate($row);
        }

        return $this->filterAndSortAssignableUsers($userRows, $hydratedUsers, $stageCode, $defaultRoleName);
    }

    /**
     * Get stage-filtered assignable users keyed by stage_code for all active master stages
     * using a single users query.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getAssignableUsersByStage(): array
    {
        $masterStages = $this->getActiveMasterStages();
        if (empty($masterStages)) {
            return [];
        }

        $userRows = Database::fetchAll(
            'SELECT u.*, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL AND u.is_active = 1
             ORDER BY u.name ASC'
        );

        $hydratedUsers = [];
        foreach ($userRows as $idx => $row) {
            $hydratedUsers[$idx] = User::hydrate($row);
        }

        $byStage = [];
        foreach ($masterStages as $ms) {
            $code = (string) $ms['code'];
            $defaultRoleName = trim((string) ($ms['default_role_name'] ?? ''));
            $byStage[$code] = $this->filterAndSortAssignableUsers($userRows, $hydratedUsers, $code, $defaultRoleName);
        }

        return $byStage;
    }

    /**
     * Summarize an employee's role-based workflow stage capabilities.
     *
     * @return array<string, mixed>
     */
    public function getUserStageCapabilities(User $actor): array
    {
        $masterStages = $this->getActiveMasterStages();
        $isCoordinator = $actor->isSuperAdmin()
            || $actor->isFullAccess()
            || $actor->can('production.assign')
            || $actor->can('production.override');

        $submitStages = [];
        $verifyStages = [];
        $submitStageNames = [];
        $verifyStageNames = [];

        foreach ($masterStages as $ms) {
            $code = (string) $ms['code'];
            $name = (string) $ms['name'];

            if ($this->canUserSubmitStage($actor, $code, false)) {
                $submitStages[] = $code;
                $submitStageNames[$code] = $name;
            }
            if ($this->canUserVerifyStage($actor, $code)) {
                $verifyStages[] = $code;
                $verifyStageNames[$code] = $name;
            }
        }

        $relevantStages = array_values(array_unique(array_merge($submitStages, $verifyStages)));

        $roleLabel = $actor->role()?->name;
        if (!$roleLabel) {
            $roleNames = RbacService::getUserRoleNames($actor);
            $roleLabel = $roleNames[0] ?? 'Pegawai';
        }

        return [
            'is_coordinator'     => $isCoordinator,
            'submit_stages'      => $submitStages,
            'verify_stages'      => $verifyStages,
            'relevant_stages'    => $relevantStages,
            'submit_stage_names' => $submitStageNames,
            'verify_stage_names' => $verifyStageNames,
            'role_label'         => (string) $roleLabel,
        ];
    }

    public function getUsersMap(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT u.id, u.name, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.id IN ({$placeholders})",
            $ids
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r;
        }
        return $map;
    }

    /**
     * Build monitoring dashboard summary stats and paginated orders with 9-stage progress.
     */
    public function getMonitoringData(array $filters = [], int $perPage = 15, ?User $viewer = null): array
    {
        // Backfill any newly created orders that do not have workflow rows yet
        $missing = Database::fetchAll(
            'SELECT o.id FROM orders o
             WHERE o.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM order_production_stages ops WHERE ops.order_id = o.id)'
        );
        foreach ($missing as $m) {
            $this->ensureStagesInitialized((int) $m['id']);
        }

        $capabilities = $viewer ? $this->getUserStageCapabilities($viewer) : null;
        $viewerCanSelfApprove = $viewer ? $viewer->can('production.self_approve') : false;

        // Subquery deriving each order's current active stage sequence:
        // lowest sequence stage not in ('disetujui', 'dibatalkan'); fallback to max sequence (9) when all approved.
        $currentStageJoin = "
            LEFT JOIN (
                SELECT ops1.order_id,
                       COALESCE(
                           MIN(CASE WHEN ops1.status NOT IN ('disetujui', 'dibatalkan') THEN ops1.sequence END),
                           MAX(ops1.sequence)
                       ) AS current_seq
                FROM order_production_stages ops1
                GROUP BY ops1.order_id
            ) cur_seq ON cur_seq.order_id = o.id
            LEFT JOIN order_production_stages cur_stage
                ON cur_stage.order_id = o.id AND cur_stage.sequence = cur_seq.current_seq
        ";

        // Role-scoped task condition for specialist viewer ("Tugas Role Saya")
        $myRoleClause = null;
        $myRoleParams = [];
        if ($viewer && $capabilities && !empty($capabilities['relevant_stages'])) {
            $orParts = [];
            $submitStages = $capabilities['submit_stages'];
            $verifyStages = $capabilities['verify_stages'];

            if (!empty($submitStages)) {
                $phSubmit = implode(',', array_fill(0, count($submitStages), '?'));
                $orParts[] = "(cur_stage.stage_code IN ({$phSubmit}) AND cur_stage.status IN ('menunggu', 'diproses', 'revisi') AND (cur_stage.assigned_to IS NULL OR cur_stage.assigned_to = ?))";
                foreach ($submitStages as $sc) {
                    $myRoleParams[] = $sc;
                }
                $myRoleParams[] = (int) $viewer->id;
            }

            if (!empty($verifyStages)) {
                $phVerify = implode(',', array_fill(0, count($verifyStages), '?'));
                if ($viewerCanSelfApprove) {
                    $orParts[] = "EXISTS (SELECT 1 FROM order_production_stages ops_vr WHERE ops_vr.order_id = o.id AND ops_vr.stage_code IN ({$phVerify}) AND ops_vr.status = 'menunggu_verifikasi')";
                    foreach ($verifyStages as $vc) {
                        $myRoleParams[] = $vc;
                    }
                } else {
                    $orParts[] = "EXISTS (SELECT 1 FROM order_production_stages ops_vr WHERE ops_vr.order_id = o.id AND ops_vr.stage_code IN ({$phVerify}) AND ops_vr.status = 'menunggu_verifikasi' AND (ops_vr.executed_by IS NULL OR ops_vr.executed_by != ?))";
                    foreach ($verifyStages as $vc) {
                        $myRoleParams[] = $vc;
                    }
                    $myRoleParams[] = (int) $viewer->id;
                }
            }

            if (!empty($orParts)) {
                $myRoleClause = "COALESCE(o.status_produksi, '') != 'Selesai' AND (" . implode(' OR ', $orParts) . ')';
            }
        }

        // Summary KPI counts across all non-deleted orders
        $today = date('Y-m-d');
        $summary = [
            'total_active' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND COALESCE(status_produksi, '') != 'Selesai'"
            ),
            'menunggu_verifikasi' => (int) Database::fetchColumn(
                "SELECT COUNT(DISTINCT o.id)
                 FROM orders o
                 JOIN order_production_stages ops ON ops.order_id = o.id
                 WHERE o.deleted_at IS NULL
                   AND COALESCE(o.status_produksi, '') != 'Selesai'
                   AND ops.status = 'menunggu_verifikasi'"
            ),
            'revisi' => (int) Database::fetchColumn(
                "SELECT COUNT(DISTINCT o.id)
                 FROM orders o
                 JOIN order_production_stages ops ON ops.order_id = o.id
                 WHERE o.deleted_at IS NULL
                   AND COALESCE(o.status_produksi, '') != 'Selesai'
                   AND ops.status = 'revisi'"
            ),
            'tertunda' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM orders
                 WHERE deleted_at IS NULL
                   AND COALESCE(status_produksi, '') != 'Selesai'
                   AND deadline IS NOT NULL
                   AND deadline < ?",
                [$today]
            ),
            'selesai' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status_produksi = 'Selesai'"
            ),
            'my_role_tasks' => $myRoleClause !== null
                ? (int) Database::fetchColumn(
                    "SELECT COUNT(*) FROM orders o {$currentStageJoin} WHERE o.deleted_at IS NULL AND {$myRoleClause}",
                    $myRoleParams
                )
                : 0,
        ];

        $where = ['o.deleted_at IS NULL'];
        $params = [];

        $scope = trim((string) ($filters['scope'] ?? 'all'));
        if ($scope === 'my_role' && $myRoleClause !== null) {
            $where[] = $myRoleClause;
            foreach ($myRoleParams as $mp) {
                $params[] = $mp;
            }
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'aktif') {
            $where[] = "COALESCE(o.status_produksi, '') != 'Selesai'";
        } elseif ($status === 'selesai') {
            $where[] = "o.status_produksi = 'Selesai'";
        } elseif ($status === 'tertunda') {
            $where[] = "COALESCE(o.status_produksi, '') != 'Selesai' AND o.deadline IS NOT NULL AND o.deadline < ?";
            $params[] = $today;
        } elseif (in_array($status, ['menunggu', 'diproses', 'menunggu_verifikasi', 'revisi'], true)) {
            if ($status === 'menunggu') {
                $where[] = "COALESCE(o.status_produksi, '') != 'Selesai' AND cur_stage.status = 'menunggu'";
            } else {
                $where[] = "COALESCE(o.status_produksi, '') != 'Selesai' AND EXISTS (SELECT 1 FROM order_production_stages ops_st WHERE ops_st.order_id = o.id AND ops_st.status = ?)";
                $params[] = $status;
            }
        }

        $stageCode = trim((string) ($filters['stage_code'] ?? ''));
        if ($stageCode !== '') {
            if (in_array($status, ['diproses', 'menunggu_verifikasi', 'revisi'], true)) {
                $where[] = 'EXISTS (SELECT 1 FROM order_production_stages ops_sc WHERE ops_sc.order_id = o.id AND ops_sc.stage_code = ? AND ops_sc.status = ?)';
                $params[] = $stageCode;
                $params[] = $status;
            } else {
                $where[] = 'cur_stage.stage_code = ?';
                $params[] = $stageCode;
            }
        }

        $assigneeId = (int) ($filters['assignee_id'] ?? 0);
        if ($assigneeId > 0) {
            if ($stageCode !== '') {
                $where[] = 'EXISTS (SELECT 1 FROM order_production_stages ops_as WHERE ops_as.order_id = o.id AND ops_as.stage_code = ? AND ops_as.assigned_to = ?)';
                $params[] = $stageCode;
                $params[] = $assigneeId;
            } else {
                $where[] = 'EXISTS (SELECT 1 FROM order_production_stages ops_as WHERE ops_as.order_id = o.id AND ops_as.assigned_to = ?)';
                $params[] = $assigneeId;
            }
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
            $where[] = 'o.tanggal_masuk >= ?';
            $params[] = date('Y-m-d', strtotime($dateFrom));
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && strtotime($dateTo) !== false) {
            $where[] = 'o.tanggal_masuk <= ?';
            $params[] = date('Y-m-d', strtotime($dateTo));
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $where[] = '(o.kode_order LIKE ? OR o.nama_team LIKE ? OR c.company_name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $fromSql = "FROM orders o LEFT JOIN customers c ON c.id = o.customer_id {$currentStageJoin}";

        $req = Request::capture();
        $perPage = max(1, $perPage);
        $page = max(1, (int) $req->query('page', 1));
        $total = (int) Database::fetchColumn("SELECT COUNT(*) {$fromSql} WHERE {$whereSql}", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $offset = ($page - 1) * $perPage;

        $orderSql = "ORDER BY
            CASE WHEN COALESCE(o.status_produksi, '') = 'Selesai' THEN 2 ELSE 0 END ASC,
            CASE WHEN cur_stage.status = 'revisi' THEN 0
                 WHEN cur_stage.status = 'menunggu_verifikasi' THEN 1
                 ELSE 2 END ASC,
            CASE WHEN o.deadline IS NULL THEN 1 ELSE 0 END ASC,
            o.deadline ASC,
            o.id DESC";

        $orderRows = Database::fetchAll(
            "SELECT o.*, c.company_name AS customer_company_name, c.contact_person AS customer_contact_person,
                    cur_stage.id AS cur_stage_id, cur_stage.stage_code AS cur_stage_code,
                    cur_stage.stage_name AS cur_stage_name, cur_stage.sequence AS cur_stage_seq,
                    cur_stage.status AS cur_stage_status, cur_stage.assigned_to AS cur_stage_assigned_to,
                    cur_stage.executed_by AS cur_stage_executed_by, cur_stage.pattern_process AS cur_stage_pattern_process,
                    cur_stage.version AS cur_stage_version
             {$fromSql}
             WHERE {$whereSql}
             {$orderSql}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // Bulk load stages, deliveries, latest history, and user names for current page (zero N+1)
        $orderIds = array_map(fn($r) => (int) $r['id'], $orderRows);
        $stagesByOrder = [];
        $deliveryByOrder = [];
        $latestHistoryByOrder = [];
        $userIds = [];

        if (!empty($orderIds)) {
            $ph = implode(',', array_fill(0, count($orderIds), '?'));

            $allStages = Database::fetchAll(
                "SELECT * FROM order_production_stages WHERE order_id IN ({$ph}) ORDER BY sequence ASC, id ASC",
                $orderIds
            );
            foreach ($allStages as $st) {
                $oid = (int) $st['order_id'];
                $stagesByOrder[$oid][] = OrderProductionStage::hydrate($st);
                if (!empty($st['assigned_to'])) $userIds[] = (int) $st['assigned_to'];
                if (!empty($st['executed_by'])) $userIds[] = (int) $st['executed_by'];
                if (!empty($st['verified_by'])) $userIds[] = (int) $st['verified_by'];
            }

            $allDeliveries = Database::fetchAll(
                "SELECT * FROM delivery_records WHERE order_id IN ({$ph})",
                $orderIds
            );
            foreach ($allDeliveries as $del) {
                $deliveryByOrder[(int) $del['order_id']] = DeliveryRecord::hydrate($del);
            }

            $allHistories = Database::fetchAll(
                "SELECT h.order_id, h.action, h.to_status, h.notes, h.created_at, h.actor_user_id, ops.stage_name
                 FROM production_stage_histories h
                 LEFT JOIN order_production_stages ops ON ops.id = h.order_production_stage_id
                 WHERE h.order_id IN ({$ph})
                 ORDER BY h.created_at DESC, h.id DESC",
                $orderIds
            );
            foreach ($allHistories as $h) {
                $oid = (int) $h['order_id'];
                if (!isset($latestHistoryByOrder[$oid])) {
                    $latestHistoryByOrder[$oid] = $h;
                    if (!empty($h['actor_user_id'])) $userIds[] = (int) $h['actor_user_id'];
                }
            }
        }

        $usersMap = $this->getUsersMap($userIds);
        $viewerCanDelivery = $viewer ? ($viewer->can('delivery.submit') || $viewer->can('delivery.verify')) : false;

        $items = [];
        foreach ($orderRows as $row) {
            $oid = (int) $row['id'];
            $orderModel = Order::hydrate($row);
            $stages = $stagesByOrder[$oid] ?? [];

            $approvedCount = 0;
            $hasRevision = false;
            $hasWaitingVerify = false;
            $polaProcess = null;
            $stageBySeq = [];
            foreach ($stages as $st) {
                $stageBySeq[(int) $st->sequence] = $st;
                if ($st->status === 'disetujui') $approvedCount++;
                if ($st->status === 'revisi') $hasRevision = true;
                if ($st->status === 'menunggu_verifikasi') $hasWaitingVerify = true;
                if ($st->stage_code === 'pola' && !empty($st->pattern_process)) {
                    $polaProcess = $st->pattern_process;
                }
            }

            $curStageAssignedTo = !empty($row['cur_stage_assigned_to']) ? (int) $row['cur_stage_assigned_to'] : null;
            $curStageVersion = (int) ($row['cur_stage_version'] ?? 1);
            $curStageCode = (string) ($row['cur_stage_code'] ?? '');
            $curStageSeq = (int) ($row['cur_stage_seq'] ?? 1);
            $curStageStatus = (string) ($row['cur_stage_status'] ?? 'menunggu');

            $assignedUserId = $curStageAssignedTo
                ?? (!empty($row['cur_stage_executed_by']) ? (int) $row['cur_stage_executed_by'] : null);

            $isCompleted = ($orderModel->status_produksi === 'Selesai');
            $isOverdue = !$isCompleted
                && $orderModel->deadline !== null
                && $orderModel->deadline->toDateString() < $today;

            // Compute per-viewer quick-action flags
            $viewerCanStartCurrent = false;
            $viewerCanWorkCurrent = false;
            $viewerIsRelevant = false;
            $viewerIsOwner = false;
            $viewerLockedByOther = false;

            if ($viewer && $capabilities) {
                $isCoordinator = (bool) $capabilities['is_coordinator'];
                $prevApproved = ($curStageSeq <= 1)
                    || (isset($stageBySeq[$curStageSeq - 1]) && $stageBySeq[$curStageSeq - 1]->status === 'disetujui');

                $canSubmitCur = $curStageCode !== '' && in_array($curStageCode, $capabilities['submit_stages'], true);
                $canVerifyCur = $curStageCode !== '' && in_array($curStageCode, $capabilities['verify_stages'], true);

                $viewerIsOwner = $curStageAssignedTo !== null && $curStageAssignedTo === (int) $viewer->id;
                $viewerLockedByOther = !$isCompleted
                    && $curStageAssignedTo !== null
                    && $curStageAssignedTo !== (int) $viewer->id
                    && $canSubmitCur
                    && in_array($curStageStatus, ['menunggu', 'diproses', 'revisi'], true);

                $ownerMatchesOrOpen = $curStageAssignedTo === null || $viewerIsOwner;

                $viewerCanStartCurrent = !$isCompleted
                    && !empty($row['cur_stage_id'])
                    && $prevApproved
                    && in_array($curStageStatus, ['menunggu', 'revisi'], true)
                    && $canSubmitCur
                    && $ownerMatchesOrOpen;

                $viewerCanWorkCurrent = !$isCompleted && (
                    $canSubmitCur
                    || $canVerifyCur
                    || (in_array($curStageCode, ['finishing_qc', 'pengiriman_pickup'], true) && $viewerCanDelivery)
                );

                $hasVerifyTaskForViewer = false;
                if (!empty($capabilities['verify_stages'])) {
                    foreach ($stages as $st) {
                        if (
                            $st->status === 'menunggu_verifikasi'
                            && in_array((string) $st->stage_code, $capabilities['verify_stages'], true)
                            && ($st->executed_by === null || (int) $st->executed_by !== (int) $viewer->id || $viewerCanSelfApprove)
                        ) {
                            $hasVerifyTaskForViewer = true;
                            break;
                        }
                    }
                }

                $viewerIsRelevant = $isCoordinator
                    || ($curStageCode !== '' && in_array($curStageCode, $capabilities['relevant_stages'], true))
                    || $hasVerifyTaskForViewer;
            }

            $items[] = [
                'order'            => $orderModel,
                'customer_name'    => $row['customer_company_name'] ?? '-',
                'customer_contact' => $row['customer_contact_person'] ?? null,
                'stages'           => $stages,
                'approved_count'   => $approvedCount,
                'total_stages'     => max(1, count($stages)),
                'current_stage'    => [
                    'id'              => $row['cur_stage_id'] ? (int) $row['cur_stage_id'] : null,
                    'code'            => $curStageCode,
                    'name'            => $row['cur_stage_name'] ?? ($orderModel->status_produksi ?: '-'),
                    'sequence'        => $curStageSeq,
                    'status'          => $curStageStatus,
                    'version'         => $curStageVersion,
                    'assigned_to'     => $curStageAssignedTo,
                    'assignee_name'   => $assignedUserId && isset($usersMap[$assignedUserId]) ? $usersMap[$assignedUserId]['name'] : null,
                    'assignee_role'   => $assignedUserId && isset($usersMap[$assignedUserId]) ? $usersMap[$assignedUserId]['role_name'] : null,
                    'pattern_process' => $polaProcess,
                ],
                'cur_stage_version'        => $curStageVersion,
                'cur_stage_assigned_to'    => $curStageAssignedTo,
                'viewer_is_owner'          => $viewerIsOwner,
                'viewer_locked_by_other'   => $viewerLockedByOther,
                'viewer_can_start_current' => $viewerCanStartCurrent,
                'viewer_can_work_current'  => $viewerCanWorkCurrent,
                'viewer_is_relevant'       => $viewerIsRelevant,
                'has_revision'             => $hasRevision,
                'has_waiting_verify'       => $hasWaitingVerify,
                'is_overdue'               => $isOverdue,
                'delivery'                 => $deliveryByOrder[$oid] ?? null,
                'latest_history'           => $latestHistoryByOrder[$oid] ?? null,
                'latest_actor_name'        => isset($latestHistoryByOrder[$oid]['actor_user_id'])
                    ? ($usersMap[(int) $latestHistoryByOrder[$oid]['actor_user_id']]['name'] ?? 'Sistem')
                    : null,
            ];
        }

        $paginator = new Paginator($items, $total, $perPage, $page, $req->query());

        return [
            'summary'   => $summary,
            'paginator' => $paginator,
            'items'     => $items,
        ];
    }

    // -------------------------------------------------------------------------
    // Internal Helpers
    // -------------------------------------------------------------------------

    private function getStageDefaultRoleName(string $stageCode): string
    {
        $stageMeta = Database::fetch(
            'SELECT default_role_name FROM production_stages WHERE code = ? LIMIT 1',
            [$stageCode]
        );
        return trim((string) ($stageMeta['default_role_name'] ?? ''));
    }

    private function forUpdateSql(): string
    {
        return Database::driver() === 'sqlite' ? '' : ' FOR UPDATE';
    }

    /**
     * Lock parent order first (prevents deadlocks), then lock the stage row and verify optimistic version.
     *
     * @return array{0: array, 1: array}
     */
    private function lockOrderAndStage(int $orderStageId, ?int $expectedVersion = null): array
    {
        $meta = Database::fetch(
            'SELECT order_id FROM order_production_stages WHERE id = ? LIMIT 1',
            [$orderStageId]
        );
        if (!$meta) {
            throw new Exception('Data tahap produksi tidak ditemukan.');
        }

        $forUpdate = $this->forUpdateSql();
        $order = Database::fetch(
            "SELECT * FROM orders WHERE id = ? AND deleted_at IS NULL{$forUpdate}",
            [(int) $meta['order_id']]
        );
        if (!$order) {
            throw new Exception('Pesanan terkait tidak ditemukan.');
        }

        $stage = Database::fetch(
            "SELECT * FROM order_production_stages WHERE id = ?{$forUpdate}",
            [$orderStageId]
        );
        if (!$stage) {
            throw new Exception('Data tahap produksi tidak ditemukan.');
        }

        if ($expectedVersion !== null && (int) $stage['version'] !== $expectedVersion) {
            throw new Exception('Data tahap telah diubah oleh pengguna lain. Silakan muat ulang halaman.');
        }

        return [$order, $stage];
    }

    private function assertPreviousStageApproved(int $orderId, int $sequence): void
    {
        if ($sequence <= 1) {
            return;
        }

        $forUpdate = $this->forUpdateSql();
        $prev = Database::fetch(
            "SELECT id, stage_name, sequence, status
             FROM order_production_stages
             WHERE order_id = ? AND sequence = ?
             LIMIT 1{$forUpdate}",
            [$orderId, $sequence - 1]
        );

        if (!$prev) {
            throw new Exception('Tahap produksi sebelumnya tidak ditemukan. Pastikan urutan workflow valid.');
        }

        if ((string) $prev['status'] !== 'disetujui') {
            $prevStatusLabel = self::statusLabel((string) $prev['status']);
            throw new Exception(
                "Tahap ini masih terkunci. Tahap sebelumnya ({$prev['stage_name']}) harus berstatus Disetujui terlebih dahulu (status saat ini: {$prevStatusLabel})."
            );
        }
    }

    public function canUserSubmitStage(User $actor, string $stageCode, bool $allowOverride = false): bool
    {
        $prefix = self::stagePermissionPrefix($stageCode);
        if ($actor->can("{$prefix}.submit")) {
            return true;
        }
        if ($stageCode === 'input_pesanan' && ($actor->can('orders.create') || $actor->can('orders.edit'))) {
            return true;
        }
        if ($allowOverride && $actor->can('production.override')) {
            return true;
        }
        return false;
    }

    public function canUserVerifyStage(User $actor, string $stageCode): bool
    {
        $prefix = self::stagePermissionPrefix($stageCode);
        if ($actor->can("{$prefix}.verify")) {
            return true;
        }
        if ($stageCode === 'input_pesanan' && $actor->can('orders.edit')) {
            return true;
        }
        return false;
    }

    /**
     * Filter and sort pre-fetched active users for a stage's role eligibility.
     *
     * @param array<int, array<string, mixed>> $userRows
     * @param array<int, User>                 $hydratedUsers
     * @return array<int, array<string, mixed>>
     */
    private function filterAndSortAssignableUsers(
        array $userRows,
        array $hydratedUsers,
        string $stageCode,
        string $defaultRoleName
    ): array {
        $eligible = [];
        foreach ($userRows as $idx => $row) {
            $user = $hydratedUsers[$idx];
            if (!$this->canUserSubmitStage($user, $stageCode, false)) {
                continue;
            }
            $roleName = (string) ($row['role_name'] ?? '');
            $isPrimaryRole = $defaultRoleName !== '' && strcasecmp($roleName, $defaultRoleName) === 0;
            $eligible[] = [
                'id'              => (int) $row['id'],
                'name'            => (string) $row['name'],
                'email'           => (string) ($row['email'] ?? ''),
                'role_name'       => $roleName,
                'is_primary_role' => $isPrimaryRole,
            ];
        }

        usort($eligible, static function (array $a, array $b): int {
            if ($a['is_primary_role'] !== $b['is_primary_role']) {
                return $a['is_primary_role'] ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return $eligible;
    }

    private function dispatchNotification(callable $fn): void
    {
        try {
            if (class_exists(NotificationService::class)) {
                $fn();
            }
        } catch (\Throwable) {
            // Keep workflow transactions atomic and resilient against notification failures
        }
    }

    private function syncOrderProductionStatus(int $orderId, int $actorId, string $now): string
    {
        $stages = Database::fetchAll(
            'SELECT stage_code, stage_name, sequence, status
             FROM order_production_stages
             WHERE order_id = ?
             ORDER BY sequence ASC, id ASC',
            [$orderId]
        );

        $newStatus = 'Input Pesanan';
        $allCancelled = !empty($stages);
        $stage9Approved = false;
        $firstPending = null;

        foreach ($stages as $st) {
            if ($st['status'] !== 'dibatalkan') {
                $allCancelled = false;
            }
            if ($st['stage_code'] === 'pengiriman_pickup' && $st['status'] === 'disetujui') {
                $stage9Approved = true;
            }
            if ($firstPending === null && !in_array($st['status'], ['disetujui', 'dibatalkan'], true)) {
                $firstPending = $st;
            }
        }

        if ($allCancelled) {
            $newStatus = 'Dibatalkan';
        } elseif ($firstPending !== null) {
            $newStatus = (string) $firstPending['stage_name'];
        } elseif ($stage9Approved && $this->hasRecordedHandover($orderId)) {
            $newStatus = 'Selesai';
        } else {
            $newStatus = 'Pengiriman atau Pickup';
        }

        Database::query(
            'UPDATE orders SET status_produksi = ?, updated_by = ?, updated_at = ? WHERE id = ?',
            [$newStatus, $actorId, $now, $orderId]
        );

        return $newStatus;
    }

    private function recordHistory(
        int $orderId,
        int $orderStageId,
        int $stageId,
        ?int $actorUserId,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $notes = null,
        ?string $evidenceFile = null
    ): void {
        Database::query(
            'INSERT INTO production_stage_histories
                (order_id, order_production_stage_id, stage_id, actor_user_id, action, from_status, to_status, notes, evidence_file, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId,
                $orderStageId,
                $stageId,
                $actorUserId,
                $action,
                $fromStatus,
                $toStatus,
                $notes,
                $evidenceFile,
                date('Y-m-d H:i:s'),
            ]
        );
    }

    private function parseDateTimeOrNull(mixed $value, string $fieldLabel): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        $normalized = str_replace('T', ' ', $str);
        try {
            $dt = new DateTimeImmutable($normalized);
            return $dt->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw new Exception("{$fieldLabel} memiliki format tanggal/waktu yang tidak valid.");
        }
    }
}
