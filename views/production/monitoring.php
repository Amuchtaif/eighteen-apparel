<?php
use App\Services\ProductionWorkflowService;

\Core\View::extend('layouts.admin');
\Core\View::section('title', 'Monitoring Produksi - Eighteen ERP');

$monitoringUrl = (static function (): string {
    try {
        return route('production.monitoring');
    } catch (\Throwable) {
        return url('/production/monitoring');
    }
})();

$startStageUrl = static function (int $stageId): string {
    try {
        return route('production.stages.start', $stageId);
    } catch (\Throwable) {
        return url("/production/stages/{$stageId}/start");
    }
};

$capabilities = $capabilities ?? [
    'is_coordinator'     => true,
    'submit_stages'      => [],
    'verify_stages'      => [],
    'relevant_stages'    => [],
    'submit_stage_names' => [],
    'verify_stage_names' => [],
    'role_label'         => '',
];
$isCoordinator = (bool) ($capabilities['is_coordinator'] ?? false);
$isSpecialist = !$isCoordinator && !empty($capabilities['relevant_stages']);
$currentScope = (string) ($filters['scope'] ?? 'all');

$hasActiveFilters = ($filters['status'] ?? '') !== ''
    || ($filters['stage_code'] ?? '') !== ''
    || ($filters['assignee_id'] ?? '') !== ''
    || ($filters['date_from'] ?? '') !== ''
    || ($filters['date_to'] ?? '') !== ''
    || ($filters['search'] ?? '') !== '';

$activeAdvancedFilterCount = 0;
foreach (['status', 'stage_code', 'assignee_id', 'date_from', 'date_to'] as $fk) {
    if (($filters[$fk] ?? '') !== '') {
        $activeAdvancedFilterCount++;
    }
}

$buildFilterUrl = static function (array $overrides) use ($monitoringUrl, $filters): string {
    $merged = array_merge($filters, $overrides);
    $clean = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $monitoringUrl . (!empty($clean) ? '?' . http_build_query($clean) : '');
};
?>

