<?php

namespace App\Http\Controllers;

use App\Models\OrderProductionStage;
use App\Models\User;
use App\Services\ProductionWorkflowService;
use Core\Request;
use Core\Response;
use Core\UploadedFile;
use Exception;

class ProductionWorkflowController extends Controller
{
    private ProductionWorkflowService $workflowService;

    public function __construct()
    {
        $this->workflowService = new ProductionWorkflowService();
    }

    /**
     * Dashboard monitoring produksi 9 tahap.
     */
    public function monitoring(Request $request): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        if (!$actor->can('production.view')) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => 'Anda tidak memiliki izin melihat monitoring produksi.'], 403);
            }
            Response::abort(403, 'Anda tidak memiliki izin melihat monitoring produksi.');
        }

        $filters = [
            'status'      => trim((string) $request->query('status', '')),
            'stage_code'  => trim((string) $request->query('stage_code', '')),
            'assignee_id' => trim((string) $request->query('assignee_id', '')),
            'date_from'   => trim((string) $request->query('date_from', '')),
            'date_to'     => trim((string) $request->query('date_to', '')),
            'search'      => trim((string) $request->query('search', '')),
        ];

        $data = $this->workflowService->getMonitoringData($filters, 15);
        $masterStages = $this->workflowService->getActiveMasterStages();
        $assignableUsers = $this->workflowService->getAssignableUsers();

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'summary' => $data['summary'],
                'filters' => $filters,
                'meta'    => [
                    'current_page' => $data['paginator']->currentPage(),
                    'last_page'    => $data['paginator']->lastPage(),
                    'per_page'     => $data['paginator']->perPage(),
                    'total'        => $data['paginator']->total(),
                ],
                'data'    => $data['items'],
            ]);
        }

        view('production.monitoring', [
            'summary'         => $data['summary'],
            'paginator'       => $data['paginator'],
            'items'           => $data['items'],
            'filters'         => $filters,
            'masterStages'    => $masterStages,
            'assignableUsers' => $assignableUsers,
        ]);
    }

    /**
     * Tugaskan pegawai pada tahap produksi.
     */
    public function assign(Request $request, int|string $orderStageId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $stageId = (int) $orderStageId;
        $orderId = $this->resolveOrderIdFromStage($stageId);

        $assigneeRaw = $request->input('assigned_to', $request->input('assignee_user_id'));
        if ($assigneeRaw === null || $assigneeRaw === '' || filter_var($assigneeRaw, FILTER_VALIDATE_INT) === false) {
            $this->respondError($request, 'Pegawai yang ditugaskan wajib dipilih.', $orderId, 422);
        }

        $expectedVersion = $this->extractExpectedVersion($request);

        try {
            $stage = $this->workflowService->assignStage($stageId, (int) $assigneeRaw, $actor, $expectedVersion);
            $assigneeName = $stage->assignedUser()?->name ?? 'pegawai terpilih';
            $message = "Penugasan tahap {$stage->stage_name} berhasil diperbarui ke {$assigneeName}.";

            $this->respondSuccess($request, $message, $stage, (int) $stage->order_id);
        } catch (Exception $e) {
            $this->respondError($request, $e->getMessage(), $orderId, $this->inferErrorStatus($e->getMessage()));
        }
    }

    /**
     * Mulai pengerjaan tahap (menunggu / revisi -> diproses).
     */
    public function start(Request $request, int|string $orderStageId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $stageId = (int) $orderStageId;
        $orderId = $this->resolveOrderIdFromStage($stageId);

        $request->validate([
            'notes'            => 'nullable|string|max:2000',
            'expected_version' => 'nullable|integer|min:1',
        ]);

        $notes = $request->input('notes');
        $expectedVersion = $this->extractExpectedVersion($request);

        try {
            $stage = $this->workflowService->startStage($stageId, $actor, is_string($notes) ? $notes : null, $expectedVersion);
            $message = "Pengerjaan tahap {$stage->stage_name} dimulai.";

            $this->respondSuccess($request, $message, $stage, (int) $stage->order_id);
        } catch (Exception $e) {
            $this->respondError($request, $e->getMessage(), $orderId, $this->inferErrorStatus($e->getMessage()));
        }
    }

    /**
     * Submit hasil pengerjaan tahap untuk verifikasi (+ optional evidence_file & pattern_process).
     */
    public function submit(Request $request, int|string $orderStageId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $stageId = (int) $orderStageId;
        $orderId = $this->resolveOrderIdFromStage($stageId);

        $request->validate([
            'work_notes'       => 'nullable|string|max:3000',
            'notes'            => 'nullable|string|max:3000',
            'pattern_process'  => 'nullable|string|in:bordir,sablon',
            'expected_version' => 'nullable|integer|min:1',
            'evidence_file'    => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $expectedVersion = $this->extractExpectedVersion($request);
        $storedPath = null;

        try {
            $file = $request->file('evidence_file');
            if ($file instanceof UploadedFile && $file->isValid()) {
                $storedPath = $file->store('production-evidence');
            }

            $payload = [
                'work_notes'      => $request->input('work_notes', $request->input('notes')),
                'pattern_process' => $request->input('pattern_process'),
                'evidence_file'   => $storedPath,
            ];

            $stage = $this->workflowService->submitStage($stageId, $actor, $payload, $expectedVersion);
            $message = "Hasil tahap {$stage->stage_name} berhasil dikirim untuk verifikasi.";

            $this->respondSuccess($request, $message, $stage, (int) $stage->order_id);
        } catch (Exception $e) {
            $this->cleanupUploadedFile($storedPath);
            $this->respondError($request, $e->getMessage(), $orderId, $this->inferErrorStatus($e->getMessage()));
        }
    }

    /**
     * Verifikasi tahap: setujui (approve) atau kembalikan revisi (revise).
     */
    public function verify(Request $request, int|string $orderStageId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $stageId = (int) $orderStageId;
        $orderId = $this->resolveOrderIdFromStage($stageId);

        $request->validate([
            'decision'         => 'required|string|in:approve,revise',
            'notes'            => 'nullable|string|max:3000',
            'revision_notes'   => 'nullable|string|max:3000',
            'expected_version' => 'nullable|integer|min:1',
        ]);

        $decision = strtolower(trim((string) $request->input('decision')));
        $notes = $request->input('notes', $request->input('revision_notes'));
        $expectedVersion = $this->extractExpectedVersion($request);

        try {
            $stage = $this->workflowService->verifyStage(
                $stageId,
                $actor,
                $decision,
                is_string($notes) ? $notes : null,
                $expectedVersion
            );

            $message = $decision === 'approve'
                ? "Tahap {$stage->stage_name} berhasil disetujui."
                : "Tahap {$stage->stage_name} dikembalikan untuk revisi.";

            $this->respondSuccess($request, $message, $stage, (int) $stage->order_id);
        } catch (Exception $e) {
            $this->respondError($request, $e->getMessage(), $orderId, $this->inferErrorStatus($e->getMessage()));
        }
    }

    /**
     * Override status tahap produksi (khusus user dengan izin production.override + alasan wajib).
     */
    public function override(Request $request, int|string $orderStageId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $stageId = (int) $orderStageId;
        $orderId = $this->resolveOrderIdFromStage($stageId);

        $request->validate([
            'target_status'    => 'required|string|in:menunggu,diproses,menunggu_verifikasi,disetujui,revisi,dibatalkan',
            'reason'           => 'required|string|min:3|max:2000',
            'expected_version' => 'nullable|integer|min:1',
        ]);

        $targetStatus = (string) $request->input('target_status');
        $reason = (string) $request->input('reason');
        $expectedVersion = $this->extractExpectedVersion($request);

        try {
            $stage = $this->workflowService->overrideStage($stageId, $actor, $targetStatus, $reason, $expectedVersion);
            $statusLabel = ProductionWorkflowService::statusLabel($targetStatus);
            $message = "Override tahap {$stage->stage_name} ke status {$statusLabel} berhasil dicatat.";

            $this->respondSuccess($request, $message, $stage, (int) $stage->order_id);
        } catch (Exception $e) {
            $this->respondError($request, $e->getMessage(), $orderId, $this->inferErrorStatus($e->getMessage()));
        }
    }

    /**
     * Catat atau perbarui data Pengiriman (Kirim) atau Pickup untuk pesanan.
     */
    public function saveDelivery(Request $request, int|string $orderId): void
    {
        $actor = $this->requireAuthenticatedUser($request);
        $oid = (int) $orderId;

        $request->validate([
            'fulfillment_type'    => 'required|string|in:kirim,pickup',
            'recipient_name'      => 'nullable|string|max:255',
            'recipient_phone'     => 'nullable|string|max:64',
            'shipping_address'    => 'nullable|string|max:2000',
            'courier_name'        => 'nullable|string|max:120',
            'shipped_at'          => 'nullable|string|max:64',
            'tracking_number'     => 'nullable|string|max:120',
            'delivery_status'     => 'nullable|string|in:diproses,dikirim,diterima,diambil',
            'pickup_person_name'  => 'nullable|string|max:255',
            'picked_up_at'        => 'nullable|string|max:64',
            'notes'               => 'nullable|string|max:2000',
            'handover_proof_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $storedPath = null;
        try {
            $file = $request->file('handover_proof_file');
            if ($file instanceof UploadedFile && $file->isValid()) {
                $storedPath = $file->store('delivery-proofs');
            }

            $payload = $request->only([
                'fulfillment_type',
                'recipient_name',
                'recipient_phone',
                'shipping_address',
                'courier_name',
                'shipped_at',
                'tracking_number',
                'delivery_status',
                'pickup_person_name',
                'picked_up_at',
                'notes',
            ]);

            $delivery = $this->workflowService->recordDelivery($oid, $actor, $payload, $storedPath);

            $isCompleted = $delivery->fulfillment_type === 'pickup'
                || $delivery->delivery_status === 'diterima';

            $message = $isCompleted
                ? 'Serah terima berhasil dicatat. Status pesanan kini SELESAI.'
                : 'Data pengiriman berhasil disimpan (status: ' . ProductionWorkflowService::deliveryStatusLabel((string) $delivery->delivery_status) . ').';

            $this->respondSuccess($request, $message, $delivery, $oid);
        } catch (Exception $e) {
            $this->cleanupUploadedFile($storedPath);
            $this->respondError($request, $e->getMessage(), $oid, $this->inferErrorStatus($e->getMessage()));
        }
    }

    // -------------------------------------------------------------------------
    // Internal Helpers
    // -------------------------------------------------------------------------

    private function requireAuthenticatedUser(Request $request): User
    {
        $user = auth_user();
        if (!$user || !$user->is_active) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            redirect_route('login');
        }
        return $user;
    }

    private function extractExpectedVersion(Request $request): ?int
    {
        $raw = $request->input('expected_version');
        if ($raw === null || $raw === '') {
            return null;
        }
        $val = filter_var($raw, FILTER_VALIDATE_INT);
        return $val !== false && $val > 0 ? (int) $val : null;
    }

    private function resolveOrderIdFromStage(int $orderStageId): ?int
    {
        $stage = OrderProductionStage::find($orderStageId);
        return $stage ? (int) $stage->order_id : null;
    }

    private function inferErrorStatus(string $message): int
    {
        if (str_contains($message, 'telah diubah oleh pengguna lain')) {
            return 409;
        }
        if (
            str_contains($message, 'tidak memiliki izin')
            || str_contains($message, 'tidak dapat memverifikasi pekerjaan Anda sendiri')
        ) {
            return 403;
        }
        if (str_contains($message, 'tidak ditemukan')) {
            return 404;
        }
        return 422;
    }

    private function cleanupUploadedFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $fullPath = BASE_PATH . '/storage/app/public/' . ltrim($relativePath, '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function respondSuccess(Request $request, string $message, mixed $data, ?int $orderId): never
    {
        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => $message,
                'data'    => $data,
            ]);
        }

        if ($orderId) {
            Response::redirect(route('orders.show', $orderId) . '#production', ['success' => $message]);
        }
        Response::back(['success' => $message]);
    }

    private function respondError(Request $request, string $message, ?int $orderId, int $status = 422): never
    {
        if ($request->expectsJson()) {
            Response::json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        if ($orderId) {
            Response::redirect(route('orders.show', $orderId) . '#production', ['error' => $message]);
        }
        Response::back(['error' => $message], true);
    }
}
