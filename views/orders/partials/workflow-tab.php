<?php
use App\Services\ProductionWorkflowService;

/** @var \App\Models\Order $order */
$wfService = new ProductionWorkflowService();
$workflowStages = $wfService->ensureStagesInitialized((int) $order->id, auth_id());
$workflowHistories = $wfService->getOrderHistories((int) $order->id);
$deliveryRecord = $wfService->getDeliveryRecord((int) $order->id);
$masterStages = $wfService->getActiveMasterStages();
$currentUser = auth_user();
$capabilities = $currentUser
    ? $wfService->getUserStageCapabilities($currentUser)
    : [
        'is_coordinator'     => false,
        'submit_stages'      => [],
        'verify_stages'      => [],
        'relevant_stages'    => [],
        'submit_stage_names' => [],
        'verify_stage_names' => [],
        'role_label'         => 'Pegawai',
    ];
$isCoordinator = (bool) ($capabilities['is_coordinator'] ?? false);
$isSpecialist = !$isCoordinator && !empty($capabilities['relevant_stages']);
$defaultStageScope = $isSpecialist ? 'my_role' : 'all';

$roleMetaByCode = [];
foreach ($masterStages as $ms) {
    $roleMetaByCode[(string) $ms['code']] = (string) ($ms['default_role_name'] ?? '');
}

// Bulk load all referenced user names in a single query
$referencedUserIds = [];
$approvedCount = 0;
$stage8Approved = false;
foreach ($workflowStages as $st) {
    if ($st->assigned_to) $referencedUserIds[] = (int) $st->assigned_to;
    if ($st->executed_by) $referencedUserIds[] = (int) $st->executed_by;
    if ($st->verified_by) $referencedUserIds[] = (int) $st->verified_by;
    if ($st->status === 'disetujui') $approvedCount++;
    if ($st->stage_code === 'finishing_qc' && $st->status === 'disetujui') {
        $stage8Approved = true;
    }
}
if ($deliveryRecord && $deliveryRecord->handed_over_by) {
    $referencedUserIds[] = (int) $deliveryRecord->handed_over_by;
}
$usersMap = $wfService->getUsersMap($referencedUserIds);

$totalStagesCount = max(1, count($workflowStages));
$progressPercent = (int) round(($approvedCount / $totalStagesCount) * 100);
$currentUserId = (int) (auth_id() ?? 0);
$canSelfApprove = can('production.self_approve');
$canAssignAny = can('production.assign');
$canOverrideAny = can('production.override');
$canRecordDelivery = can('delivery.submit') || can('delivery.verify');
$canDeliveryViewOrAct = $isCoordinator || $canRecordDelivery || can('delivery.view');
$assignableUsersByStage = $wfService->getAssignableUsersByStage();

$wfRoute = static function (string $name, mixed $params, string $fallbackPath): string {
    try {
        return route($name, $params);
    } catch (\Throwable) {
        return url($fallbackPath);
    }
};

// Prefill delivery defaults from existing delivery_record or customer profile/snapshot
$custSnap = null;
$rawSnap = $order->getRawAttribute('customer_snapshot');
if (is_string($rawSnap) && $rawSnap !== '') {
    $dec = json_decode($rawSnap, true);
    if (is_array($dec)) $custSnap = $dec;
} elseif (is_array($rawSnap)) {
    $custSnap = $rawSnap;
}
$defaultRecipient = $deliveryRecord?->recipient_name
    ?? ($order->customer?->contact_person ?: $order->customer?->company_name)
    ?? ($custSnap['contact_person'] ?? $custSnap['company_name'] ?? '');
$defaultPhone = $deliveryRecord?->recipient_phone
    ?? $order->customer?->phone
    ?? ($custSnap['phone'] ?? '');
$defaultAddress = $deliveryRecord?->shipping_address
    ?? trim(($order->customer?->address ?? ($custSnap['address'] ?? '')) . (($order->customer?->city ?? ($custSnap['city'] ?? '')) ? ', ' . ($order->customer?->city ?? $custSnap['city']) : ''), ', ');
$defaultFulfillment = $deliveryRecord?->fulfillment_type ?: 'kirim';
$defaultDeliveryStatus = ($deliveryRecord && $deliveryRecord->fulfillment_type === 'kirim')
    ? (string) $deliveryRecord->delivery_status
    : 'diproses';
$defaultShippedAt = $deliveryRecord?->shipped_at ? $deliveryRecord->shipped_at->format('Y-m-d\TH:i') : '';
$defaultPickedUpAt = $deliveryRecord?->picked_up_at ? $deliveryRecord->picked_up_at->format('Y-m-d\TH:i') : date('Y-m-d\TH:i');
$isHandoverDone = $wfService->hasRecordedHandover((int) $order->id);
?>