<?php \Core\View::section('content'); ?>
<div class="space-y-4 sm:space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#111827] tracking-tight">Monitoring Produksi</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-0.5 sm:mt-1 leading-relaxed">Pantau 9 tahap produksi berjenjang, antrean verifikasi, revisi, penanggung jawab, dan target selesai.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <?php if (can('orders.view')): ?>
                <a href="<?= e(route('orders.index')) ?>"
                   class="flex-1 sm:flex-none inline-flex items-center justify-center min-h-[42px] sm:min-h-0 px-3.5 sm:px-4 py-2 sm:py-2.5 text-xs font-semibold text-[#111827] bg-white border border-gray-300 rounded-xl sm:rounded-lg shadow-sm hover:bg-[#FAFAFA] transition-colors">
                    <i class="fa-solid fa-cart-shopping mr-2 text-[#4B5563]" aria-hidden="true"></i>
                    Daftar Pesanan
                </a>
            <?php endif; ?>
            <a href="<?= e($monitoringUrl) ?>"
               class="flex-1 sm:flex-none inline-flex items-center justify-center min-h-[42px] sm:min-h-0 px-3.5 sm:px-4 py-2 sm:py-2.5 text-xs font-bold text-white bg-[#005BB5] rounded-xl sm:rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <i class="fa-solid fa-rotate mr-2" aria-hidden="true"></i>
                Muat Ulang
            </a>
        </div>
    </div>

    <?php if ($isSpecialist): ?>
        <?php
            $submitNamesList = array_values($capabilities['submit_stage_names'] ?? []);
            $verifyNamesList = array_values($capabilities['verify_stage_names'] ?? []);
            $myRoleTasksCount = (int) ($summary['my_role_tasks'] ?? 0);
        ?>
        <!-- Specialist Role-Scope Segmented Bar -->
        <div class="bg-white border border-blue-200 rounded-xl p-3.5 sm:p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2" role="navigation" aria-label="Filter lingkup tugas sesuai peran">
                <a href="<?= e($monitoringUrl . '?scope=my_role') ?>"
                   class="inline-flex items-center justify-center gap-1.5 sm:gap-2 min-h-[40px] sm:min-h-0 px-2.5 sm:px-3.5 py-2 rounded-lg text-xs font-bold transition-colors <?= $currentScope === 'my_role' ? 'bg-[#005BB5] text-white shadow-sm' : 'bg-[#FAFAFA] text-[#111827] border border-gray-300 hover:bg-gray-100' ?>">
                    <i class="fa-solid fa-briefcase text-[11px] shrink-0" aria-hidden="true"></i>
                    <span class="truncate">Tugas Saya</span>
                    <span class="hidden sm:inline">(<?= e($capabilities['role_label']) ?>)</span>
                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-mono tabular-nums font-extrabold shrink-0 <?= $currentScope === 'my_role' ? 'bg-white/20 text-white' : 'bg-blue-50 text-[#005BB5] border border-blue-200' ?>">
                        <?= e(number_format($myRoleTasksCount)) ?>
                    </span>
                </a>
                <a href="<?= e($monitoringUrl . '?scope=all') ?>"
                   class="inline-flex items-center justify-center gap-1.5 min-h-[40px] sm:min-h-0 px-2.5 sm:px-3.5 py-2 rounded-lg text-xs font-bold transition-colors <?= $currentScope === 'all' ? 'bg-[#111827] text-white shadow-sm' : 'bg-[#FAFAFA] text-[#4B5563] border border-gray-300 hover:bg-gray-100 hover:text-[#111827]' ?>">
                    <i class="fa-solid fa-layer-group text-[11px] shrink-0" aria-hidden="true"></i>
                    <span class="truncate">Semua Pesanan</span>
                </a>
            </div>
            <p class="text-[11px] sm:text-xs text-[#4B5563] leading-relaxed">
                <?php if (!empty($submitNamesList)): ?>
                    Peran <strong class="text-[#111827]"><?= e($capabilities['role_label']) ?></strong> mengerjakan tahap:
                    <strong class="text-[#005BB5]"><?= e(implode(', ', $submitNamesList)) ?></strong><?php if (!empty($verifyNamesList)): ?> · Verifikasi: <strong class="text-[#111827]"><?= e(implode(', ', $verifyNamesList)) ?></strong><?php endif; ?>.
                <?php elseif (!empty($verifyNamesList)): ?>
                    Peran <strong class="text-[#111827]"><?= e($capabilities['role_label']) ?></strong> memverifikasi tahap:
                    <strong class="text-[#005BB5]"><?= e(implode(', ', $verifyNamesList)) ?></strong>.
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="<?= e($buildFilterUrl(['status' => 'aktif', 'scope' => 'all'])) ?>"
           class="bg-white border rounded-xl p-3.5 sm:p-5 shadow-sm hover:border-[#005BB5] transition-all <?= ($filters['status'] ?? '') === 'aktif' ? 'border-[#005BB5] ring-2 ring-[#005BB5]/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[#4B5563] leading-tight">Total Aktif</span>
                <span class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-blue-50 text-[#005BB5] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-industry text-[11px] sm:text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2 sm:mt-2.5 flex items-baseline justify-between gap-1">
                <span class="text-2xl sm:text-3xl font-extrabold text-[#111827] font-mono tabular-nums"><?= e(number_format((int) ($summary['total_active'] ?? 0))) ?></span>
                <span class="text-[10px] sm:text-[11px] font-medium text-[#4B5563] truncate">Selesai: <strong class="font-mono tabular-nums text-emerald-700"><?= e(number_format((int) ($summary['selesai'] ?? 0))) ?></strong></span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'menunggu_verifikasi', 'scope' => 'all'])) ?>"
           class="bg-white border rounded-xl p-3.5 sm:p-5 shadow-sm hover:border-amber-500 transition-all <?= ($filters['status'] ?? '') === 'menunggu_verifikasi' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[#4B5563] leading-tight">Verifikasi</span>
                <span class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clipboard-check text-[11px] sm:text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2 sm:mt-2.5 flex items-baseline justify-between gap-1">
                <span class="text-2xl sm:text-3xl font-extrabold text-amber-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['menunggu_verifikasi'] ?? 0))) ?></span>
                <span class="text-[10px] sm:text-[11px] font-medium text-[#4B5563] truncate">Butuh approval</span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'revisi', 'scope' => 'all'])) ?>"
           class="bg-white border rounded-xl p-3.5 sm:p-5 shadow-sm hover:border-red-500 transition-all <?= ($filters['status'] ?? '') === 'revisi' ? 'border-red-500 ring-2 ring-red-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[#4B5563] leading-tight">Revisi</span>
                <span class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-red-50 text-red-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-rotate-left text-[11px] sm:text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2 sm:mt-2.5 flex items-baseline justify-between gap-1">
                <span class="text-2xl sm:text-3xl font-extrabold text-red-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['revisi'] ?? 0))) ?></span>
                <span class="text-[10px] sm:text-[11px] font-medium text-[#4B5563] truncate">Perbaikan</span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'tertunda', 'scope' => 'all'])) ?>"
           class="bg-white border rounded-xl p-3.5 sm:p-5 shadow-sm hover:border-rose-500 transition-all <?= ($filters['status'] ?? '') === 'tertunda' ? 'border-rose-500 ring-2 ring-rose-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[#4B5563] leading-tight">Lewat Target</span>
                <span class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clock text-[11px] sm:text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2 sm:mt-2.5 flex items-baseline justify-between gap-1">
                <span class="text-2xl sm:text-3xl font-extrabold text-rose-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['tertunda'] ?? 0))) ?></span>
                <span class="text-[10px] sm:text-[11px] font-medium text-[#4B5563] truncate">Prioritas</span>
            </div>
        </a>
    </div>

    <!-- Filter Panel (Collapsible on Mobile PWA, Always Expanded on Desktop md:) -->
    <div x-data="{ mobileFilterOpen: <?= $activeAdvancedFilterCount > 0 ? 'true' : 'false' ?> }"
         class="bg-white border border-gray-200 rounded-xl shadow-sm p-3.5 sm:p-5">
        <form action="<?= e($monitoringUrl) ?>" method="GET" class="space-y-3 sm:space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Search + Mobile Filter Toggle -->
                <div class="md:col-span-2">
                    <label for="filter_search" class="hidden md:block text-xs font-semibold text-[#4B5563] mb-1">Cari Pesanan</label>
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1 min-w-0">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none" aria-hidden="true"></i>
                            <input type="text" name="search" id="filter_search" value="<?= e($filters['search'] ?? '') ?>"
                                   placeholder="Kode order, team, atau klien..."
                                   class="w-full pl-8 pr-3 py-2.5 md:py-2 bg-white border border-gray-400 md:border-gray-500 rounded-xl md:rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <button type="button"
                                @click="mobileFilterOpen = !mobileFilterOpen"
                                :aria-expanded="mobileFilterOpen.toString()"
                                class="md:hidden inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3 rounded-xl border text-xs font-bold shrink-0 transition-colors cursor-pointer"
                                :class="mobileFilterOpen || <?= $activeAdvancedFilterCount ?> > 0 ? 'bg-blue-50 text-[#005BB5] border-blue-200' : 'bg-[#FAFAFA] text-[#111827] border-gray-300'">
                            <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                            <?php if ($activeAdvancedFilterCount > 0): ?>
                                <span class="inline-flex items-center justify-center h-4 min-w-[16px] px-1 rounded-full bg-[#005BB5] text-white text-[10px] font-mono tabular-nums">
                                    <?= e($activeAdvancedFilterCount) ?>
                                </span>
                            <?php endif; ?>
                        </button>
                    </div>
                </div>

                <!-- Advanced Filters (Collapsible on Mobile, Inline Grid on md:) -->
                <div :class="mobileFilterOpen ? 'grid' : 'hidden md:grid'"
                     class="grid-cols-1 sm:grid-cols-2 md:col-span-2 lg:col-span-4 lg:grid-cols-4 gap-3">
                    <div>
                        <label for="filter_status" class="block text-xs font-semibold text-[#4B5563] mb-1">Status</label>
                        <select name="status" id="filter_status"
                                class="w-full px-3 py-2 bg-white border border-gray-400 md:border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <option value="" <?= ($filters['status'] ?? '') === '' ? 'selected' : '' ?>>Semua Pesanan</option>
                            <option value="aktif" <?= ($filters['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Semua Aktif</option>
                            <option value="menunggu" <?= ($filters['status'] ?? '') === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="diproses" <?= ($filters['status'] ?? '') === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="menunggu_verifikasi" <?= ($filters['status'] ?? '') === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                            <option value="revisi" <?= ($filters['status'] ?? '') === 'revisi' ? 'selected' : '' ?>>Revisi</option>
                            <option value="tertunda" <?= ($filters['status'] ?? '') === 'tertunda' ? 'selected' : '' ?>>Tertunda / Lewat Deadline</option>
                            <option value="selesai" <?= ($filters['status'] ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>

                    <div>
                        <label for="filter_stage" class="block text-xs font-semibold text-[#4B5563] mb-1">Tahap Produksi</label>
                        <select name="stage_code" id="filter_stage"
                                class="w-full px-3 py-2 bg-white border border-gray-400 md:border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <option value="">Semua Tahap (1–9)</option>
                            <?php foreach ($masterStages as $ms): ?>
                                <?php
                                    $isUserStageOpt = $isSpecialist && in_array((string) $ms['code'], $capabilities['relevant_stages'], true);
                                ?>
                                <option value="<?= e($ms['code']) ?>" <?= ($filters['stage_code'] ?? '') === $ms['code'] ? 'selected' : '' ?>>
                                    <?= e($ms['sequence']) ?>. <?= e($ms['name']) ?><?= $isUserStageOpt ? ' (Tahap Anda)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="filter_assignee" class="block text-xs font-semibold text-[#4B5563] mb-1">Penanggung Jawab</label>
                        <select name="assignee_id" id="filter_assignee"
                                class="w-full px-3 py-2 bg-white border border-gray-400 md:border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <option value="">Semua Pegawai</option>
                            <?php foreach ($assignableUsers as $u): ?>
                                <option value="<?= e($u['id']) ?>" <?= (string) ($filters['assignee_id'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['name']) ?><?= !empty($u['role_name']) ? ' (' . e($u['role_name']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="filter_date_from" class="block text-xs font-semibold text-[#4B5563] mb-1">Dari Tgl</label>
                            <input type="date" name="date_from" id="filter_date_from" value="<?= e($filters['date_from'] ?? '') ?>"
                                   class="w-full px-2.5 py-2 bg-white border border-gray-400 md:border-gray-500 rounded-lg text-xs sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                        <div>
                            <label for="filter_date_to" class="block text-xs font-semibold text-[#4B5563] mb-1">Sampai</label>
                            <input type="date" name="date_to" id="filter_date_to" value="<?= e($filters['date_to'] ?? '') ?>"
                                   class="w-full px-2.5 py-2 bg-white border border-gray-400 md:border-gray-500 rounded-lg text-xs sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                    </div>
                </div>
            </div>

            <div :class="mobileFilterOpen ? 'flex' : 'hidden md:flex'"
                 class="flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100">
                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 text-[11px] text-[#4B5563]">
                    <span class="font-semibold text-[#111827]">Legenda:</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>Disetujui</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-[#005BB5]"></span>Diproses</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Verifikasi</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-red-500"></span>Revisi</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-gray-200"></span>Menunggu</span>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e($monitoringUrl) ?>"
                           class="inline-flex items-center justify-center min-h-[38px] sm:min-h-0 px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-[#FAFAFA] transition-colors">
                            Reset
                        </a>
                    <?php endif; ?>
                    <button type="submit"
                            class="inline-flex items-center justify-center min-h-[38px] sm:min-h-0 px-4 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                        <i class="fa-solid fa-filter mr-1.5 text-[10px]" aria-hidden="true"></i>
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Mobile PWA Production Order Card Feed (< md) -->
    <div class="md:hidden space-y-3" aria-label="Daftar kartu monitoring produksi mobile">
        <?php if (!empty($items)): ?>
            <?php foreach ($items as $row): ?>
                <?php
                    /** @var \App\Models\Order $ord */
                    $ord = $row['order'];
                    $cur = $row['current_stage'];
                    $stages = $row['stages'];
                    $delivery = $row['delivery'];
                    $latestHist = $row['latest_history'];
                    $isCompleted = ($ord->status_produksi === 'Selesai');
                    $isLockedByOther = !empty($row['viewer_locked_by_other']);
                    $progressPct = (int) round(($row['approved_count'] / max(1, (int) $row['total_stages'])) * 100);
                ?>
                <article class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4 space-y-3 overflow-hidden">
                    <!-- Top Bar: Code + Deadline + Stage Status -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                   class="font-mono text-sm font-extrabold text-[#005BB5] hover:underline">
                                    <?= e($ord->kode_order) ?>
                                </a>
                                <?php if ($isCompleted): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Tuntas
                                    </span>
                                <?php elseif ($ord->deadline): ?>
                                    <?php
                                        $dlClass = $row['is_overdue']
                                            ? 'bg-red-50 text-red-700 border-red-200'
                                            : ($ord->deadline_color === 'yellow'
                                                ? 'bg-amber-50 text-amber-800 border-amber-200'
                                                : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                                    ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border <?= e($dlClass) ?>">
                                        <?= e($ord->sisa_hari_text) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h2 class="text-sm font-bold text-[#111827] mt-1 leading-snug break-words">
                                <?= e($ord->nama_team ?: '-') ?>
                            </h2>
                            <p class="text-xs text-[#4B5563] mt-0.5 break-words">
                                <?= e($row['customer_name']) ?>
                                <span class="font-mono tabular-nums font-semibold text-[#111827] whitespace-nowrap">· <?= e(number_format((int) $ord->qty_esti)) ?> pcs</span>
                            </p>
                        </div>
                        <div class="shrink-0">
                            <?php if ($isCompleted): ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-1 text-[10px]" aria-hidden="true"></i>
                                    Selesai
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border <?= e(ProductionWorkflowService::statusBadgeClass((string) $cur['status'])) ?>">
                                    <?= e(ProductionWorkflowService::statusLabel((string) $cur['status'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 9-Stage Progress Strip -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-mono tabular-nums font-bold text-[#111827]">
                                <?= e($row['approved_count']) ?>/<?= e($row['total_stages']) ?> tahap selesai
                            </span>
                            <span class="font-mono tabular-nums font-semibold text-[#4B5563]"><?= e($progressPct) ?>%</span>
                        </div>
                        <div class="grid grid-cols-9 gap-1" role="group" aria-label="Progres 9 tahap produksi">
                            <?php foreach ($stages as $st): ?>
                                <?php
                                    $segColor = match ($st->status) {
                                        'disetujui'           => 'bg-emerald-500',
                                        'diproses'            => 'bg-[#005BB5]',
                                        'menunggu_verifikasi' => 'bg-amber-400',
                                        'revisi'              => 'bg-red-500',
                                        'dibatalkan'          => 'bg-slate-400',
                                        default               => 'bg-gray-200',
                                    };
                                ?>
                                <span class="h-2 rounded-sm block <?= e($segColor) ?>"></span>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($row['has_revision'] || $row['has_waiting_verify'] || !empty($cur['pattern_process']) || $delivery): ?>
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <?php if ($row['has_revision']): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">
                                        Ada Revisi
                                    </span>
                                <?php endif; ?>
                                <?php if ($row['has_waiting_verify']): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        Perlu Verifikasi
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($cur['pattern_process'])): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Pola: <?= e(ucfirst((string) $cur['pattern_process'])) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($delivery): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        <?= $delivery->fulfillment_type === 'pickup' ? 'Pickup' : 'Kirim' ?>: <?= e(ProductionWorkflowService::deliveryStatusLabel((string) $delivery->delivery_status)) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Active Stage & Ownership Panel -->
                    <div class="bg-[#FAFAFA] border border-gray-200/80 rounded-xl p-3 flex items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Tahap Aktif</p>
                            <?php if ($isCompleted): ?>
                                <p class="text-xs font-bold text-emerald-700 mt-0.5">Seluruh 9 tahap selesai</p>
                            <?php else: ?>
                                <p class="text-xs font-bold text-[#111827] mt-0.5 truncate">
                                    <span class="font-mono text-[#005BB5]"><?= e($cur['sequence']) ?>.</span>
                                    <?= e($cur['name']) ?>
                                </p>
                            <?php endif; ?>
                            <p class="text-[11px] text-[#4B5563] mt-0.5 truncate">
                                <?php if (!empty($cur['assignee_name'])): ?>
                                    PIC: <strong class="text-[#111827]"><?= e($cur['assignee_name']) ?></strong><?php if (!empty($cur['assignee_role'])): ?> · <?= e($cur['assignee_role']) ?><?php endif; ?>
                                <?php else: ?>
                                    <span class="italic">Belum ditugaskan</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="shrink-0 flex flex-col items-end gap-1">
                            <?php if (!empty($row['viewer_is_owner']) && !$isCompleted): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-[#005BB5] border border-blue-200">
                                    <i class="fa-solid fa-user-check text-[9px]" aria-hidden="true"></i>
                                    Tugas Anda
                                </span>
                            <?php elseif ($isLockedByOther): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                    <i class="fa-solid fa-user-lock text-[9px]" aria-hidden="true"></i>
                                    Terkunci
                                </span>
                            <?php endif; ?>
                            <span class="text-[10px] font-mono tabular-nums text-[#6B7280]">
                                Target <?= e($ord->deadline?->format('d M') ?? '-') ?>
                            </span>
                        </div>
                    </div>

                    <?php if ($latestHist): ?>
                        <div class="text-[11px] text-[#4B5563] flex items-center gap-1.5 truncate">
                            <i class="fa-regular fa-clock text-gray-400 shrink-0" aria-hidden="true"></i>
                            <span class="truncate">
                                <?= e(ProductionWorkflowService::actionLabel((string) $latestHist['action'])) ?>
                                (<?= e($row['latest_actor_name'] ?? 'Sistem') ?>)
                                · <span class="font-mono tabular-nums"><?= e(date('d/m H:i', strtotime((string) $latestHist['created_at']))) ?></span>
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Touch-Friendly PWA Actions -->
                    <div class="pt-1 flex items-center gap-2">
                        <?php if (!$isLockedByOther && !empty($row['viewer_can_start_current']) && !empty($cur['id'])): ?>
                            <form action="<?= e($startStageUrl((int) $cur['id'])) ?>" method="POST" class="flex-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="expected_version" value="<?= e((int) ($row['cur_stage_version'] ?? 1)) ?>">
                                <input type="hidden" name="redirect_to" value="/production/monitoring?scope=<?= e($currentScope) ?>">
                                <button type="submit"
                                        class="w-full min-h-[44px] inline-flex items-center justify-center px-3.5 py-2.5 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-xl shadow-sm transition-colors cursor-pointer">
                                    <?php if (($row['cur_stage_assigned_to'] ?? null) === null): ?>
                                        <i class="fa-solid fa-hand-pointer mr-1.5 text-[11px]" aria-hidden="true"></i>
                                        Ambil &amp; Kerjakan
                                    <?php else: ?>
                                        <i class="fa-solid fa-play mr-1.5 text-[11px]" aria-hidden="true"></i>
                                        Mulai Kerjakan
                                    <?php endif; ?>
                                </button>
                            </form>
                            <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                               class="min-h-[44px] inline-flex items-center justify-center px-3.5 py-2.5 text-xs font-semibold text-[#005BB5] bg-blue-50 border border-blue-200 hover:bg-blue-100 rounded-xl transition-colors shrink-0">
                                Buka
                                <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]" aria-hidden="true"></i>
                            </a>
                        <?php elseif ((!$isLockedByOther || $isCoordinator || ($cur['status'] ?? '') === 'menunggu_verifikasi') && !empty($row['viewer_is_relevant'])): ?>
                            <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                               class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-xl shadow-sm transition-colors">
                                Kelola Tahap
                                <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]" aria-hidden="true"></i>
                            </a>
                        <?php else: ?>
                            <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                               class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 text-xs font-semibold text-[#111827] bg-white border border-gray-300 hover:bg-[#FAFAFA] rounded-xl transition-colors">
                                <i class="fa-regular fa-eye mr-1.5 text-[11px] text-[#4B5563]" aria-hidden="true"></i>
                                Lihat Progres
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if ($paginator->hasPages()): ?>
                <div class="bg-white border border-gray-200 rounded-xl p-3.5 shadow-sm">
                    <?= $paginator->links() ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center shadow-sm space-y-2 text-[#4B5563]">
                <i class="fa-solid fa-clipboard-list text-2xl text-gray-300" aria-hidden="true"></i>
                <?php if ($isSpecialist && $currentScope === 'my_role' && !$hasActiveFilters): ?>
                    <p class="text-sm font-semibold text-[#111827]">Belum ada tugas aktif untuk peran <?= e($capabilities['role_label']) ?>.</p>
                    <a href="<?= e($monitoringUrl . '?scope=all') ?>" class="inline-flex items-center text-xs font-bold text-[#005BB5] hover:underline mt-1">
                        Lihat semua pesanan produksi
                    </a>
                <?php else: ?>
                    <p class="text-sm font-semibold text-[#111827]">Tidak ada pesanan yang cocok dengan filter saat ini.</p>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e($monitoringUrl . '?scope=all') ?>" class="inline-flex items-center text-xs font-bold text-[#005BB5] hover:underline mt-1">
                            Tampilkan semua pesanan produksi
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Orders Workflow Table (md:) -->
    <div class="hidden md:block bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Pesanan &amp; Klien</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] min-w-[200px]">Progres 9 Tahap</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Tahap Saat Ini &amp; Status</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Penanggung Jawab</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Masuk &amp; Target</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $row): ?>
                            <?php
                                /** @var \App\Models\Order $ord */
                                $ord = $row['order'];
                                $cur = $row['current_stage'];
                                $stages = $row['stages'];
                                $delivery = $row['delivery'];
                                $latestHist = $row['latest_history'];
                                $isCompleted = ($ord->status_produksi === 'Selesai');
                            ?>
                            <tr class="hover:bg-[#FAFAFA] transition-colors align-top">
                                <!-- Order & Customer -->
                                <td class="px-5 py-4">
                                    <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                       class="font-mono font-bold text-[#005BB5] hover:underline block">
                                        <?= e($ord->kode_order) ?>
                                    </a>
                                    <div class="font-semibold text-[#111827] mt-0.5"><?= e($ord->nama_team ?: '-') ?></div>
                                    <div class="text-xs text-[#4B5563] mt-0.5">
                                        <?= e($row['customer_name']) ?>
                                        <span class="font-mono tabular-nums text-[#111827] font-semibold">· <?= e(number_format((int) $ord->qty_esti)) ?> pcs</span>
                                    </div>
                                    <?php if ($latestHist): ?>
                                        <div class="text-[11px] text-[#4B5563] mt-1.5 line-clamp-1" title="<?= e($latestHist['notes'] ?? '') ?>">
                                            <i class="fa-regular fa-clock mr-1 text-gray-400" aria-hidden="true"></i>
                                            <?= e(ProductionWorkflowService::actionLabel((string) $latestHist['action'])) ?>
                                            (<?= e($row['latest_actor_name'] ?? 'Sistem') ?>)
                                            · <span class="font-mono tabular-nums"><?= e(date('d/m H:i', strtotime((string) $latestHist['created_at']))) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- 9-Step Mini Progress Bar -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="font-mono tabular-nums font-bold text-[#111827]">
                                            <?= e($row['approved_count']) ?>/<?= e($row['total_stages']) ?> tahap
                                        </span>
                                        <span class="font-mono tabular-nums text-[11px] text-[#4B5563]">
                                            <?= e((int) round(($row['approved_count'] / $row['total_stages']) * 100)) ?>%
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-9 gap-1" role="group" aria-label="Progres 9 tahap produksi">
                                        <?php foreach ($stages as $st): ?>
                                            <?php
                                                $segColor = match ($st->status) {
                                                    'disetujui'           => 'bg-emerald-500',
                                                    'diproses'            => 'bg-[#005BB5]',
                                                    'menunggu_verifikasi' => 'bg-amber-400',
                                                    'revisi'              => 'bg-red-500',
                                                    'dibatalkan'          => 'bg-slate-400',
                                                    default               => 'bg-gray-200',
                                                };
                                                $tooltip = "{$st->sequence}. {$st->stage_name}: " . ProductionWorkflowService::statusLabel($st->status);
                                            ?>
                                            <span class="h-2.5 rounded-sm block transition-colors <?= e($segColor) ?>" title="<?= e($tooltip) ?>"></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        <?php if ($row['has_revision']): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">
                                                Ada Revisi
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($row['has_waiting_verify']): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                Perlu Verifikasi
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($cur['pattern_process'])): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Pola: <?= e(ucfirst((string) $cur['pattern_process'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Current Stage & Status -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <?php if ($isCompleted): ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-circle-check mr-1.5 text-[11px]" aria-hidden="true"></i>
                                            Selesai
                                        </span>
                                    <?php else: ?>
                                        <div class="text-xs font-bold text-[#111827]">
                                            <span class="font-mono text-[#005BB5]"><?= e($cur['sequence']) ?>.</span>
                                            <?= e($cur['name']) ?>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border mt-1 <?= e(ProductionWorkflowService::statusBadgeClass((string) $cur['status'])) ?>">
                                            <?= e(ProductionWorkflowService::statusLabel((string) $cur['status'])) ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($delivery): ?>
                                        <div class="text-[11px] text-[#4B5563] mt-1.5">
                                            <span class="font-semibold text-[#111827]"><?= $delivery->fulfillment_type === 'pickup' ? 'Pickup' : 'Kirim' ?>:</span>
                                            <?= e(ProductionWorkflowService::deliveryStatusLabel((string) $delivery->delivery_status)) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Assignee -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <?php if (!empty($cur['assignee_name'])): ?>
                                        <div class="text-xs font-semibold text-[#111827]"><?= e($cur['assignee_name']) ?></div>
                                        <?php if (!empty($cur['assignee_role'])): ?>
                                            <div class="text-[11px] text-[#4B5563] mt-0.5"><?= e($cur['assignee_role']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-xs text-[#4B5563] italic">Belum ditugaskan</span>
                                    <?php endif; ?>
                                    <?php if (!empty($row['viewer_is_owner']) && !$isCompleted): ?>
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-[#005BB5] border border-blue-200">
                                                <i class="fa-solid fa-user-check text-[9px]" aria-hidden="true"></i>
                                                Tugas Anda
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Dates & Deadline -->
                                <td class="px-5 py-4 whitespace-nowrap text-xs">
                                    <div class="text-[#4B5563]">
                                        Masuk: <span class="font-mono tabular-nums font-semibold text-[#111827]"><?= e($ord->tanggal_masuk?->format('d M Y') ?? '-') ?></span>
                                    </div>
                                    <div class="text-[#4B5563] mt-0.5">
                                        Target: <span class="font-mono tabular-nums font-semibold text-[#111827]"><?= e($ord->deadline?->format('d M Y') ?? '-') ?></span>
                                    </div>
                                    <?php if ($isCompleted): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-1.5">
                                            Tuntas
                                        </span>
                                    <?php elseif ($ord->deadline): ?>
                                        <?php
                                            $dlClass = $row['is_overdue']
                                                ? 'bg-red-50 text-red-700 border-red-200'
                                                : ($ord->deadline_color === 'yellow'
                                                    ? 'bg-amber-50 text-amber-800 border-amber-200'
                                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                                        ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border mt-1.5 <?= e($dlClass) ?>">
                                            <?= e($ord->sisa_hari_text) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <?php $isLockedByOther = !empty($row['viewer_locked_by_other']); ?>
                                    <?php if (!$isLockedByOther && !empty($row['viewer_can_start_current']) && !empty($cur['id'])): ?>
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <form action="<?= e($startStageUrl((int) $cur['id'])) ?>" method="POST" class="inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="expected_version" value="<?= e((int) ($row['cur_stage_version'] ?? 1)) ?>">
                                                <input type="hidden" name="redirect_to" value="/production/monitoring?scope=<?= e($currentScope) ?>">
                                                <button type="submit"
                                                        class="inline-flex items-center px-3 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                                                    <?php if (($row['cur_stage_assigned_to'] ?? null) === null): ?>
                                                        <i class="fa-solid fa-hand-pointer mr-1.5 text-[10px]" aria-hidden="true"></i>
                                                        Ambil &amp; Kerjakan
                                                    <?php else: ?>
                                                        <i class="fa-solid fa-play mr-1.5 text-[10px]" aria-hidden="true"></i>
                                                        Mulai
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                            <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                               class="inline-flex items-center px-2.5 py-2 text-xs font-semibold text-[#005BB5] bg-blue-50 border border-blue-200 hover:bg-blue-100 rounded-lg transition-colors">
                                                Buka Tahap
                                                <i class="fa-solid fa-arrow-right ml-1 text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="inline-flex flex-col items-end gap-1.5">
                                            <?php if ((!$isLockedByOther || $isCoordinator || ($cur['status'] ?? '') === 'menunggu_verifikasi') && !empty($row['viewer_is_relevant'])): ?>
                                                <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                                   class="inline-flex items-center px-3 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors">
                                                    Kelola Tahap
                                                    <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]" aria-hidden="true"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                                   class="inline-flex items-center px-3 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 hover:bg-[#FAFAFA] hover:text-[#111827] rounded-lg transition-colors">
                                                    <i class="fa-regular fa-eye mr-1.5 text-[11px]" aria-hidden="true"></i>
                                                    Lihat Progres
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($isLockedByOther): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    <i class="fa-solid fa-user-lock text-[9px]" aria-hidden="true"></i>
                                                    Terkunci (<?= e($cur['assignee_name'] ?: 'Pegawai Lain') ?>)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2 text-[#4B5563]">
                                    <i class="fa-solid fa-clipboard-list text-2xl text-gray-300" aria-hidden="true"></i>
                                    <?php if ($isSpecialist && $currentScope === 'my_role' && !$hasActiveFilters): ?>
                                        <p class="text-sm font-semibold text-[#111827]">Belum ada tugas aktif yang menunggu peran <?= e($capabilities['role_label']) ?> saat ini.</p>
                                        <a href="<?= e($monitoringUrl . '?scope=all') ?>" class="text-xs font-bold text-[#005BB5] hover:underline mt-1">
                                            Lihat semua pesanan produksi (Pantau)
                                        </a>
                                    <?php else: ?>
                                        <p class="text-sm font-semibold text-[#111827]">Tidak ada pesanan yang cocok dengan filter saat ini.</p>
                                        <?php if ($hasActiveFilters): ?>
                                            <a href="<?= e($monitoringUrl . '?scope=all') ?>" class="text-xs font-bold text-[#005BB5] hover:underline mt-1">
                                                Tampilkan semua pesanan produksi
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($paginator->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200 bg-white">
                <?= $paginator->links() ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php \Core\View::endSection(); ?>
