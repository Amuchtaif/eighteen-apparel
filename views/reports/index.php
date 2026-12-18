<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Laporan Bulanan & Analisis - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<?php
$selectedPeriodLabel = ($monthNamesFull[$month] ?? '') . ' ' . $year;
?>
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header & Period Filter -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Laporan Bulanan &amp; Analisis</h1>
            <p class="text-sm text-[#4B5563] mt-1">
                Laporan terpisah untuk <strong class="text-[#111827]">Penjualan / Pemesanan</strong> dan <strong class="text-[#111827]">Absensi Karyawan</strong> per bulan maupun rekap tahunan.
            </p>
        </div>

        <!-- Monthly Filter Form -->
        <form action="<?= e(route('reports.index')) ?>" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
            <div class="flex items-center gap-2">
                <label for="report-month" class="sr-only">Bulan</label>
                <select id="report-month" name="month"
                        class="px-3 py-2 bg-white border border-gray-500 rounded-lg text-sm font-semibold text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                    <?php foreach ($monthNamesFull as $mNum => $mLabel): ?>
                        <option value="<?= e($mNum) ?>" <?= $month === $mNum ? 'selected' : '' ?>><?= e($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="report-year" class="sr-only">Tahun</label>
                <select id="report-year" name="year"
                        class="px-3 py-2 bg-white border border-gray-500 rounded-lg text-sm font-mono font-semibold text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                    <?php foreach ($availableYears as $yOpt): ?>
                        <option value="<?= e($yOpt) ?>" <?= $year === $yOpt ? 'selected' : '' ?>><?= e($yOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg transition-colors">
                <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                <span>Tampilkan</span>
            </button>
        </form>
    </div>

    <!-- Separated Report Tabs: Penjualan/Pemesanan vs Absensi Karyawan -->
    <div class="bg-white border border-gray-200 rounded-xl p-1.5 inline-flex flex-wrap gap-1.5" role="tablist" aria-label="Jenis Laporan">
        <a href="<?= e(route('reports.index', ['tab' => 'sales', 'month' => $month, 'year' => $year])) ?>"
           role="tab" aria-selected="<?= $activeTab === 'sales' ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors <?= $activeTab === 'sales' ? 'bg-[#005BB5] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100' ?>">
            <i class="fa-solid fa-cart-shopping text-xs" aria-hidden="true"></i>
            <span>Laporan Penjualan &amp; Pemesanan</span>
        </a>
        <a href="<?= e(route('reports.index', ['tab' => 'attendance', 'month' => $month, 'year' => $year])) ?>"
           role="tab" aria-selected="<?= $activeTab === 'attendance' ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors <?= $activeTab === 'attendance' ? 'bg-[#005BB5] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100' ?>">
            <i class="fa-solid fa-clipboard-user text-xs" aria-hidden="true"></i>
            <span>Laporan Absensi Karyawan</span>
        </a>
    </div>

    <?php if ($activeTab === 'sales'): ?>
        <!-- ================================================================ -->
        <!-- TAB 1: LAPORAN PENJUALAN & PEMESANAN (BULANAN & REKAP TAHUNAN)   -->
        <!-- ================================================================ -->
        <div class="space-y-6">
            <!-- Monthly KPI Strip -->
            <div class="bg-white border border-gray-200 rounded-xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-200 overflow-hidden">
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Pesanan (<?= e($selectedPeriodLabel) ?>)</span>
                    <span class="font-mono text-2xl font-bold text-[#111827] tabular-nums block mt-1.5"><?= e(number_format($monthOrderCount)) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block tabular-nums"><?= e(number_format($monthTotalQty)) ?> pcs total produksi</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Omset Pesanan (<?= e($selectedPeriodLabel) ?>)</span>
                    <span class="font-mono text-xl font-bold text-[#111827] tabular-nums block mt-1.5">Rp <?= e(number_format($monthTotalOmset, 0, ',', '.')) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">Total nilai tagihan bulan ini</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Pembayaran Masuk (<?= e($selectedPeriodLabel) ?>)</span>
                    <span class="font-mono text-xl font-bold text-emerald-700 tabular-nums block mt-1.5">Rp <?= e(number_format($monthPaymentReceived, 0, ',', '.')) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">DP &amp; pelunasan terverifikasi</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Sisa Piutang (<?= e($selectedPeriodLabel) ?>)</span>
                    <span class="font-mono text-xl font-bold tabular-nums block mt-1.5 <?= $monthTotalRemaining > 0 ? 'text-red-700' : 'text-[#111827]' ?>">Rp <?= e(number_format($monthTotalRemaining, 0, ',', '.')) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">Tagihan belum lunas bulan ini</span>
                </div>
            </div>

            <!-- 12-Month Sales Chart & Package Breakdown -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- 12-Month Bar Chart -->
                <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Grafik Pendapatan Bulanan (<?= e($year) ?>)</h2>
                            <p class="text-xs text-[#4B5563] mt-0.5">Klik kolom bulan mana saja untuk melihat rincian pesanan pada bulan tersebut.</p>
                        </div>
                        <span class="font-mono text-xs font-semibold text-[#111827] bg-gray-100 px-2.5 py-1 rounded-md tabular-nums">
                            Total <?= e($year) ?>: Rp <?= e(number_format($yearTotalPayments, 0, ',', '.')) ?>
                        </span>
                    </div>

                    <?php
                        $maxPay = max(1.0, max($monthlyPayments));
                    ?>
                    <div class="flex items-end justify-between h-56 pt-6 pb-2 px-3 bg-[#FAFAFA] rounded-xl border border-gray-200 gap-1">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <?php
                                $val = (float) ($monthlyPayments[$m] ?? 0.0);
                                $pct = ($val / $maxPay) * 100;
                                $isCur = ($m === $month);
                            ?>
                            <a href="<?= e(route('reports.index', ['tab' => 'sales', 'month' => $m, 'year' => $year])) ?>"
                               title="<?= e($monthNamesFull[$m] . ' ' . $year . ': Rp ' . number_format($val, 0, ',', '.')) ?>"
                               class="flex flex-col items-center flex-1 h-full justify-end group focus-visible:rounded">
                                <div class="relative w-full flex justify-center">
                                    <span class="absolute bottom-full mb-1.5 scale-0 transition-transform rounded bg-[#111827] px-2 py-1 text-[10px] text-white group-hover:scale-100 font-mono font-bold whitespace-nowrap z-20 shadow-md">
                                        Rp <?= e(number_format($val, 0, ',', '.')) ?>
                                    </span>
                                </div>
                                <div class="w-full max-w-[30px] rounded-t transition-all duration-200 <?= $isCur ? 'bg-[#005BB5]' : 'bg-[#005BB5]/25 group-hover:bg-[#005BB5]/75' ?>"
                                     style="height: <?= e(max(4, round($pct * 0.88, 1))) ?>%;"></div>
                                <span class="text-[10px] mt-2 <?= $isCur ? 'font-extrabold text-[#005BB5]' : 'font-semibold text-[#4B5563]' ?>"><?= e($monthNamesShort[$m]) ?></span>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Monthly Package Breakdown -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 flex flex-col justify-between space-y-4">
                    <div>
                        <div class="border-b border-gray-200 pb-3 mb-4">
                            <h2 class="text-base font-bold text-[#111827]">Distribusi Paket</h2>
                            <p class="text-xs text-[#4B5563] mt-0.5">Periode <?= e($selectedPeriodLabel) ?></p>
                        </div>
                        <?php if (!empty($packageBreakdown)): ?>
                            <div class="space-y-3">
                                <?php foreach ($packageBreakdown as $pb): ?>
                                    <div class="p-3.5 rounded-lg bg-[#FAFAFA] border border-gray-200">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-[#111827] truncate"><?= e($pb['package_name']) ?></span>
                                            <span class="font-mono text-xs font-bold text-[#005BB5] tabular-nums shrink-0"><?= e((int) $pb['order_count']) ?> order</span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs text-[#4B5563] mt-1.5 tabular-nums">
                                            <span><?= e(number_format((int) $pb['total_qty'])) ?> pcs</span>
                                            <span class="font-mono font-semibold text-[#111827]">Rp <?= e(number_format((float) $pb['total_amount'], 0, ',', '.')) ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-[#4B5563] py-8 text-center">Belum ada pesanan pada <?= e($selectedPeriodLabel) ?>.</p>
                        <?php endif; ?>
                    </div>
                    <div class="pt-3 border-t border-gray-200 flex items-center justify-between text-xs">
                        <span class="text-[#4B5563]">Total Pesanan Tahun <?= e($year) ?></span>
                        <span class="font-mono font-bold text-[#111827] tabular-nums"><?= e(number_format($yearTotalOrders)) ?> order</span>
                    </div>
                </div>
            </div>

            <!-- 12-Month Summary Table -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Rekapitulasi Penjualan &amp; Pemesanan Bulanan (<?= e($year) ?>)</h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Perbandingan jumlah pesanan, kuantitas, omset tagihan, dan pembayaran diterima per bulan.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-[#FAFAFA]">
                            <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                <th class="px-5 py-3">Bulan</th>
                                <th class="px-5 py-3 text-center">Jumlah Pesanan</th>
                                <th class="px-5 py-3 text-center">Total Qty</th>
                                <th class="px-5 py-3 text-right">Omset Tagihan</th>
                                <th class="px-5 py-3 text-right">Pembayaran Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <?php $isCur = ($m === $month); ?>
                                <tr class="<?= $isCur ? 'bg-blue-50/60 font-semibold' : 'hover:bg-[#FAFAFA]' ?> transition-colors">
                                    <td class="px-5 py-3">
                                        <a href="<?= e(route('reports.index', ['tab' => 'sales', 'month' => $m, 'year' => $year])) ?>"
                                           class="inline-flex items-center gap-2 <?= $isCur ? 'text-[#005BB5] font-bold' : 'text-[#111827] hover:text-[#005BB5]' ?>">
                                            <span><?= e($monthNamesFull[$m]) ?></span>
                                            <?php if ($isCur): ?>
                                                <span class="px-1.5 py-0.5 text-[10px] rounded bg-[#005BB5] text-white">Dipilih</span>
                                            <?php endif; ?>
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-center font-mono tabular-nums text-[#111827]"><?= e(number_format($monthlyOrderCounts[$m])) ?></td>
                                    <td class="px-5 py-3 text-center font-mono tabular-nums text-[#4B5563]"><?= e(number_format($monthlyOrderQty[$m])) ?> pcs</td>
                                    <td class="px-5 py-3 text-right font-mono tabular-nums text-[#111827]">Rp <?= e(number_format($monthlyOrderTotals[$m], 0, ',', '.')) ?></td>
                                    <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-emerald-700">Rp <?= e(number_format($monthlyPayments[$m], 0, ',', '.')) ?></td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                        <tfoot class="bg-[#FAFAFA] border-t-2 border-gray-200 font-bold text-[#111827]">
                            <tr>
                                <td class="px-5 py-3">Total Tahun <?= e($year) ?></td>
                                <td class="px-5 py-3 text-center font-mono tabular-nums"><?= e(number_format($yearTotalOrders)) ?></td>
                                <td class="px-5 py-3 text-center font-mono tabular-nums"><?= e(number_format(array_sum($monthlyOrderQty))) ?> pcs</td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums">Rp <?= e(number_format($yearTotalOmset, 0, ',', '.')) ?></td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-emerald-700">Rp <?= e(number_format($yearTotalPayments, 0, ',', '.')) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Selected Month Orders Detail Table -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Daftar Pesanan — <?= e($selectedPeriodLabel) ?></h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Seluruh pesanan yang masuk pada bulan <?= e($selectedPeriodLabel) ?>.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-[#4B5563] tabular-nums"><?= e($monthOrderCount) ?> pesanan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-[#FAFAFA]">
                            <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                <th class="px-5 py-3">No. Pesanan</th>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3">Pelanggan / Tim</th>
                                <th class="px-5 py-3 text-center">Qty</th>
                                <th class="px-5 py-3 text-right">Total Tagihan</th>
                                <th class="px-5 py-3 text-center">Pembayaran</th>
                                <th class="px-5 py-3 text-center">Produksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (!empty($monthOrders)): ?>
                                <?php foreach ($monthOrders as $ord): ?>
                                    <tr class="hover:bg-[#FAFAFA] transition-colors">
                                        <td class="px-5 py-3 font-mono font-bold text-[#005BB5] whitespace-nowrap">
                                            <a href="<?= e(route('orders.show', $ord->id)) ?>" class="hover:underline"><?= e($ord->kode_order) ?></a>
                                        </td>
                                        <td class="px-5 py-3 font-mono text-[#4B5563] whitespace-nowrap"><?= e($ord->tanggal_masuk?->format('d M Y') ?? '-') ?></td>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-[#111827]"><?= e($ord->nama_team ?: '-') ?></div>
                                            <div class="text-[11px] text-[#4B5563]"><?= e($ord->customer->company_name ?? '-') ?></div>
                                        </td>
                                        <td class="px-5 py-3 text-center font-mono tabular-nums text-[#111827]"><?= e(number_format((int) $ord->qty_esti)) ?></td>
                                        <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-[#111827]">Rp <?= e(number_format((float) $ord->total_tagihan, 0, ',', '.')) ?></td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold border <?= $ord->status_pembayaran === 'Lunas' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($ord->status_pembayaran === 'DP' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-red-50 text-red-700 border-red-200') ?>">
                                                <?= e($ord->status_pembayaran) ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-center font-medium text-[#4B5563]"><?= e($ord->status_produksi) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-[#4B5563]">Tidak ada pesanan pada periode <?= e($selectedPeriodLabel) ?>.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- ================================================================ -->
        <!-- TAB 2: LAPORAN ABSENSI KARYAWAN (BULANAN & REKAP TAHUNAN)        -->
        <!-- ================================================================ -->
        <div class="space-y-6">
            <!-- Monthly Attendance KPI Strip -->
            <div class="bg-white border border-gray-200 rounded-xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-200 overflow-hidden">
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Total Kehadiran (<?= e($selectedPeriodLabel) ?>)</span>
                    <span class="font-mono text-2xl font-bold text-[#111827] tabular-nums block mt-1.5"><?= e(number_format($monthAttTotal)) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">Log absensi tercatat</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Hadir Tepat Waktu</span>
                    <span class="font-mono text-2xl font-bold text-emerald-700 tabular-nums block mt-1.5"><?= e(number_format($monthAttOnTime)) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block tabular-nums">Ketepatan <?= e(number_format($monthOnTimeRate, 1)) ?>%</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Terlambat</span>
                    <span class="font-mono text-2xl font-bold tabular-nums block mt-1.5 <?= $monthAttLate > 0 ? 'text-amber-700' : 'text-[#111827]' ?>"><?= e(number_format($monthAttLate)) ?></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">Melewati toleransi shift</span>
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-[#4B5563] block">Rata-Rata Jam Kerja</span>
                    <span class="font-mono text-2xl font-bold text-[#111827] tabular-nums block mt-1.5"><?= e(number_format($monthAvgHours, 1)) ?> <span class="text-sm font-sans font-medium text-[#4B5563]">jam/hari</span></span>
                    <span class="text-xs text-[#4B5563] mt-1 block">Berdasarkan jam masuk–keluar</span>
                </div>
            </div>

            <!-- 12-Month Attendance Trend Chart -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Tren Kehadiran Bulanan (<?= e($year) ?>)</h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Klik kolom bulan untuk membuka rekap absensi karyawan pada bulan tersebut.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-[#111827] bg-gray-100 px-2.5 py-1 rounded-md tabular-nums">
                        Total <?= e($year) ?>: <?= e(number_format(array_sum($monthlyAttTotal))) ?> kehadiran
                    </span>
                </div>

                <?php
                    $maxAtt = max(1, max($monthlyAttTotal));
                ?>
                <div class="flex items-end justify-between h-48 pt-6 pb-2 px-3 bg-[#FAFAFA] rounded-xl border border-gray-200 gap-1">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <?php
                            $cnt = (int) ($monthlyAttTotal[$m] ?? 0);
                            $pct = ($cnt / $maxAtt) * 100;
                            $isCur = ($m === $month);
                        ?>
                        <a href="<?= e(route('reports.index', ['tab' => 'attendance', 'month' => $m, 'year' => $year])) ?>"
                           title="<?= e($monthNamesFull[$m] . ' ' . $year . ': ' . $cnt . ' kehadiran (' . $monthlyAttOnTime[$m] . ' tepat waktu, ' . $monthlyAttLate[$m] . ' terlambat)') ?>"
                           class="flex flex-col items-center flex-1 h-full justify-end group focus-visible:rounded">
                            <div class="relative w-full flex justify-center">
                                <span class="absolute bottom-full mb-1.5 scale-0 transition-transform rounded bg-[#111827] px-2 py-1 text-[10px] text-white group-hover:scale-100 font-mono font-bold whitespace-nowrap z-20 shadow-md">
                                    <?= e($cnt) ?> hadir (<?= e($monthlyAttLate[$m]) ?> telat)
                                </span>
                            </div>
                            <div class="w-full max-w-[30px] rounded-t transition-all duration-200 <?= $isCur ? 'bg-[#005BB5]' : 'bg-emerald-600/30 group-hover:bg-emerald-600/75' ?>"
                                 style="height: <?= e(max(4, round($pct * 0.88, 1))) ?>%;"></div>
                            <span class="text-[10px] mt-2 <?= $isCur ? 'font-extrabold text-[#005BB5]' : 'font-semibold text-[#4B5563]' ?>"><?= e($monthNamesShort[$m]) ?></span>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Per-Employee Monthly Attendance Recap -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Rekap Absensi Per Karyawan — <?= e($selectedPeriodLabel) ?></h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Akumulasi kehadiran, ketepatan waktu, total jam kerja, dan lembur setiap karyawan.</p>
                    </div>
                    <a href="<?= e(route('attendances.index')) ?>" class="text-xs font-semibold text-[#005BB5] hover:underline">
                        Lihat Semua Log GPS &rarr;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-[#FAFAFA]">
                            <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                <th class="px-5 py-3 w-10 text-center">No</th>
                                <th class="px-5 py-3">Kode</th>
                                <th class="px-5 py-3">Karyawan &amp; Jabatan</th>
                                <th class="px-5 py-3">Departemen</th>
                                <th class="px-5 py-3 text-center">Total Hadir</th>
                                <th class="px-5 py-3 text-center">Tepat Waktu</th>
                                <th class="px-5 py-3 text-center">Terlambat</th>
                                <th class="px-5 py-3 text-right">Jam Kerja</th>
                                <th class="px-5 py-3 text-right">Lembur</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (!empty($empRecapRows)): ?>
                                <?php foreach ($empRecapRows as $idx => $emp): ?>
                                    <tr class="hover:bg-[#FAFAFA] transition-colors">
                                        <td class="px-5 py-3 text-center font-mono text-[#4B5563]"><?= e($idx + 1) ?></td>
                                        <td class="px-5 py-3 font-mono font-semibold text-[#111827]"><?= e($emp['employee_code']) ?></td>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-[#111827]"><?= e($emp['user_name'] ?? '-') ?></div>
                                            <div class="text-[11px] text-[#4B5563]"><?= e($emp['position_name'] ?? '-') ?></div>
                                        </td>
                                        <td class="px-5 py-3 text-[#4B5563]"><?= e($emp['department_name'] ?? '-') ?></td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-full font-mono font-bold bg-[#005BB5]/10 text-[#005BB5] tabular-nums">
                                                <?= e($emp['total_days']) ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-center font-mono font-semibold text-emerald-700 tabular-nums"><?= e($emp['ontime_days']) ?></td>
                                        <td class="px-5 py-3 text-center font-mono font-semibold tabular-nums <?= $emp['late_days'] > 0 ? 'text-amber-700' : 'text-[#4B5563]' ?>"><?= e($emp['late_days']) ?></td>
                                        <td class="px-5 py-3 text-right font-mono font-semibold text-[#111827] tabular-nums"><?= e(number_format($emp['work_hours'], 1)) ?> jam</td>
                                        <td class="px-5 py-3 text-right font-mono tabular-nums <?= $emp['overtime_hours'] > 0 ? 'font-bold text-amber-700' : 'text-[#4B5563]' ?>"><?= e(number_format($emp['overtime_hours'], 1)) ?> jam</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="px-5 py-10 text-center text-[#4B5563]">Belum ada data karyawan aktif.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Selected Month Daily Attendance Logs -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Log Absensi Harian — <?= e($selectedPeriodLabel) ?></h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Menampilkan hingga 50 catatan absensi terbaru pada bulan <?= e($selectedPeriodLabel) ?>.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-[#4B5563] tabular-nums"><?= e(count($monthAttLogs)) ?> catatan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-[#FAFAFA]">
                            <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                <th class="px-5 py-3">Karyawan</th>
                                <th class="px-5 py-3">Tanggal &amp; Masuk</th>
                                <th class="px-5 py-3">Keluar</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-center">Validasi GPS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (!empty($monthAttLogs)): ?>
                                <?php foreach ($monthAttLogs as $att): ?>
                                    <tr class="hover:bg-[#FAFAFA] transition-colors">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-[#111827]"><?= e($att->employee->user->name ?? '-') ?></div>
                                            <div class="font-mono text-[11px] text-[#4B5563]"><?= e($att->employee->employee_code ?? '') ?></div>
                                        </td>
                                        <td class="px-5 py-3 font-mono text-[#111827] whitespace-nowrap"><?= e($att->check_in_time ? $att->check_in_time->format('d M Y H:i') : '-') ?></td>
                                        <td class="px-5 py-3 font-mono text-[#4B5563] whitespace-nowrap"><?= e($att->check_out_time ? $att->check_out_time->format('H:i') : 'Belum keluar') ?></td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold <?= $att->attendance_status === 'Hadir' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' ?>">
                                                <?= e($att->attendance_status) ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-center font-mono text-[11px]">
                                            <span class="inline-flex px-2 py-0.5 rounded bg-blue-50 text-[#005BB5] font-semibold">
                                                <?= e(ucfirst((string) ($att->location_validation_status ?? 'valid'))) ?>
                                                <?php if ($att->check_in_distance !== null): ?>
                                                    · <?= e((int) $att->check_in_distance) ?>m
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-[#4B5563]">Belum ada catatan absensi pada periode <?= e($selectedPeriodLabel) ?>.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php \Core\View::endSection(); ?>