<div class="space-y-6" x-data="{ stageScope: '<?= e($defaultStageScope) ?>' }">
    <!-- Top Header & 9-Stage Summary Card -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-base font-bold text-[#111827]">Workflow Produksi 9 Tahap &amp; Verifikasi Berjenjang</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= e($order->status_produksi === 'Selesai' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-[#005BB5] border-blue-200') ?>">
                        <?= e($order->status_produksi ?: 'Input Pesanan') ?>
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-[#4B5563] mt-1">
                    Tahap berikutnya otomatis terkunci sampai tahap sebelumnya berstatus <strong>Disetujui</strong> oleh verifier berwenang.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="text-right">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563] block">Progres Tahap</span>
                    <span class="text-sm font-extrabold text-[#111827] font-mono tabular-nums"><?= e($approvedCount) ?> / <?= e($totalStagesCount) ?> Disetujui (<?= e($progressPercent) ?>%)</span>
                </div>
                <?php if (can('production.view')): ?>
                    <a href="<?= e($wfRoute('production.monitoring', [], '/production/monitoring')) ?>"
                       class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg hover:bg-[#FAFAFA] transition-colors">
                        <i class="fa-solid fa-table-columns mr-2 text-[#005BB5]" aria-hidden="true"></i>
                        Monitoring Produksi
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Overall Progress Bar -->
        <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-[#005BB5] rounded-full transition-all duration-300" style="width: <?= e($progressPercent) ?>%"></div>
        </div>

        <!-- 9-Stage Quick Overview Strip -->
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2">
            <?php foreach ($workflowStages as $st): ?>
                <?php
                    $pillBorder = match ($st->status) {
                        'disetujui'           => 'border-emerald-200 bg-emerald-50/60',
                        'diproses'            => 'border-blue-300 bg-blue-50/70',
                        'menunggu_verifikasi' => 'border-amber-300 bg-amber-50/70',
                        'revisi'              => 'border-red-300 bg-red-50/70',
                        'dibatalkan'          => 'border-slate-300 bg-slate-100',
                        default               => 'border-gray-200 bg-[#FAFAFA]',
                    };
                    $circleBg = match ($st->status) {
                        'disetujui'           => 'bg-emerald-600 text-white',
                        'diproses'            => 'bg-[#005BB5] text-white',
                        'menunggu_verifikasi' => 'bg-amber-500 text-white',
                        'revisi'              => 'bg-red-600 text-white',
                        'dibatalkan'          => 'bg-slate-500 text-white',
                        default               => 'bg-gray-200 text-[#4B5563]',
                    };
                    $stIsMyRole = in_array((string) $st->stage_code, $capabilities['relevant_stages'], true);
                    $pillMyRoleRing = ($isSpecialist && $stIsMyRole) ? 'ring-1 ring-[#005BB5]/40' : '';
                ?>
                <a href="#stage-card-<?= e($st->sequence) ?>"
                   <?php if ($isSpecialist && !$stIsMyRole): ?>@click="stageScope = 'all'"<?php endif; ?>
                   class="group flex flex-col items-center text-center p-2 rounded-lg border transition-colors hover:border-[#005BB5] <?= e($pillBorder) ?> <?= e($pillMyRoleRing) ?>">
                    <span class="h-6 w-6 rounded-full flex items-center justify-center text-[11px] font-bold font-mono tabular-nums <?= e($circleBg) ?>">
                        <?php if ($st->status === 'disetujui'): ?>
                            <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                        <?php elseif ($st->status === 'revisi'): ?>
                            <i class="fa-solid fa-rotate-left text-[10px]" aria-hidden="true"></i>
                        <?php else: ?>
                            <?= e($st->sequence) ?>
                        <?php endif; ?>
                    </span>
                    <span class="text-[11px] font-semibold text-[#111827] mt-1.5 leading-tight line-clamp-2"><?= e($st->stage_name) ?></span>
                    <span class="text-[10px] text-[#4B5563] mt-0.5"><?= e(ProductionWorkflowService::statusLabel($st->status)) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($isSpecialist): ?>
        <?php
            $submitNamesList = array_values($capabilities['submit_stage_names'] ?? []);
            $verifyNamesList = array_values($capabilities['verify_stage_names'] ?? []);
        ?>
        <!-- Specialist Role Scope Banner & Filter Toggle -->
        <div class="bg-white border border-blue-200 rounded-xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <div class="h-9 w-9 rounded-lg bg-blue-50 text-[#005BB5] border border-blue-100 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-user-shield text-sm" aria-hidden="true"></i>
                </div>
                <div class="text-xs sm:text-sm min-w-0">
                    <p class="font-bold text-[#111827]">
                        Mode Peran: <span class="text-[#005BB5]"><?= e($capabilities['role_label']) ?></span>
                    </p>
                    <p class="text-[#4B5563] mt-0.5 leading-relaxed">
                        <?php if (!empty($submitNamesList)): ?>
                            Anda hanya berwenang mengerjakan tahap <strong class="text-[#111827]"><?= e(implode(', ', $submitNamesList)) ?></strong><?php if (!empty($verifyNamesList)): ?> serta memverifikasi tahap <strong class="text-[#111827]"><?= e(implode(', ', $verifyNamesList)) ?></strong><?php endif; ?>.
                        <?php elseif (!empty($verifyNamesList)): ?>
                            Anda berwenang memverifikasi tahap <strong class="text-[#111827]"><?= e(implode(', ', $verifyNamesList)) ?></strong>.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="inline-flex items-center p-1 rounded-lg bg-[#FAFAFA] border border-gray-200 shrink-0 self-start lg:self-center" role="group" aria-label="Filter tampilan tahap sesuai peran">
                <button type="button"
                        @click="stageScope = 'my_role'"
                        :class="stageScope === 'my_role' ? 'bg-[#005BB5] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#111827]'"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors cursor-pointer">
                    <i class="fa-solid fa-crosshairs mr-1.5 text-[10px]" aria-hidden="true"></i>
                    Fokus Tahap Saya
                </button>
                <button type="button"
                        @click="stageScope = 'all'"
                        :class="stageScope === 'all' ? 'bg-[#111827] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#111827]'"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors cursor-pointer">
                    <i class="fa-solid fa-list-check mr-1.5 text-[10px]" aria-hidden="true"></i>
                    Semua 9 Tahap (Pantau)
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Vertical 9-Stage Stepper / Timeline -->
    <div class="space-y-4">
        <?php $prevStage = null; ?>
        <?php foreach ($workflowStages as $idx => $stage): ?>
            <?php
                $stageCodeStr = (string) $stage->stage_code;
                $prevApproved = ($stage->sequence <= 1) || ($prevStage !== null && $prevStage->status === 'disetujui');
                $isLocked = !$prevApproved && $stage->status === 'menunggu';
                $isMyRoleStage = in_array($stageCodeStr, $capabilities['relevant_stages'], true);

                $hasSubmitPerm = $currentUser ? $wfService->canUserSubmitStage($currentUser, $stageCodeStr, false) : false;
                $hasVerifyPerm = $currentUser ? $wfService->canUserVerifyStage($currentUser, $stageCodeStr) : false;

                $isStageOwner = ($stage->assigned_to !== null && (int) $stage->assigned_to === $currentUserId);
                $assignedToOther = ($stage->assigned_to !== null && (int) $stage->assigned_to !== $currentUserId);

                $canStart = ($hasSubmitPerm || $canOverrideAny)
                    && $prevApproved
                    && !$assignedToOther
                    && in_array($stage->status, ['menunggu', 'revisi'], true);

                $canSubmitAction = $hasSubmitPerm
                    && $prevApproved
                    && !$assignedToOther
                    && in_array($stage->status, ['diproses', 'menunggu', 'revisi'], true);

                $handoverTargets = array_values(array_filter(
                    $assignableUsersByStage[$stageCodeStr] ?? [],
                    static fn(array $u): bool => (int) $u['id'] !== $currentUserId
                ));
                $canHandover = $isStageOwner
                    && $hasSubmitPerm
                    && in_array($stage->status, ['menunggu', 'diproses', 'revisi'], true);

                $isSelfExecutor = $stage->executed_by !== null && (int) $stage->executed_by === $currentUserId;
                $canVerify = $hasVerifyPerm
                    && $stage->status === 'menunggu_verifikasi'
                    && (!$isSelfExecutor || $canSelfApprove);
                $blockedBySelfApproval = $hasVerifyPerm
                    && $stage->status === 'menunggu_verifikasi'
                    && $isSelfExecutor
                    && !$canSelfApprove;

                $canAssign = $canAssignAny
                    && !in_array($stage->status, ['disetujui', 'dibatalkan'], true)
                    && !($stage->status === 'diproses' && $stage->assigned_to !== null);
                $showDeliveryAnchor = ($stageCodeStr === 'pengiriman_pickup' && $stage8Approved && $canRecordDelivery);
                $stageAssignableUsers = $canAssign ? ($assignableUsersByStage[$stageCodeStr] ?? []) : [];

                $assignedName = $stage->assigned_to && isset($usersMap[(int) $stage->assigned_to])
                    ? $usersMap[(int) $stage->assigned_to]['name'] : null;
                $executorName = $stage->executed_by && isset($usersMap[(int) $stage->executed_by])
                    ? $usersMap[(int) $stage->executed_by]['name'] : null;
                $verifierName = $stage->verified_by && isset($usersMap[(int) $stage->verified_by])
                    ? $usersMap[(int) $stage->verified_by]['name'] : null;

                $roleLabel = $roleMetaByCode[$stageCodeStr] ?? '';

                $cardAccent = match ($stage->status) {
                    'disetujui'           => 'border-l-4 border-l-emerald-500 border-gray-200',
                    'diproses'            => 'border-l-4 border-l-[#005BB5] border-blue-200',
                    'menunggu_verifikasi' => 'border-l-4 border-l-amber-500 border-amber-200',
                    'revisi'              => 'border-l-4 border-l-red-500 border-red-200',
                    'dibatalkan'          => 'border-l-4 border-l-slate-400 border-slate-200 opacity-80',
                    default               => 'border-l-4 border-l-gray-300 border-gray-200',
                };
                if ($isMyRoleStage && !$isCoordinator) {
                    $cardAccent .= ' ring-1 ring-[#005BB5]/30';
                }

                $stepDotClass = match ($stage->status) {
                    'disetujui'           => 'bg-emerald-600 text-white',
                    'diproses'            => 'bg-[#005BB5] text-white',
                    'menunggu_verifikasi' => 'bg-amber-500 text-white',
                    'revisi'              => 'bg-red-600 text-white',
                    'dibatalkan'          => 'bg-slate-400 text-white',
                    default               => $isLocked ? 'bg-gray-100 text-gray-400 border border-gray-300' : 'bg-white text-[#111827] border-2 border-[#005BB5]',
                };

                $evidenceExt = $stage->evidence_file ? strtolower(pathinfo((string) $stage->evidence_file, PATHINFO_EXTENSION)) : '';
                $evidenceIsImg = in_array($evidenceExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
            ?>

            <div id="stage-card-<?= e($stage->sequence) ?>"
                 x-data="{ panel: '' }"
                 x-show="stageScope === 'all' || <?= $isMyRoleStage ? 'true' : 'false' ?>"
                 class="bg-white border rounded-xl shadow-sm p-4 sm:p-5 transition-colors <?= e($cardAccent) ?>">
                <div class="flex flex-col gap-4">
                    <!-- Stage Header Row -->
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="h-8 w-8 rounded-full flex items-center justify-center text-xs font-bold font-mono tabular-nums shrink-0 mt-0.5 <?= e($stepDotClass) ?>">
                                <?php if ($stage->status === 'disetujui'): ?>
                                    <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                                <?php elseif ($isLocked): ?>
                                    <i class="fa-solid fa-lock text-[11px]" aria-hidden="true"></i>
                                <?php else: ?>
                                    <?= e($stage->sequence) ?>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm sm:text-base font-bold text-[#111827]">
                                        <?= e($stage->sequence) ?>. <?= e($stage->stage_name) ?>
                                    </h3>
                                    <?php if ($roleLabel !== ''): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-[#FAFAFA] text-[#4B5563] border border-gray-200">
                                            <?= e($roleLabel) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($isMyRoleStage && !$isCoordinator): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#005BB5] border border-blue-200">
                                            Tahap Anda
                                        </span>
                                    <?php elseif (!$isMyRoleStage && !$isCoordinator): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-[#4B5563] border border-gray-200">
                                            <i class="fa-regular fa-eye mr-1 text-[10px]" aria-hidden="true"></i>
                                            Khusus <?= e($roleLabel !== '' ? $roleLabel : 'Role Lain') ?> (Hanya Lihat)
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($stageCodeStr === 'pola' && !empty($stage->pattern_process)): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <i class="fa-solid fa-scissors mr-1 text-[10px]" aria-hidden="true"></i>
                                            Proses Pola: <?= e(ucfirst((string) $stage->pattern_process)) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($isLocked): ?>
                                    <p class="text-xs text-[#4B5563] mt-1">
                                        <i class="fa-solid fa-lock mr-1 text-gray-400" aria-hidden="true"></i>
                                        Terkunci — menunggu tahap <strong><?= e($prevStage->stage_name ?? 'sebelumnya') ?></strong> disetujui.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-start">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border <?= e(ProductionWorkflowService::statusBadgeClass($stage->status)) ?>">
                                <?= e(ProductionWorkflowService::statusLabel($stage->status)) ?>
                            </span>
                            <span class="text-[11px] font-mono tabular-nums text-gray-400" title="Versi kontrol concurrency">
                                v<?= e((int) $stage->version) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Stage Metadata Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-[#FAFAFA] border border-gray-200/80 rounded-lg p-3 text-xs">
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563] block">Penanggung Jawab</span>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                <span class="font-semibold text-[#111827]">
                                    <?= e($assignedName ?? 'Belum ditugaskan') ?>
                                </span>
                                <?php if ($isStageOwner && !in_array($stage->status, ['disetujui', 'dibatalkan'], true)): ?>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-[#005BB5] border border-blue-200">
                                        Tugas Anda
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563] block">Pelaksana</span>
                            <span class="font-semibold text-[#111827] mt-0.5 block"><?= e($executorName ?? '-') ?></span>
                            <?php if ($stage->started_at || $stage->submitted_at): ?>
                                <span class="text-[11px] text-[#4B5563] font-mono tabular-nums block mt-0.5">
                                    <?php if ($stage->started_at): ?>Mulai: <?= e($stage->started_at->format('d/m H:i')) ?><?php endif; ?>
                                    <?php if ($stage->submitted_at): ?> · Submit: <?= e($stage->submitted_at->format('d/m H:i')) ?><?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563] block">Verifier</span>
                            <span class="font-semibold text-[#111827] mt-0.5 block"><?= e($verifierName ?? '-') ?></span>
                            <?php if ($stage->verified_at): ?>
                                <span class="text-[11px] text-[#4B5563] font-mono tabular-nums block mt-0.5">
                                    Verifikasi: <?= e($stage->verified_at->format('d/m/Y H:i')) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563] block">Bukti / Lampiran</span>
                            <?php if (!empty($stage->evidence_file)): ?>
                                <?php $evUrl = storage_url($stage->evidence_file); $evIsPdf = ($evidenceExt === 'pdf'); ?>
                                <div class="flex items-center gap-2 mt-1">
                                    <button type="button"
                                            @click="$dispatch('app:preview-file', { url: '<?= e($evUrl) ?>', name: <?= e(json_encode(basename((string) $stage->evidence_file), JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($evidenceExt ?: 'FILE')) ?>', isImage: <?= $evidenceIsImg ? 'true' : 'false' ?>, isPdf: <?= $evIsPdf ? 'true' : 'false' ?> })"
                                            class="inline-flex items-center px-2 py-0.5 rounded bg-blue-50 text-[#005BB5] font-semibold hover:bg-blue-100 transition-colors cursor-pointer">
                                        <i class="fa-solid <?= $evIsPdf ? 'fa-file-pdf text-red-600' : 'fa-image' ?> mr-1 text-[10px]" aria-hidden="true"></i> Pratinjau
                                    </button>
                                    <a href="<?= e($evUrl) ?>" download
                                       class="text-[#4B5563] hover:text-[#111827] underline font-medium">Unduh</a>
                                </div>
                            <?php else: ?>
                                <span class="text-[#4B5563] mt-0.5 block">-</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Revision / Work / Override Notes -->
                    <?php if (!empty($stage->revision_notes)): ?>
                        <div class="rounded-lg border border-red-200 bg-red-50/80 px-4 py-3 text-xs">
                            <div class="flex items-center gap-1.5 font-bold text-red-800">
                                <i class="fa-solid fa-triangle-exclamation text-xs" aria-hidden="true"></i>
                                Catatan Revisi dari Verifier
                            </div>
                            <p class="text-red-900 mt-1 whitespace-pre-line leading-relaxed"><?= e($stage->revision_notes) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($stage->work_notes)): ?>
                        <div class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-xs">
                            <span class="font-semibold text-[#4B5563]">Catatan Pengerjaan:</span>
                            <p class="text-[#111827] mt-0.5 whitespace-pre-line leading-relaxed"><?= e($stage->work_notes) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($stage->override_reason)): ?>
                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs">
                            <span class="font-bold text-amber-900"><i class="fa-solid fa-shield-halved mr-1" aria-hidden="true"></i>Alasan Override:</span>
                            <span class="text-amber-950 ml-1"><?= e($stage->override_reason) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($blockedBySelfApproval): ?>
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 flex items-center gap-2">
                            <i class="fa-solid fa-user-lock text-amber-700 shrink-0" aria-hidden="true"></i>
                            <span>Anda tercatat sebagai pelaksana tahap ini. Sesuai aturan verifikasi berjenjang, persetujuan harus dilakukan oleh verifier lain.</span>
                        </div>
                    <?php elseif ($canVerify && $isSelfExecutor): ?>
                        <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs text-indigo-900 flex items-center gap-2">
                            <i class="fa-solid fa-key text-indigo-600 shrink-0" aria-hidden="true"></i>
                            <span>Anda memiliki izin khusus <strong>self-approval</strong>. Verifikasi pekerjaan sendiri akan dicatat secara eksplisit di Audit Log.</span>
                        </div>
                    <?php endif; ?>

                    <?php if ($assignedToOther && !in_array($stage->status, ['disetujui', 'dibatalkan'], true) && ($hasSubmitPerm || $canAssignAny)): ?>
                        <?php $ownerDisplayName = $assignedName ?: 'pegawai lain'; ?>
                        <div class="rounded-lg border border-amber-200 bg-amber-50/80 px-3.5 py-2.5 text-xs text-amber-950 flex items-start sm:items-center gap-2.5">
                            <i class="fa-solid fa-user-lock text-amber-700 shrink-0 mt-0.5 sm:mt-0" aria-hidden="true"></i>
                            <span class="leading-relaxed">
                                Terkunci — tahap ini sedang dikerjakan/ditugaskan kepada <strong><?= e($ownerDisplayName) ?></strong>. Karyawan lain tidak dapat mengambil tahap ini kecuali <?= e($ownerDisplayName) ?> mengoper tugas kepada pegawai lain.
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Action Buttons Row -->
                    <?php if ($canStart || $canSubmitAction || $canHandover || $canVerify || $canAssign || $canOverrideAny || $showDeliveryAnchor): ?>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <?php if ($canStart): ?>
                                <?php
                                    if ($stage->status === 'revisi') {
                                        $startBtnIcon = 'fa-rotate-left';
                                        $startBtnLabel = 'Kerjakan Ulang (Revisi)';
                                    } elseif ($stage->assigned_to === null) {
                                        $startBtnIcon = 'fa-hand-pointer';
                                        $startBtnLabel = 'Ambil & Kerjakan';
                                    } else {
                                        $startBtnIcon = 'fa-play';
                                        $startBtnLabel = 'Mulai Kerjakan';
                                    }
                                ?>
                                <form action="<?= e($wfRoute('production.stages.start', $stage->id, "/production/stages/{$stage->id}/start")) ?>" method="POST" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                    <button type="submit"
                                            class="inline-flex items-center px-3.5 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                                        <i class="fa-solid <?= e($startBtnIcon) ?> mr-1.5 text-[10px]" aria-hidden="true"></i>
                                        <?= e($startBtnLabel) ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($canSubmitAction): ?>
                                <button type="button" @click="panel = (panel === 'submit' ? '' : 'submit')"
                                        :class="panel === 'submit' ? 'bg-[#111827] text-white border-[#111827]' : 'bg-blue-50 text-[#005BB5] border-blue-200 hover:bg-blue-100'"
                                        class="inline-flex items-center px-3.5 py-2 text-xs font-bold border rounded-lg transition-colors cursor-pointer">
                                    <i class="fa-solid fa-paper-plane mr-1.5 text-[10px]" aria-hidden="true"></i>
                                    Submit Hasil
                                </button>
                            <?php endif; ?>

                            <?php if ($canHandover): ?>
                                <button type="button" @click="panel = (panel === 'handover' ? '' : 'handover')"
                                        :class="panel === 'handover' ? 'bg-indigo-700 text-white border-indigo-700' : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-100'"
                                        class="inline-flex items-center px-3.5 py-2 text-xs font-bold border rounded-lg transition-colors cursor-pointer">
                                    <i class="fa-solid fa-right-left mr-1.5 text-[10px]" aria-hidden="true"></i>
                                    Oper Tugas
                                </button>
                            <?php endif; ?>

                            <?php if ($canVerify): ?>
                                <button type="button" @click="panel = (panel === 'approve' ? '' : 'approve')"
                                        :class="panel === 'approve' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700'"
                                        class="inline-flex items-center px-3.5 py-2 text-xs font-bold border rounded-lg shadow-sm transition-colors cursor-pointer">
                                    <i class="fa-solid fa-circle-check mr-1.5 text-[11px]" aria-hidden="true"></i>
                                    Setujui
                                </button>
                                <button type="button" @click="panel = (panel === 'revise' ? '' : 'revise')"
                                        :class="panel === 'revise' ? 'bg-red-700 text-white border-red-700' : 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100'"
                                        class="inline-flex items-center px-3.5 py-2 text-xs font-bold border rounded-lg transition-colors cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1.5 text-[10px]" aria-hidden="true"></i>
                                    Kembalikan Revisi
                                </button>
                            <?php endif; ?>

                            <?php if ($showDeliveryAnchor): ?>
                                <a href="#delivery-handover-card"
                                   class="inline-flex items-center px-3.5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition-colors">
                                    <i class="fa-solid fa-truck-fast mr-1.5 text-[11px]" aria-hidden="true"></i>
                                    Form Kirim / Pickup
                                </a>
                            <?php endif; ?>

                            <?php if ($canAssign): ?>
                                <button type="button" @click="panel = (panel === 'assign' ? '' : 'assign')"
                                        :class="panel === 'assign' ? 'bg-[#111827] text-white border-[#111827]' : 'bg-white text-[#111827] border-gray-300 hover:bg-[#FAFAFA]'"
                                        class="inline-flex items-center px-3 py-2 text-xs font-semibold border rounded-lg transition-colors cursor-pointer">
                                    <i class="fa-solid fa-user-tag mr-1.5 text-[10px]" aria-hidden="true"></i>
                                    Tugaskan Pegawai
                                </button>
                            <?php endif; ?>

                            <?php if ($canOverrideAny): ?>
                                <button type="button" @click="panel = (panel === 'override' ? '' : 'override')"
                                        :class="panel === 'override' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-amber-800 border-amber-300 hover:bg-amber-50'"
                                        class="inline-flex items-center px-3 py-2 text-xs font-semibold border rounded-lg transition-colors cursor-pointer ml-auto">
                                    <i class="fa-solid fa-shield-halved mr-1.5 text-[10px]" aria-hidden="true"></i>
                                    Override
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Inline Collapsible Form: SUBMIT HASIL -->
                    <?php if ($canSubmitAction): ?>
                        <div x-show="panel === 'submit'" x-cloak class="mt-1 p-4 rounded-xl bg-[#FAFAFA] border border-blue-200 space-y-4">
                            <h4 class="text-xs font-bold text-[#111827] uppercase tracking-wider">Kirim Hasil Tahap <?= e($stage->stage_name) ?></h4>
                            <form action="<?= e($wfRoute('production.stages.submit', $stage->id, "/production/stages/{$stage->id}/submit")) ?>"
                                  method="POST" enctype="multipart/form-data" class="space-y-4">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">

                                <?php if ($stage->stage_code === 'pola'): ?>
                                    <div class="space-y-2">
                                        <label class="block text-sm font-semibold text-[#111827]">
                                            Pilihan Proses Tahap Pola <span class="text-red-600">*</span>
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <label class="flex items-center gap-3 p-3 rounded-lg bg-white border border-gray-500 cursor-pointer hover:border-[#005BB5] transition-colors">
                                                <input type="radio" name="pattern_process" value="bordir" required
                                                       <?= ($stage->pattern_process === 'bordir') ? 'checked' : '' ?>
                                                       class="h-4 w-4 text-[#005BB5] focus:ring-[#005BB5]">
                                                <div>
                                                    <span class="block text-sm font-bold text-[#111827]">Bordir</span>
                                                    <span class="block text-xs text-[#4B5563]">Pola diproses melalui jalur bordir</span>
                                                </div>
                                            </label>
                                            <label class="flex items-center gap-3 p-3 rounded-lg bg-white border border-gray-500 cursor-pointer hover:border-[#005BB5] transition-colors">
                                                <input type="radio" name="pattern_process" value="sablon" required
                                                       <?= ($stage->pattern_process === 'sablon') ? 'checked' : '' ?>
                                                       class="h-4 w-4 text-[#005BB5] focus:ring-[#005BB5]">
                                                <div>
                                                    <span class="block text-sm font-bold text-[#111827]">Sablon</span>
                                                    <span class="block text-xs text-[#4B5563]">Pola diproses melalui jalur sablon</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="space-y-1.5">
                                    <label for="work_notes_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827]">Catatan Hasil Pengerjaan</label>
                                    <textarea name="work_notes" id="work_notes_<?= e($stage->id) ?>" rows="2"
                                              placeholder="Tuliskan ringkasan hasil pengerjaan, jumlah potongan/hasil cetak, atau catatan penting untuk verifier..."
                                              class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]"><?= e($stage->work_notes ?? '') ?></textarea>
                                </div>

                                <?php \Core\View::includePartial('partials.premium-upload', [
                                    'id'       => 'evidence_file_' . $stage->id,
                                    'name'     => 'evidence_file',
                                    'label'    => 'Bukti Hasil Pengerjaan (Opsional)',
                                    'hint'     => 'Format JPG, PNG, WEBP, PDF · Maksimal 10 MB',
                                    'accept'   => '.jpg,.jpeg,.png,.webp,.pdf',
                                    'required' => false,
                                    'maxMb'    => 10,
                                    'compact'  => true,
                                ]); ?>

                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="panel = ''"
                                            class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm cursor-pointer">
                                        Kirim untuk Verifikasi
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Inline Collapsible Form: OPER TUGAS (HANDOVER) -->
                    <?php if ($canHandover): ?>
                        <div x-show="panel === 'handover'" x-cloak class="mt-1 p-4 rounded-xl bg-indigo-50/50 border border-indigo-200 space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-indigo-950 uppercase tracking-wider">Oper Tugas Tahap <?= e($stage->stage_name) ?> ke Rekan Kerja</h4>
                                <p class="text-xs text-indigo-900 mt-0.5 leading-relaxed">
                                    Setelah tugas dioper, kendali tahap ini berpindah penuh ke pegawai tujuan dan Anda tidak lagi dapat mengubahnya.
                                </p>
                            </div>
                            <?php if (!empty($handoverTargets)): ?>
                                <form action="<?= e($wfRoute('production.stages.handover', $stage->id, "/production/stages/{$stage->id}/handover")) ?>"
                                      method="POST" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="handover_target_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">
                                                Pegawai Tujuan <span class="text-red-600">*</span>
                                            </label>
                                            <select name="target_user_id" id="handover_target_<?= e($stage->id) ?>" required
                                                    class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-indigo-600">
                                                <option value="">— Pilih Rekan Kerja —</option>
                                                <?php foreach ($handoverTargets as $u): ?>
                                                    <option value="<?= e($u['id']) ?>">
                                                        <?= e($u['name']) ?><?= !empty($u['role_name']) ? ' (' . e($u['role_name']) . ')' : '' ?><?= !empty($u['is_primary_role']) ? ' [Role Utama]' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="handover_reason_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">
                                                Alasan Oper Tugas (Opsional)
                                            </label>
                                            <input type="text" name="reason" id="handover_reason_<?= e($stage->id) ?>"
                                                   placeholder="Contoh: Pergantian shift / sedang fokus ke pesanan prioritas lain..."
                                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-indigo-600">
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="panel = ''"
                                                class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition-colors cursor-pointer">
                                            <i class="fa-solid fa-right-left mr-1.5 text-[10px]" aria-hidden="true"></i>
                                            Konfirmasi Oper Tugas
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="rounded-lg border border-indigo-200 bg-white px-3.5 py-2.5 text-xs text-[#4B5563] flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-circle-info text-indigo-600 shrink-0" aria-hidden="true"></i>
                                        <span>Belum ada rekan kerja aktif lain dengan peran yang sesuai untuk tahap <strong><?= e($stage->stage_name) ?></strong>.</span>
                                    </div>
                                    <button type="button" @click="panel = ''"
                                            class="px-2.5 py-1 text-xs font-semibold text-[#4B5563] bg-[#FAFAFA] border border-gray-300 rounded-md hover:bg-gray-100 cursor-pointer shrink-0">
                                        Tutup
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Inline Collapsible Form: SETUJUI (APPROVE) -->
                    <?php if ($canVerify): ?>
                        <div x-show="panel === 'approve'" x-cloak class="mt-1 p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-3">
                            <h4 class="text-xs font-bold text-emerald-900 uppercase tracking-wider">Setujui Tahap <?= e($stage->stage_name) ?></h4>
                            <form action="<?= e($wfRoute('production.stages.verify', $stage->id, "/production/stages/{$stage->id}/verify")) ?>"
                                  method="POST" class="space-y-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                <input type="hidden" name="decision" value="approve">
                                <div>
                                    <label for="approve_notes_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">Catatan Verifikasi (Opsional)</label>
                                    <input type="text" name="notes" id="approve_notes_<?= e($stage->id) ?>"
                                           placeholder="Contoh: Kualitas sesuai spesifikasi, lanjut tahap berikutnya."
                                           class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="panel = ''"
                                            class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm cursor-pointer">
                                        Konfirmasi Setujui
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Inline Collapsible Form: KEMBALIKAN REVISI -->
                        <div x-show="panel === 'revise'" x-cloak class="mt-1 p-4 rounded-xl bg-red-50/70 border border-red-200 space-y-3">
                            <h4 class="text-xs font-bold text-red-900 uppercase tracking-wider">Kembalikan Tahap <?= e($stage->stage_name) ?> untuk Revisi</h4>
                            <form action="<?= e($wfRoute('production.stages.verify', $stage->id, "/production/stages/{$stage->id}/verify")) ?>"
                                  method="POST" class="space-y-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                <input type="hidden" name="decision" value="revise">
                                <div>
                                    <label for="revise_notes_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">
                                        Catatan Revisi <span class="text-red-600">*</span>
                                    </label>
                                    <textarea name="notes" id="revise_notes_<?= e($stage->id) ?>" rows="2" required
                                              placeholder="Jelaskan secara spesifik bagian yang harus diperbaiki oleh pelaksana..."
                                              class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-red-600"></textarea>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="panel = ''"
                                            class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 text-xs font-bold text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-sm cursor-pointer">
                                        Kirim Permintaan Revisi
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Inline Collapsible Form: TUGASKAN PEGAWAI -->
                    <?php if ($canAssign): ?>
                        <div x-show="panel === 'assign'" x-cloak class="mt-1 p-4 rounded-xl bg-[#FAFAFA] border border-gray-300 space-y-3">
                            <h4 class="text-xs font-bold text-[#111827] uppercase tracking-wider">Tugaskan Pegawai — <?= e($stage->stage_name) ?></h4>
                            <form action="<?= e($wfRoute('production.stages.assign', $stage->id, "/production/stages/{$stage->id}/assign")) ?>"
                                  method="POST" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                <div class="flex-1">
                                    <label for="assigned_to_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">Pilih Pegawai</label>
                                    <select name="assigned_to" id="assigned_to_<?= e($stage->id) ?>" required <?= empty($stageAssignableUsers) ? 'disabled' : '' ?>
                                            class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] disabled:bg-gray-100 disabled:text-[#4B5563]">
                                        <option value="">— Pilih Pegawai —</option>
                                        <?php foreach ($stageAssignableUsers as $u): ?>
                                            <option value="<?= e($u['id']) ?>" <?= ((int) $stage->assigned_to === (int) $u['id']) ? 'selected' : '' ?>>
                                                <?= e($u['name']) ?><?= !empty($u['role_name']) ? ' (' . e($u['role_name']) . ')' : '' ?><?= !empty($u['is_primary_role']) ? ' — Role Utama' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (!empty($stageAssignableUsers)): ?>
                                        <p class="text-[11px] text-[#4B5563] mt-1">
                                            Menampilkan pegawai sesuai role tahap <?= e($stage->stage_name) ?><?= $roleLabel !== '' ? ' (' . e($roleLabel) . ')' : '' ?>.
                                        </p>
                                    <?php else: ?>
                                        <p class="text-[11px] text-amber-700 mt-1">
                                            Belum ada pegawai aktif yang sesuai dengan role tahap <?= e($stage->stage_name) ?>.
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="panel = ''"
                                            class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit" <?= empty($stageAssignableUsers) ? 'disabled' : '' ?>
                                            class="px-4 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                        Simpan Penugasan
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Inline Collapsible Form: OVERRIDE -->
                    <?php if ($canOverrideAny): ?>
                        <div x-show="panel === 'override'" x-cloak class="mt-1 p-4 rounded-xl bg-amber-50/70 border border-amber-300 space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-amber-950 uppercase tracking-wider">Override Status Tahap <?= e($stage->stage_name) ?></h4>
                                <p class="text-xs text-amber-900 mt-0.5">Override akan memaksa status tahap dan tercatat permanen di Riwayat &amp; Audit Log.</p>
                            </div>
                            <form action="<?= e($wfRoute('production.stages.override', $stage->id, "/production/stages/{$stage->id}/override")) ?>"
                                  method="POST" class="space-y-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) $stage->version) ?>">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label for="override_status_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">Status Target <span class="text-red-600">*</span></label>
                                        <select name="target_status" id="override_status_<?= e($stage->id) ?>" required
                                                class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-amber-600">
                                            <?php foreach (ProductionWorkflowService::STATUSES as $stCode): ?>
                                                <option value="<?= e($stCode) ?>" <?= ($stage->status === $stCode) ? 'selected' : '' ?>>
                                                    <?= e(ProductionWorkflowService::statusLabel($stCode)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="override_reason_<?= e($stage->id) ?>" class="block text-sm font-semibold text-[#111827] mb-1">Alasan Override <span class="text-red-600">*</span></label>
                                        <input type="text" name="reason" id="override_reason_<?= e($stage->id) ?>" required minlength="3"
                                               placeholder="Wajib jelaskan alasan operasional override..."
                                               class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-amber-600">
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" @click="panel = ''"
                                            class="px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-lg shadow-sm cursor-pointer">
                                        Terapkan Override
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php $prevStage = $stage; ?>
        <?php endforeach; ?>
    </div>

    <!-- Dedicated Card: Pengiriman (Kirim) / Pickup -->
    <div id="delivery-handover-card"
         x-show="stageScope === 'all' || <?= $canDeliveryViewOrAct ? 'true' : 'false' ?>"
         class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-200 pb-4">
            <div>
                <h3 class="text-base font-bold text-[#111827] flex items-center gap-2">
                    <i class="fa-solid fa-truck-fast text-[#005BB5]" aria-hidden="true"></i>
                    Pengiriman (Kirim) &amp; Pickup Pelanggan
                </h3>
                <p class="text-xs sm:text-sm text-[#4B5563] mt-0.5">
                    Status pesanan baru dinyatakan <strong>Selesai</strong> setelah serah terima (Kirim: <em>Diterima</em> atau Pickup tercatat).
                </p>
            </div>
            <?php if ($isHandoverDone): ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start">
                    <i class="fa-solid fa-circle-check mr-1.5" aria-hidden="true"></i>
                    Serah Terima Tercatat — Selesai
                </span>
            <?php elseif ($deliveryRecord): ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#005BB5] border border-blue-200 self-start">
                    Status: <?= e(ProductionWorkflowService::deliveryStatusLabel((string) $deliveryRecord->delivery_status)) ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!$stage8Approved): ?>
            <div class="rounded-xl border border-gray-200 bg-[#FAFAFA] p-6 text-center space-y-2">
                <div class="h-10 w-10 rounded-full bg-gray-100 text-[#4B5563] flex items-center justify-center mx-auto">
                    <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                </div>
                <p class="text-sm font-bold text-[#111827]">Pengiriman / Pickup Masih Terkunci</p>
                <p class="text-xs text-[#4B5563] max-w-md mx-auto">
                    Tahap 8 (<strong>Finishing dan QC</strong>) harus berstatus <strong>Disetujui</strong> terlebih dahulu sebelum data pengiriman kurir atau pickup dapat dicatat.
                </p>
            </div>
        <?php else: ?>
            <!-- Existing Delivery / Pickup Summary -->
            <?php if ($deliveryRecord): ?>
                <?php
                    $proofExt = $deliveryRecord->handover_proof_file ? strtolower(pathinfo((string) $deliveryRecord->handover_proof_file, PATHINFO_EXTENSION)) : '';
                    $proofIsImg = in_array($proofExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                    $handoverOfficer = $deliveryRecord->handed_over_by && isset($usersMap[(int) $deliveryRecord->handed_over_by])
                        ? $usersMap[(int) $deliveryRecord->handed_over_by]['name']
                        : '-';
                ?>
                <div class="rounded-xl border border-gray-200 bg-[#FAFAFA] p-4 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#111827] uppercase tracking-wider">
                            Ringkasan Tercatat — <?= $deliveryRecord->fulfillment_type === 'pickup' ? 'Pickup di Tempat' : 'Pengiriman (Kirim)' ?>
                        </span>
                        <span class="font-mono tabular-nums text-[#4B5563]">
                            Diperbarui: <?= e($deliveryRecord->updated_at?->format('d M Y H:i') ?? '-') ?>
                        </span>
                    </div>

                    <?php if ($deliveryRecord->fulfillment_type === 'kirim'): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <span class="text-[#4B5563] block">Penerima</span>
                                <span class="font-semibold text-[#111827]"><?= e($deliveryRecord->recipient_name ?? '-') ?></span>
                                <?php if ($deliveryRecord->recipient_phone): ?>
                                    <span class="text-[#4B5563] block font-mono"><?= e($deliveryRecord->recipient_phone) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-[#4B5563] block">Alamat Tujuan</span>
                                <span class="font-semibold text-[#111827]"><?= e($deliveryRecord->shipping_address ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-[#4B5563] block">Kurir &amp; Resi</span>
                                <span class="font-semibold text-[#111827]"><?= e($deliveryRecord->courier_name ?: '-') ?></span>
                                <?php if ($deliveryRecord->tracking_number): ?>
                                    <span class="block font-mono text-[#005BB5] font-semibold"><?= e($deliveryRecord->tracking_number) ?></span>
                                <?php endif; ?>
                                <?php if ($deliveryRecord->shipped_at): ?>
                                    <span class="block text-[#4B5563] font-mono tabular-nums">Kirim: <?= e($deliveryRecord->shipped_at->format('d M Y H:i')) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <span class="text-[#4B5563] block">Nama Pengambil</span>
                                <span class="font-semibold text-[#111827]"><?= e($deliveryRecord->pickup_person_name ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-[#4B5563] block">Waktu Pickup</span>
                                <span class="font-semibold text-[#111827] font-mono tabular-nums"><?= e($deliveryRecord->picked_up_at?->format('d M Y H:i') ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-[#4B5563] block">Petugas Menyerahkan</span>
                                <span class="font-semibold text-[#111827]"><?= e($handoverOfficer) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($deliveryRecord->notes)): ?>
                        <div class="pt-2 border-t border-gray-200 text-[#4B5563]">
                            <strong class="text-[#111827]">Catatan:</strong> <?= e($deliveryRecord->notes) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($deliveryRecord->handover_proof_file)): ?>
                        <?php $proofUrl = storage_url($deliveryRecord->handover_proof_file); $proofIsPdf = ($proofExt === 'pdf'); ?>
                        <div class="pt-2 border-t border-gray-200 flex items-center gap-3">
                            <span class="font-semibold text-[#111827]">Bukti Serah Terima:</span>
                            <button type="button"
                                    @click="$dispatch('app:preview-file', { url: '<?= e($proofUrl) ?>', name: <?= e(json_encode(basename((string) $deliveryRecord->handover_proof_file), JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($proofExt ?: 'FILE')) ?>', isImage: <?= $proofIsImg ? 'true' : 'false' ?>, isPdf: <?= $proofIsPdf ? 'true' : 'false' ?> })"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-blue-50 text-[#005BB5] font-semibold hover:bg-blue-100 cursor-pointer">
                                <i class="fa-solid <?= $proofIsPdf ? 'fa-file-pdf text-red-600' : 'fa-eye' ?> text-[10px]" aria-hidden="true"></i>
                                Pratinjau
                            </button>
                            <a href="<?= e($proofUrl) ?>" download class="underline text-[#4B5563] hover:text-[#111827]">Unduh</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Delivery / Pickup Entry Form -->
            <?php if ($canRecordDelivery): ?>
                <form action="<?= e($wfRoute('production.delivery.save', $order->id, "/orders/{$order->id}/delivery")) ?>"
                      method="POST" enctype="multipart/form-data"
                      x-data="{ fulfillmentType: '<?= e($defaultFulfillment) ?>' }"
                      class="space-y-5">
                    <?= csrf_field() ?>

                    <!-- Fulfillment Type Toggle -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label :class="fulfillmentType === 'kirim' ? 'border-[#005BB5] bg-blue-50/50 ring-1 ring-[#005BB5]' : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'"
                               class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-all">
                            <input type="radio" name="fulfillment_type" value="kirim" x-model="fulfillmentType"
                                   class="h-4 w-4 text-[#005BB5] focus:ring-[#005BB5]">
                            <div>
                                <span class="block text-sm font-bold text-[#111827]">Kirim (Kurir / Ekspedisi)</span>
                                <span class="block text-xs text-[#4B5563]">Catat alamat, penerima, resi &amp; status pengiriman</span>
                            </div>
                        </label>
                        <label :class="fulfillmentType === 'pickup' ? 'border-[#005BB5] bg-blue-50/50 ring-1 ring-[#005BB5]' : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'"
                               class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-all">
                            <input type="radio" name="fulfillment_type" value="pickup" x-model="fulfillmentType"
                                   class="h-4 w-4 text-[#005BB5] focus:ring-[#005BB5]">
                            <div>
                                <span class="block text-sm font-bold text-[#111827]">Pickup (Ambil di Tempat)</span>
                                <span class="block text-xs text-[#4B5563]">Catat pengambil, waktu pickup &amp; bukti serah terima</span>
                            </div>
                        </label>
                    </div>

                    <!-- KIRIM Fields -->
                    <div x-show="fulfillmentType === 'kirim'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="recipient_name" class="block text-sm font-semibold text-[#111827] mb-1">Nama Penerima <span class="text-red-600">*</span></label>
                            <input type="text" name="recipient_name" id="recipient_name"
                                   value="<?= e($defaultRecipient) ?>"
                                   :required="fulfillmentType === 'kirim'"
                                   placeholder="Nama lengkap penerima"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="recipient_phone" class="block text-sm font-semibold text-[#111827] mb-1">Nomor Kontak Penerima</label>
                            <input type="text" name="recipient_phone" id="recipient_phone"
                                   value="<?= e($defaultPhone) ?>"
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="shipping_address" class="block text-sm font-semibold text-[#111827] mb-1">Alamat Tujuan Pengiriman <span class="text-red-600">*</span></label>
                            <textarea name="shipping_address" id="shipping_address" rows="2"
                                      :required="fulfillmentType === 'kirim'"
                                      placeholder="Alamat lengkap pengiriman..."
                                      class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]"><?= e($defaultAddress) ?></textarea>
                        </div>
                        <div>
                            <label for="courier_name" class="block text-sm font-semibold text-[#111827] mb-1">Jasa / Kurir / Petugas Pengantar</label>
                            <input type="text" name="courier_name" id="courier_name"
                                   value="<?= e($deliveryRecord?->courier_name ?? '') ?>"
                                   placeholder="Contoh: JNE Cargo, J&T, Kurir Internal"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="tracking_number" class="block text-sm font-semibold text-[#111827] mb-1">Nomor Resi (Opsional)</label>
                            <input type="text" name="tracking_number" id="tracking_number"
                                   value="<?= e($deliveryRecord?->tracking_number ?? '') ?>"
                                   placeholder="Nomor resi pengiriman"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-mono text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="shipped_at" class="block text-sm font-semibold text-[#111827] mb-1">Tanggal &amp; Waktu Pengiriman</label>
                            <input type="datetime-local" name="shipped_at" id="shipped_at"
                                   value="<?= e($defaultShippedAt) ?>"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="delivery_status" class="block text-sm font-semibold text-[#111827] mb-1">Status Pengiriman <span class="text-red-600">*</span></label>
                            <select name="delivery_status" id="delivery_status"
                                    class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                <option value="diproses" <?= $defaultDeliveryStatus === 'diproses' ? 'selected' : '' ?>>Diproses (Packing / Persiapan)</option>
                                <option value="dikirim" <?= $defaultDeliveryStatus === 'dikirim' ? 'selected' : '' ?>>Dikirim (Dalam Perjalanan)</option>
                                <option value="diterima" <?= $defaultDeliveryStatus === 'diterima' ? 'selected' : '' ?>>Diterima (Serah Terima Selesai)</option>
                            </select>
                        </div>
                    </div>

                    <!-- PICKUP Fields -->
                    <div x-show="fulfillmentType === 'pickup'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pickup_person_name" class="block text-sm font-semibold text-[#111827] mb-1">Nama Pengambil <span class="text-red-600">*</span></label>
                            <input type="text" name="pickup_person_name" id="pickup_person_name"
                                   value="<?= e($deliveryRecord?->pickup_person_name ?? '') ?>"
                                   :required="fulfillmentType === 'pickup'"
                                   placeholder="Nama orang yang mengambil pesanan"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="picked_up_at" class="block text-sm font-semibold text-[#111827] mb-1">Waktu Pickup <span class="text-red-600">*</span></label>
                            <input type="datetime-local" name="picked_up_at" id="picked_up_at"
                                   value="<?= e($defaultPickedUpAt) ?>"
                                   :required="fulfillmentType === 'pickup'"
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div class="sm:col-span-2 rounded-lg bg-[#FAFAFA] border border-gray-200 px-3.5 py-2.5 text-xs text-[#4B5563]">
                            Petugas yang menyerahkan tercatat otomatis dari sesi login: <strong class="text-[#111827]"><?= e(auth_user()?->name ?? '-') ?></strong>.
                        </div>
                    </div>

                    <!-- Common Proof & Notes -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <?php \Core\View::includePartial('partials.premium-upload', [
                                'id'       => 'handover_proof_file',
                                'name'     => 'handover_proof_file',
                                'label'    => 'Bukti Serah Terima (Opsional)',
                                'hint'     => 'Format JPG, PNG, WEBP, PDF · Maksimal 10 MB',
                                'accept'   => '.jpg,.jpeg,.png,.webp,.pdf',
                                'required' => false,
                                'maxMb'    => 10,
                                'compact'  => true,
                            ]); ?>
                        </div>
                        <div>
                            <label for="delivery_notes" class="block text-sm font-semibold text-[#111827] mb-1">Catatan Serah Terima</label>
                            <input type="text" name="notes" id="delivery_notes"
                                   value="<?= e($deliveryRecord?->notes ?? '') ?>"
                                   placeholder="Catatan tambahan pengiriman atau pickup..."
                                   class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2 border-t border-gray-200">
                        <button type="submit"
                                class="inline-flex items-center px-5 py-2.5 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                            <i class="fa-solid fa-floppy-disk mr-2" aria-hidden="true"></i>
                            Simpan Data Pengiriman / Pickup
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <?php if (!$deliveryRecord): ?>
                    <p class="text-xs text-[#4B5563]">Belum ada catatan pengiriman atau pickup untuk pesanan ini.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Chronological Workflow Activity History -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-200 pb-3">
            <div>
                <h3 class="text-base font-bold text-[#111827]">Riwayat Aktivitas &amp; Audit Tahap Produksi</h3>
                <p class="text-xs text-[#4B5563] mt-0.5">Rekam jejak kronologis setiap penugasan, pengerjaan, verifikasi, revisi, override, dan serah terima.</p>
            </div>
            <span class="text-xs font-mono tabular-nums font-semibold text-[#4B5563]"><?= e(count($workflowHistories)) ?> entri</span>
        </div>

        <?php if (!empty($workflowHistories)): ?>
            <div class="relative border-l-2 border-gray-200 pl-6 ml-2.5 space-y-5">
                <?php foreach ($workflowHistories as $h): ?>
                    <?php
                        $dotColor = match ($h['action']) {
                            'approved', 'delivery_completed' => 'bg-emerald-500',
                            'revised'                        => 'bg-red-500',
                            'overridden'                     => 'bg-amber-500',
                            'submitted'                      => 'bg-amber-400',
                            'handed_over'                    => 'bg-indigo-500',
                            'started', 'delivery_updated'    => 'bg-[#005BB5]',
                            default                          => 'bg-gray-400',
                        };
                        $histExt = !empty($h['evidence_file']) ? strtolower(pathinfo((string) $h['evidence_file'], PATHINFO_EXTENSION)) : '';
                        $histIsImg = in_array($histExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                    ?>
                    <div class="relative">
                        <span class="absolute -left-[31px] top-1.5 h-3 w-3 rounded-full ring-4 ring-white <?= e($dotColor) ?>"></span>
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-[#111827]">
                                    <?= !empty($h['stage_sequence']) ? e($h['stage_sequence']) . '. ' : '' ?><?= e($h['stage_name'] ?? '-') ?>
                                </span>
                                <span class="px-2 py-0.5 rounded bg-[#FAFAFA] border border-gray-200 font-semibold text-[#111827]">
                                    <?= e(ProductionWorkflowService::actionLabel((string) $h['action'])) ?>
                                </span>
                                <?php if (!empty($h['from_status']) && !empty($h['to_status']) && $h['from_status'] !== $h['to_status']): ?>
                                    <span class="text-[#4B5563]">
                                        <?= e(ProductionWorkflowService::statusLabel((string) $h['from_status'])) ?>
                                        &rarr;
                                        <strong class="text-[#111827]"><?= e(ProductionWorkflowService::statusLabel((string) $h['to_status'])) ?></strong>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span class="font-mono tabular-nums text-[11px] text-[#4B5563]">
                                <?= e(!empty($h['created_at']) ? date('d M Y H:i', strtotime((string) $h['created_at'])) : '-') ?>
                            </span>
                        </div>
                        <?php if (!empty($h['notes'])): ?>
                            <p class="text-xs text-[#4B5563] mt-1 leading-relaxed"><?= e($h['notes']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-center gap-3 mt-1 text-[11px] text-[#4B5563]">
                            <span>Oleh: <strong class="text-[#111827]"><?= e($h['actor_name'] ?? 'Sistem') ?></strong></span>
                            <?php if (!empty($h['evidence_file'])): ?>
                                <?php $histUrl = storage_url((string) $h['evidence_file']); $histIsPdf = ($histExt === 'pdf'); ?>
                                <button type="button"
                                        @click="$dispatch('app:preview-file', { url: '<?= e($histUrl) ?>', name: <?= e(json_encode(basename((string) $h['evidence_file']), JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($histExt ?: 'FILE')) ?>', isImage: <?= $histIsImg ? 'true' : 'false' ?>, isPdf: <?= $histIsPdf ? 'true' : 'false' ?> })"
                                        class="text-[#005BB5] font-semibold hover:underline cursor-pointer">
                                    Lihat Bukti
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-8 text-xs text-[#4B5563] bg-[#FAFAFA] rounded-lg border border-gray-200">
                Belum ada riwayat aktivitas workflow yang tercatat untuk pesanan ini.
            </div>
        <?php endif; ?>
    </div>
</div>
