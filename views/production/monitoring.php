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

$hasActiveFilters = ($filters['status'] ?? '') !== ''
    || ($filters['stage_code'] ?? '') !== ''
    || ($filters['assignee_id'] ?? '') !== ''
    || ($filters['date_from'] ?? '') !== ''
    || ($filters['date_to'] ?? '') !== ''
    || ($filters['search'] ?? '') !== '';

$buildFilterUrl = static function (array $overrides) use ($monitoringUrl, $filters): string {
    $merged = array_merge($filters, $overrides);
    $clean = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $monitoringUrl . (!empty($clean) ? '?' . http_build_query($clean) : '');
};
?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Monitoring Workflow Produksi</h1>
            <p class="text-sm text-[#4B5563] mt-1">Pantau 9 tahap produksi berjenjang, antrean verifikasi, revisi, penanggung jawab, dan target selesai.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <?php if (can('orders.view')): ?>
                <a href="<?= e(route('orders.index')) ?>"
                   class="inline-flex items-center justify-center px-4 py-2.5 text-xs font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-[#FAFAFA] transition-colors">
                    <i class="fa-solid fa-cart-shopping mr-2 text-[#4B5563]" aria-hidden="true"></i>
                    Daftar Pesanan
                </a>
            <?php endif; ?>
            <a href="<?= e($monitoringUrl) ?>"
               class="inline-flex items-center justify-center px-4 py-2.5 text-xs font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <i class="fa-solid fa-rotate mr-2" aria-hidden="true"></i>
                Muat Ulang
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="<?= e($buildFilterUrl(['status' => 'aktif'])) ?>"
           class="bg-white border rounded-xl p-4 sm:p-5 shadow-sm hover:border-[#005BB5] transition-all <?= ($filters['status'] ?? '') === 'aktif' ? 'border-[#005BB5] ring-2 ring-[#005BB5]/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Total Aktif</span>
                <span class="h-8 w-8 rounded-lg bg-blue-50 text-[#005BB5] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-industry text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <span class="text-2xl sm:text-3xl font-extrabold text-[#111827] font-mono tabular-nums"><?= e(number_format((int) ($summary['total_active'] ?? 0))) ?></span>
                <span class="text-[11px] font-medium text-[#4B5563]">Selesai: <strong class="font-mono tabular-nums text-emerald-700"><?= e(number_format((int) ($summary['selesai'] ?? 0))) ?></strong></span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'menunggu_verifikasi'])) ?>"
           class="bg-white border rounded-xl p-4 sm:p-5 shadow-sm hover:border-amber-500 transition-all <?= ($filters['status'] ?? '') === 'menunggu_verifikasi' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Menunggu Verifikasi</span>
                <span class="h-8 w-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clipboard-check text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <span class="text-2xl sm:text-3xl font-extrabold text-amber-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['menunggu_verifikasi'] ?? 0))) ?></span>
                <span class="text-[11px] font-medium text-[#4B5563]">Butuh approval</span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'revisi'])) ?>"
           class="bg-white border rounded-xl p-4 sm:p-5 shadow-sm hover:border-red-500 transition-all <?= ($filters['status'] ?? '') === 'revisi' ? 'border-red-500 ring-2 ring-red-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Revisi</span>
                <span class="h-8 w-8 rounded-lg bg-red-50 text-red-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <span class="text-2xl sm:text-3xl font-extrabold text-red-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['revisi'] ?? 0))) ?></span>
                <span class="text-[11px] font-medium text-[#4B5563]">Perlu perbaikan</span>
            </div>
        </a>

        <a href="<?= e($buildFilterUrl(['status' => 'tertunda'])) ?>"
           class="bg-white border rounded-xl p-4 sm:p-5 shadow-sm hover:border-rose-500 transition-all <?= ($filters['status'] ?? '') === 'tertunda' ? 'border-rose-500 ring-2 ring-rose-500/15' : 'border-gray-200' ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Tertunda / Lewat Deadline</span>
                <span class="h-8 w-8 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clock text-xs" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <span class="text-2xl sm:text-3xl font-extrabold text-rose-700 font-mono tabular-nums"><?= e(number_format((int) ($summary['tertunda'] ?? 0))) ?></span>
                <span class="text-[11px] font-medium text-[#4B5563]">Prioritas tinggi</span>
            </div>
        </a>
    </div>

    <!-- Filter Panel -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
        <form action="<?= e($monitoringUrl) ?>" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="sm:col-span-2">
                    <label for="filter_search" class="block text-xs font-semibold text-[#4B5563] mb-1">Cari Pesanan</label>
                    <input type="text" name="search" id="filter_search" value="<?= e($filters['search'] ?? '') ?>"
                           placeholder="Kode order, nama team, atau klien..."
                           class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                </div>

                <div>
                    <label for="filter_status" class="block text-xs font-semibold text-[#4B5563] mb-1">Status</label>
                    <select name="status" id="filter_status"
                            class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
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
                            class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        <option value="">Semua Tahap (1–9)</option>
                        <?php foreach ($masterStages as $ms): ?>
                            <option value="<?= e($ms['code']) ?>" <?= ($filters['stage_code'] ?? '') === $ms['code'] ? 'selected' : '' ?>>
                                <?= e($ms['sequence']) ?>. <?= e($ms['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="filter_assignee" class="block text-xs font-semibold text-[#4B5563] mb-1">Penanggung Jawab</label>
                    <select name="assignee_id" id="filter_assignee"
                            class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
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
                               class="w-full px-2.5 py-2 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                    </div>
                    <div>
                        <label for="filter_date_to" class="block text-xs font-semibold text-[#4B5563] mb-1">Sampai</label>
                        <input type="date" name="date_to" id="filter_date_to" value="<?= e($filters['date_to'] ?? '') ?>"
                               class="w-full px-2.5 py-2 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100">
                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-[#4B5563]">
                    <span class="font-semibold text-[#111827]">Legenda 9 Tahap:</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>Disetujui</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-[#005BB5]"></span>Diproses</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Menunggu Verifikasi</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-red-500"></span>Revisi</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-gray-200"></span>Menunggu</span>
                </div>

                <div class="flex items-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e($monitoringUrl) ?>"
                           class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-[#FAFAFA] transition-colors">
                            Reset Filter
                        </a>
                    <?php endif; ?>
                    <button type="submit"
                            class="inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                        <i class="fa-solid fa-filter mr-1.5 text-[10px]" aria-hidden="true"></i>
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Orders Workflow Table -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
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
                                    <a href="<?= e(route('orders.show', $ord->id)) ?>#production"
                                       class="inline-flex items-center px-3 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors">
                                        Kelola Workflow
                                        <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2 text-[#4B5563]">
                                    <i class="fa-solid fa-clipboard-list text-2xl text-gray-300" aria-hidden="true"></i>
                                    <p class="text-sm font-semibold text-[#111827]">Tidak ada pesanan yang cocok dengan filter saat ini.</p>
                                    <?php if ($hasActiveFilters): ?>
                                        <a href="<?= e($monitoringUrl) ?>" class="text-xs font-bold text-[#005BB5] hover:underline mt-1">
                                            Tampilkan semua pesanan produksi
                                        </a>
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
