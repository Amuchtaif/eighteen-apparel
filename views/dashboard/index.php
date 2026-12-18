<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Dasbor - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">
                Ahlan, <?= e(auth_user()->name ?? 'Admin') ?>
            </h1>
            <p class="text-sm text-[#4B5563] mt-1">
                Ringkasan operasional produksi, tenggat waktu, dan keuangan bisnis.
            </p>
        </div>
        <div class="font-mono text-xs text-[#4B5563]">
            <?= e(now()->translatedFormat('l, d F Y')) ?>
        </div>
    </div>

    <!-- KPI Strip with Hover-Animated Background Icons -->
    <div class="bg-white border border-gray-200 rounded-xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-200 overflow-hidden">
        <div class="group relative overflow-hidden p-5 hover:bg-[#EFF6FF]/40 transition-colors">
            <i class="fa-solid fa-cart-shopping absolute -bottom-3 -right-2 text-6xl text-[#005BB5]/[0.07] group-hover:text-[#005BB5]/20 group-hover:animate-pulse pointer-events-none select-none transition-colors duration-300" aria-hidden="true"></i>
            <span class="relative z-10 text-xs font-medium text-[#4B5563] block">Pesanan Aktif</span>
            <span class="relative z-10 font-mono text-2xl font-bold text-[#111827] tabular-nums block mt-1.5"><?= e(number_format($activeOrdersCount)) ?></span>
        </div>
        <div class="group relative overflow-hidden p-5 hover:bg-emerald-50/40 transition-colors">
            <i class="fa-solid fa-circle-check absolute -bottom-3 -right-2 text-6xl text-emerald-700/[0.07] group-hover:text-emerald-600/20 group-hover:animate-pulse pointer-events-none select-none transition-colors duration-300" aria-hidden="true"></i>
            <span class="relative z-10 text-xs font-medium text-[#4B5563] block">Pesanan Selesai</span>
            <span class="relative z-10 font-mono text-2xl font-bold text-[#111827] tabular-nums block mt-1.5"><?= e(number_format($completedOrdersCount)) ?></span>
        </div>
        <div class="group relative overflow-hidden p-5 hover:bg-slate-50/70 transition-colors">
            <i class="fa-solid fa-wallet absolute -bottom-3 -right-2 text-6xl text-[#111827]/[0.05] group-hover:text-[#005BB5]/15 group-hover:animate-pulse pointer-events-none select-none transition-colors duration-300" aria-hidden="true"></i>
            <span class="relative z-10 text-xs font-medium text-[#4B5563] block">Total Omset</span>
            <span class="relative z-10 font-mono text-xl font-bold text-[#111827] tabular-nums block mt-1.5">Rp <?= e(number_format($totalOmset, 0, ',', '.')) ?></span>
        </div>
        <div class="group relative overflow-hidden p-5 hover:bg-red-50/30 transition-colors">
            <i class="fa-solid fa-file-invoice-dollar absolute -bottom-3 -right-2 text-6xl text-red-700/[0.06] group-hover:text-red-600/20 group-hover:animate-pulse pointer-events-none select-none transition-colors duration-300" aria-hidden="true"></i>
            <span class="relative z-10 text-xs font-medium text-[#4B5563] block">Total Piutang</span>
            <span class="relative z-10 font-mono text-xl font-bold tabular-nums <?= $totalPiutang > 0 ? 'text-red-700' : 'text-[#111827]' ?> block mt-1.5">Rp <?= e(number_format($totalPiutang, 0, ',', '.')) ?></span>
        </div>
    </div>

    <!-- Status Produksi Matrix with Hover-Animated Background Icons -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#111827]">Status Produksi</h2>
                <p class="text-xs text-[#4B5563] mt-0.5">Distribusi pesanan pada setiap tahapan pengerjaan.</p>
            </div>
            <div class="flex items-center gap-4 shrink-0">
                <?php if (can('production.view')): ?>
                <a href="<?= e(route('production.monitoring')) ?>" class="text-xs font-semibold text-[#005BB5] hover:underline">
                    Monitoring &rarr;
                </a>
                <?php endif; ?>
                <a href="<?= e(route('orders.index')) ?>" class="text-xs font-semibold text-[#4B5563] hover:text-[#111827] hover:underline">
                    Kelola Pesanan &rarr;
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 divide-y sm:divide-y-0 divide-x divide-gray-200">
            <?php
                $stageMeta = [
                    'Antrian'    => ['icon' => 'fa-clock',             'anim' => 'group-hover:animate-pulse',  'color' => 'group-hover:text-slate-600/20'],
                    'Print'      => ['icon' => 'fa-print',             'anim' => 'group-hover:animate-pulse', 'color' => 'group-hover:text-[#005BB5]/20'],
                    'Press'      => ['icon' => 'fa-fire-flame-curved', 'anim' => 'group-hover:animate-pulse',  'color' => 'group-hover:text-purple-600/20'],
                    'Pola'       => ['icon' => 'fa-scissors',          'anim' => 'group-hover:animate-pulse', 'color' => 'group-hover:text-orange-600/20'],
                    'Jahit'      => ['icon' => 'fa-shirt',             'anim' => 'group-hover:animate-pulse',  'color' => 'group-hover:text-amber-600/20'],
                    'Finish'     => ['icon' => 'fa-clipboard-check',   'anim' => 'group-hover:animate-pulse', 'color' => 'group-hover:text-sky-600/20'],
                    'Siap Kirim' => ['icon' => 'fa-truck-fast',        'anim' => 'group-hover:animate-pulse', 'color' => 'group-hover:text-indigo-600/20'],
                    'Selesai'    => ['icon' => 'fa-flag-checkered',    'anim' => 'group-hover:animate-pulse',  'color' => 'group-hover:text-emerald-600/20'],
                ];
            ?>
            <?php foreach ($stageMeta as $status => $meta): ?>
                <?php $cnt = (int) ($productionStatusCounts[$status] ?? 0); ?>
                <div class="group relative overflow-hidden p-4 min-h-[88px] flex flex-col justify-between hover:bg-[#FAFAFA] transition-colors">
                    <i class="fa-solid <?= e($meta['icon']) ?> absolute -bottom-2.5 -right-2 text-5xl text-[#111827]/[0.05] <?= e($meta['color']) ?> <?= e($meta['anim']) ?> pointer-events-none select-none transition-colors duration-300" aria-hidden="true"></i>
                    <span class="relative z-10 text-xs font-medium text-[#4B5563]"><?= e($status) ?></span>
                    <span class="relative z-10 font-mono text-2xl font-bold tabular-nums mt-2 <?= $cnt > 0 ? ($status === 'Selesai' ? 'text-emerald-700' : 'text-[#111827]') : 'text-gray-300' ?>">
                        <?= e(number_format($cnt)) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Deadline Terdekat & Pesanan Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2/3: Deadline Terdekat -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-sm font-bold text-[#111827]">Deadline Terdekat</h2>
                <p class="text-xs text-[#4B5563] mt-0.5">Maksimal 10 pesanan aktif dengan tenggat waktu paling dekat.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                    <thead class="bg-[#FAFAFA]">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-[#4B5563] w-10 text-center">No</th>
                            <th class="px-4 py-3 font-semibold text-[#4B5563]">Nomor Pesanan</th>
                            <th class="px-4 py-3 font-semibold text-[#4B5563]">Nama Tim</th>
                            <th class="px-4 py-3 font-semibold text-[#4B5563]">Deadline</th>
                            <th class="px-4 py-3 font-semibold text-[#4B5563]">Sisa Hari</th>
                            <th class="px-4 py-3 font-semibold text-[#4B5563]">Tahap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-[#111827]">
                        <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($closestDeadlines as $order): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                            <?php
                                $color = $order->deadline_color;
                                $badgeClass = match ($color) {
                                    'red' => 'bg-red-50 text-red-700 border-red-200',
                                    'yellow' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                };
                            ?>
                            <tr class="hover:bg-[#FAFAFA] transition-colors">
                                <td class="px-4 py-3 text-center font-mono text-[#4B5563]"><?= e($loop->iteration) ?></td>
                                <td class="px-4 py-3 font-mono font-semibold text-[#005BB5]">
                                    <a href="<?= e(route('orders.show', $order->id)) ?>" class="hover:underline"><?= e($order->kode_order) ?></a>
                                </td>
                                <td class="px-4 py-3 font-medium"><?= e($order->nama_team ?? '-') ?></td>
                                <td class="px-4 py-3 font-mono text-[#4B5563]"><?= e($order->deadline ? $order->deadline->format('d M Y') : '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border <?= e($badgeClass) ?>">
                                        <?= e($order->sisa_hari_text) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-[#4B5563]">
                                    <?= e($order->status_produksi) ?>
                                </td>
                            </tr>
                        <?php endforeach; if ($__empty_1): ?>
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[#4B5563]">Tidak ada pesanan aktif.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 1/3: Pesanan Terbaru -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-sm font-bold text-[#111827]">Pesanan Terbaru</h2>
                <p class="text-xs text-[#4B5563] mt-0.5">5 pesanan terakhir yang masuk ke sistem.</p>
            </div>

            <div class="divide-y divide-gray-200 flex-1">
                <?php $__empty_2 = true; foreach ($recentOrders as $order): $__empty_2 = false; ?>
                    <div class="px-6 py-3.5 hover:bg-[#FAFAFA] transition-colors flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="<?= e(route('orders.show', $order->id)) ?>" class="text-xs font-mono font-semibold text-[#005BB5] hover:underline block truncate">
                                <?= e($order->kode_order) ?>
                            </a>
                            <span class="text-xs text-[#111827] font-medium block truncate mt-0.5"><?= e($order->customer->company_name ?? '-') ?></span>
                            <span class="text-[11px] text-[#4B5563] block mt-0.5"><?= e($order->tanggal_masuk ? $order->tanggal_masuk->format('d M Y') : '-') ?></span>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="font-mono text-xs font-bold text-[#111827] block">Rp <?= e(number_format($order->total_tagihan, 0, ',', '.')) ?></span>
                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold mt-1 border
                                <?= e($order->status_pembayaran === 'Lunas' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($order->status_pembayaran === 'DP' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-red-50 text-red-700 border-red-200')) ?>">
                                <?= e($order->status_pembayaran) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; if ($__empty_2): ?>
                    <div class="px-6 py-10 text-center text-[#4B5563] text-xs">Belum ada data pesanan terbaru.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php \Core\View::endSection(); ?>
