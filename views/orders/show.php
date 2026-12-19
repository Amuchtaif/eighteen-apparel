<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', "Ruang Kerja Pesanan {$order->kode_order} - Eighteen ERP"); ?>

<?php \Core\View::section('content'); ?>
<?php
    $canEditOrder = can('orders.edit');
    $canViewFinancials = can_any(['payments.view', 'payments.manage', 'orders.create', 'orders.edit']);
    $canEditPlayers = can_any(['orders.edit', 'order_items.edit']);
    $canUploadDesign = can_any(['orders.edit', 'production_design.submit']);
    $defaultTab = (!can('orders.edit') && can('production.view')) ? 'production' : 'overview';
    $allowedTabsJs = $canViewFinancials
        ? "['overview','players','designs','production','financials']"
        : "['overview','players','designs','production']";
?>
<div class="space-y-8"
     x-data="{
         allowedTabs: <?= $allowedTabsJs ?>,
         defaultTab: '<?= e($defaultTab) ?>',
         activeTab: (window.location.hash && <?= $allowedTabsJs ?>.includes(window.location.hash.substring(1))) ? window.location.hash.substring(1) : '<?= e($defaultTab) ?>',
         lightboxOpen: false,
         lightboxImg: '',
         setTab(tab) {
             if (!this.allowedTabs.includes(tab)) return;
             this.activeTab = tab;
             window.location.hash = tab;
         }
     }"
     x-init="window.addEventListener('hashchange', () => { const h = window.location.hash ? window.location.hash.substring(1) : ''; activeTab = allowedTabs.includes(h) ? h : defaultTab; })">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-3">
            <a href="<?= e(route('orders.index')) ?>" class="text-[#4B5563] hover:text-[#111827] transition-colors" aria-label="Kembali ke daftar pesanan">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Ruang Kerja Pesanan</h1>
                <p class="text-sm text-[#4B5563] mt-1">Ruang kerja pesanan aktif untuk <span class="font-mono font-bold text-[#005BB5]"><?= e($order->kode_order) ?></span>.</p>
            </div>
        </div>
        <?php if ($canEditOrder): ?>
            <div class="flex items-center space-x-3">
                <a href="<?= e(route('orders.index', ['edit' => $order->id])) ?>" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-gray-200 rounded-lg shadow-sm hover:bg-[#FAFAFA] transition-colors">
                    Ubah Detail Umum
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Tabs Navigation -->
    <div class="border-b border-gray-200 overflow-x-auto no-scrollbar">
        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
            <button @click="setTab('overview')" 
                :class="activeTab === 'overview' ? 'border-[#005BB5] text-[#005BB5]' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" 
                class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm cursor-pointer transition-colors focus:outline-none">
                Ringkasan
            </button>
            <button @click="setTab('players')" 
                :class="activeTab === 'players' ? 'border-[#005BB5] text-[#005BB5]' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" 
                class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm cursor-pointer transition-colors focus:outline-none">
                Daftar Pemain
            </button>
            <button @click="setTab('designs')" 
                :class="activeTab === 'designs' ? 'border-[#005BB5] text-[#005BB5]' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" 
                class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm cursor-pointer transition-colors focus:outline-none">
                Berkas Desain
            </button>
            <button @click="setTab('production')" 
                :class="activeTab === 'production' ? 'border-[#005BB5] text-[#005BB5]' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" 
                class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm cursor-pointer transition-colors focus:outline-none">
                Progres Produksi
            </button>
            <?php if ($canViewFinancials): ?>
                <button @click="setTab('financials')" 
                    :class="activeTab === 'financials' ? 'border-[#005BB5] text-[#005BB5]' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" 
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm cursor-pointer transition-colors focus:outline-none">
                    Faktur & Pembayaran
                </button>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Tabs Content -->
    <div>
        <!-- TAB: OVERVIEW -->
        <div x-show="activeTab === 'overview'" class="space-y-8"<?= $defaultTab !== 'overview' ? ' style="display: none;"' : '' ?>>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Metadata details -->
                <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
                    <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Detail Pesanan</h2>
                    
                    <div class="grid grid-cols-2 gap-6 text-sm">
                        <div>
                            <span class="text-[#4B5563] block">Tanggal Pesanan</span>
                            <span class="font-semibold text-slate-800"><?= e($order->tanggal_masuk?->format('d M Y') ?? '-') ?></span>
                        </div>
                        <div>
                            <span class="text-[#4B5563] block">Tenggat Waktu Produksi</span>
                            <span class="font-semibold text-slate-800"><?= e($order->deadline?->format('d M Y') ?? '-') ?></span>
                        </div>
                        <div>
                            <span class="text-[#4B5563] block">Status Produksi Saat Ini</span>
                            <?php
                                $prodBadgeColor = match ($order->status_produksi) {
                                    'Antrian', 'Input Pesanan' => 'bg-gray-100 text-gray-800 border-gray-200',
                                    'Desain' => 'bg-sky-50 text-sky-800 border-sky-200',
                                    'Layouting dan Verifikasi Data' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                    'Print', 'Print Sublime' => 'bg-blue-50 text-blue-800 border-blue-200',
                                    'Press' => 'bg-purple-50 text-purple-800 border-purple-200',
                                    'Pola' => 'bg-orange-50 text-orange-800 border-orange-200',
                                    'Jahit' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                                    'Finish', 'Finishing dan QC' => 'bg-green-50 text-green-800 border-green-200',
                                    'Siap Kirim', 'Pengiriman atau Pickup' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'Selesai' => 'bg-teal-50 text-teal-800 border-teal-200',
                                    'Dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                    default => 'bg-gray-100 text-gray-800 border-gray-200'
                                };
                            ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border mt-1 <?= e($prodBadgeColor) ?>">
                                <?= e($order->status_produksi) ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-[#4B5563] block">Status Pembayaran</span>
                            <?php
                                $paymentBadgeClass = match ($order->status_pembayaran) {
                                    'Lunas' => 'bg-green-50 text-green-700 border-green-200',
                                    'DP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'Belum DP' => 'bg-red-50 text-red-700 border-red-200',
                                    default => 'bg-gray-50 text-gray-700 border-gray-200'
                                };
                            ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border mt-1 <?= e($paymentBadgeClass) ?>">
                                <?= e($order->status_pembayaran) ?>
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2 text-sm pt-4 border-t border-gray-200">
                        <span class="text-[#4B5563] block">Catatan Umum Pesanan</span>
                        <p class="text-slate-700 bg-slate-50 p-4 rounded-lg border border-slate-100 italic">
                            <?= e($order->catatan ?? 'Tidak ada catatan kustom yang diberikan untuk pesanan ini.') ?>
                        </p>
                    </div>
                </div>

                <!-- Customer info card -->
                <?php
                    $customerSnapshot = null;
                    $rawCustomerSnapshot = $order->getRawAttribute('customer_snapshot');
                    if (is_string($rawCustomerSnapshot) && $rawCustomerSnapshot !== '') {
                        $decodedSnap = json_decode($rawCustomerSnapshot, true);
                        if (is_array($decodedSnap)) {
                            $customerSnapshot = $decodedSnap;
                        }
                    } elseif (is_array($rawCustomerSnapshot)) {
                        $customerSnapshot = $rawCustomerSnapshot;
                    }
                ?>
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Profil Klien</h2>
                    <?php if ($order->customer): ?>
                        <div class="space-y-3 text-sm">
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Perusahaan</span>
                                <span class="font-bold text-[#111827]"><?= e($order->customer->company_name) ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Narahubung</span>
                                <span class="font-medium text-slate-800"><?= e($order->customer->contact_person) ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Telepon</span>
                                <span class="font-medium text-slate-800"><?= e($order->customer->phone) ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Email</span>
                                <span class="font-medium text-slate-800"><?= e($order->customer->email) ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Alamat</span>
                                <span class="font-medium text-slate-800 block leading-snug"><?= e($order->customer->address) ?><?= $order->customer->city ? ', ' . e($order->customer->city) : '' ?></span>
                            </div>
                        </div>
                    <?php elseif ($customerSnapshot): ?>
                        <div class="space-y-3 text-sm">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-[#4B5563]">Snapshot Historis</span>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Perusahaan</span>
                                <span class="font-bold text-[#111827]"><?= e($customerSnapshot['company_name'] ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Narahubung</span>
                                <span class="font-medium text-slate-800"><?= e($customerSnapshot['contact_person'] ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Telepon</span>
                                <span class="font-medium text-slate-800"><?= e($customerSnapshot['phone'] ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Email</span>
                                <span class="font-medium text-slate-800"><?= e($customerSnapshot['email'] ?? '-') ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Alamat</span>
                                <span class="font-medium text-slate-800 block leading-snug"><?= e($customerSnapshot['address'] ?? '-') ?><?= !empty($customerSnapshot['city']) ? ', ' . e($customerSnapshot['city']) : '' ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <span class="text-slate-400">Profil pelanggan hilang.</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php
                $orderItems = method_exists($order, 'items')
                    ? $order->items()
                    : \App\Models\OrderItem::where('order_id', $order->id);
                $subtotalItems = (float) ($order->subtotal_items ?? 0);
                if ($subtotalItems <= 0 && !empty($orderItems)) {
                    foreach ($orderItems as $it) {
                        $subtotalItems += (float) ($it->subtotal ?? 0);
                    }
                }
                $discountAmount = (float) ($order->discount_amount ?? 0);
                $additionalFee = (float) ($order->additional_fee ?? 0);
                $showFinancialBreakdown = !empty($orderItems) || $subtotalItems > 0 || $discountAmount > 0 || $additionalFee > 0;
            ?>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
                <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Detail Produksi &amp; Biaya</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 text-sm">
                    <div>
                        <span class="text-[#4B5563] block font-bold uppercase tracking-wider text-xs">Paket Prioritas</span>
                        <span class="font-bold text-slate-800 text-base mt-1 block"><?= e($order->package->name ?? '-') ?></span>
                    </div>
                    <div>
                        <span class="text-[#4B5563] block font-bold uppercase tracking-wider text-xs">Bahan Kain</span>
                        <span class="font-semibold text-slate-800 text-base mt-1 block"><?= e($order->bahan ?? '-') ?></span>
                    </div>
                    <div>
                        <span class="text-[#4B5563] block font-bold uppercase tracking-wider text-xs">Qty</span>
                        <span class="font-semibold text-slate-800 text-base mt-1 block font-mono tabular-nums"><?= e(number_format($order->qty_esti)) ?> pcs</span>
                    </div>
                </div>

                <?php if (!empty($orderItems)): ?>
                    <!-- Rincian Item & Ukuran Snapshot -->
                    <div class="pt-4 border-t border-gray-200 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <h3 class="text-sm font-bold text-[#111827]">Rincian Item &amp; Ukuran (Snapshot Harga Historis)</h3>
                            <span class="text-xs text-[#4B5563] font-mono tabular-nums"><?= e(count($orderItems)) ?> baris varian</span>
                        </div>
                        <div class="overflow-x-auto border border-gray-200 rounded-xl">
                            <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                                <thead class="bg-[#FAFAFA]">
                                    <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                        <th class="px-4 py-3">Paket &amp; Print</th>
                                        <th class="px-4 py-3">Bahan &amp; Spesifikasi</th>
                                        <th class="px-4 py-3">Rincian Ukuran</th>
                                        <th class="px-4 py-3 text-right">Harga / pcs</th>
                                        <th class="px-4 py-3 text-center">Qty</th>
                                        <th class="px-4 py-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <?php foreach ($orderItems as $item): ?>
                                        <?php
                                            $itemSizes = $item->sizes();
                                            $printLabel = match (strtolower((string) $item->print_type)) {
                                                'half_print', 'half print' => 'Half Print',
                                                'full_print', 'full print' => 'Full Print',
                                                default => ucwords(str_replace('_', ' ', (string) $item->print_type)),
                                            };
                                            $matTypeLabel = match (strtolower((string) $item->material_type)) {
                                                'type_a', 'tipe_a', 'a' => 'Tipe A',
                                                'type_b', 'tipe_b', 'b' => 'Tipe B',
                                                default => strtoupper(str_replace('_', ' ', (string) $item->material_type)),
                                            };
                                            $logoLabel = match (strtolower((string) $item->logo_type)) {
                                                'logo_bordir', 'bordir' => 'Logo Bordir',
                                                'logo_rubber', 'rubber' => 'Logo Rubber',
                                                'logo_none', 'none', '' => null,
                                                default => ucwords(str_replace('_', ' ', (string) $item->logo_type)),
                                            };
                                            $collarLabel = match (strtolower((string) ($item->collar_type ?? 'none'))) {
                                                'collar_wangky_bahan', 'wangky_bahan' => 'Wangky Bahan',
                                                'collar_wangky_rib', 'wangky_rib' => 'Wangky Rib',
                                                'collar_wangky_rajut', 'wangky_rajut' => 'Wangky Rajut',
                                                'collar_none', 'none', '' => null,
                                                default => ucwords(str_replace('_', ' ', (string) $item->collar_type)),
                                            };
                                        ?>
                                        <tr class="hover:bg-[#FAFAFA] align-top">
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded font-bold text-[11px] border <?= strtolower((string) $item->package_code) === 'gold' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-[#111827] border-slate-200' ?>">
                                                    <?= e($item->package_name) ?>
                                                </span>
                                                <div class="text-[#111827] font-semibold mt-1"><?= e($printLabel) ?></div>
                                            </td>
                                            <td class="px-4 py-3 space-y-1">
                                                <div class="font-semibold text-[#111827]">
                                                    <?= e($item->material_name) ?>
                                                    <span class="text-[#4B5563] font-normal">(<?= e($matTypeLabel) ?>)</span>
                                                </div>
                                                <div class="flex flex-wrap gap-1">
                                                    <?php if ($logoLabel): ?>
                                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-[#005BB5] border border-blue-100 text-[10px] font-semibold"><?= e($logoLabel) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($collarLabel): ?>
                                                        <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-100 text-[10px] font-semibold">Kerah: <?= e($collarLabel) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($item->has_button): ?>
                                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-100 text-[10px] font-semibold">+ Kancing</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($item->pattern_process)): ?>
                                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">Pola: <?= e(ucfirst((string) $item->pattern_process)) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($item->spec_notes)): ?>
                                                    <p class="text-[11px] text-[#4B5563] italic"><?= e($item->spec_notes) ?></p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php if (!empty($itemSizes)): ?>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <?php foreach ($itemSizes as $sz): ?>
                                                            <?php if ((int) $sz['quantity'] > 0): ?>
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-[#FAFAFA] border border-gray-200 font-mono tabular-nums text-[11px] font-semibold text-[#111827]">
                                                                    <?= e($sz['size_label']) ?>: <?= e((int) $sz['quantity']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-[#4B5563]">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap font-mono tabular-nums">
                                                <div class="font-bold text-[#111827]">Rp <?= e(number_format((float) $item->unit_price, 0, ',', '.')) ?></div>
                                                <div class="text-[10px] text-[#4B5563] mt-0.5 space-y-0.5">
                                                    <div>Dasar: Rp <?= e(number_format((float) $item->base_price, 0, ',', '.')) ?></div>
                                                    <?php if ((float) $item->material_fee > 0): ?>
                                                        <div>+Bahan: Rp <?= e(number_format((float) $item->material_fee, 0, ',', '.')) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ((float) $item->logo_fee > 0): ?>
                                                        <div>+Logo: Rp <?= e(number_format((float) $item->logo_fee, 0, ',', '.')) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ((float) $item->collar_fee > 0): ?>
                                                        <div>+Kerah: Rp <?= e(number_format((float) $item->collar_fee, 0, ',', '.')) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ((float) $item->button_fee > 0): ?>
                                                        <div>+Kancing: Rp <?= e(number_format((float) $item->button_fee, 0, ',', '.')) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-center font-mono tabular-nums font-bold text-[#111827] whitespace-nowrap">
                                                <?= e(number_format((int) $item->quantity)) ?> pcs
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono tabular-nums font-bold text-[#111827] whitespace-nowrap">
                                                Rp <?= e(number_format((float) $item->subtotal, 0, ',', '.')) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Financial totals -->
                <div class="flex justify-end pt-6 border-t border-gray-200">
                    <div class="w-full sm:w-96 space-y-2.5 text-sm">
                        <?php if ($showFinancialBreakdown): ?>
                            <div class="flex items-center justify-between text-[#4B5563]">
                                <span>Subtotal Item</span>
                                <span class="font-mono tabular-nums font-medium text-[#111827]">Rp <?= e(number_format($subtotalItems, 0, ',', '.')) ?></span>
                            </div>
                            <div class="flex items-center justify-between text-[#4B5563]">
                                <span>Diskon</span>
                                <span class="font-mono tabular-nums font-medium <?= $discountAmount > 0 ? 'text-emerald-700' : 'text-[#4B5563]' ?>">
                                    <?= $discountAmount > 0 ? '- ' : '' ?>Rp <?= e(number_format($discountAmount, 0, ',', '.')) ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[#4B5563]">
                                <span>Biaya Tambahan</span>
                                <span class="font-mono tabular-nums font-medium text-[#111827]">
                                    <?= $additionalFee > 0 ? '+ ' : '' ?>Rp <?= e(number_format($additionalFee, 0, ',', '.')) ?>
                                </span>
                            </div>
                            <div class="border-t border-gray-200 my-1"></div>
                        <?php endif; ?>
                        <div class="flex items-center justify-between text-[#4B5563]">
                            <span class="font-semibold text-[#111827]">Total Tagihan</span>
                            <span class="font-mono tabular-nums font-bold text-[#111827]">Rp <?= e(number_format($order->total_tagihan, 0, ',', '.')) ?></span>
                        </div>
                        <div class="flex items-center justify-between text-[#4B5563]">
                            <span>DP / Uang Muka</span>
                            <span class="font-mono tabular-nums font-medium text-slate-800">Rp <?= e(number_format($order->dp, 0, ',', '.')) ?></span>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-200 pt-3 text-base">
                            <span class="font-bold text-[#111827]">Sisa Tagihan</span>
                            <span class="font-mono tabular-nums font-black <?= (float) $order->sisa_tagihan > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">Rp <?= e(number_format($order->sisa_tagihan, 0, ',', '.')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: PLAYER LIST -->
        <div x-show="activeTab === 'players'" class="space-y-8" style="display: none;">
            <div>
                <h2 class="text-base font-bold text-[#111827]">Log Personalisasi Jersey</h2>
                <p class="text-sm text-[#4B5563] mt-1">Konfigurasikan nama, nomor, dan spesifikasi ukuran pemain untuk jalur produksi jersey.</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4 shadow-sm" x-data="playerRepeater(<?= e(json_encode($order->players)) ?>)">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Daftar Pemain (<?= e($order->nama_team ?? '-') ?>)</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Jumlah dikonfigurasi: <span class="font-mono tabular-nums" x-text="players.length"></span> dari <span class="font-mono tabular-nums"><?= e($order->qty_esti) ?></span> unit estimasi</p>
                    </div>
                    <?php if ($canEditPlayers): ?>
                        <button type="button" @click="addPlayerRow()" class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-[#005BB5] bg-[#005BB5]/10 rounded-lg hover:bg-[#005BB5]/20 transition-colors cursor-pointer">
                            + Tambah Baris Pemain
                        </button>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-[#4B5563] border border-gray-200">
                            <i class="fa-regular fa-eye mr-1.5 text-[11px]" aria-hidden="true"></i>
                            Mode Hanya Lihat
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($canEditPlayers): ?>
                    <form action="<?= e(route('orders.update-players', $order->id)) ?>#players" method="POST" class="space-y-4">
                        <?= csrf_field() ?>
                <?php else: ?>
                    <div class="space-y-4">
                <?php endif; ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                            <thead class="bg-[#FAFAFA]">
                                <tr class="text-[#4B5563] uppercase tracking-wider font-semibold">
                                    <th class="px-4 py-2.5">Nama Pemain</th>
                                    <th class="px-4 py-2.5 w-32">Nomor</th>
                                    <th class="px-4 py-2.5 w-40">Ukuran</th>
                                    <th class="px-4 py-2.5">Catatan Baris</th>
                                    <?php if ($canEditPlayers): ?>
                                        <th class="px-4 py-2.5 text-right w-20">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <template x-for="(p, index) in players" :key="index">
                                    <tr class="hover:bg-[#FAFAFA] transition-colors">
                                        <td class="px-4 py-2">
                                            <input type="text" :name="`players[${index}][player_name]`" x-model="p.player_name" required placeholder="e.g. A. GIBRAN"
                                                <?= !$canEditPlayers ? 'disabled' : '' ?>
                                                class="w-full px-3 py-1.5 bg-white border border-gray-500 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#005BB5] disabled:bg-[#FAFAFA] disabled:text-[#4B5563] disabled:border-gray-200 disabled:cursor-not-allowed">
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="text" :name="`players[${index}][player_number]`" x-model="p.player_number" placeholder="e.g. 10"
                                                <?= !$canEditPlayers ? 'disabled' : '' ?>
                                                class="w-full px-3 py-1.5 bg-white border border-gray-500 rounded-lg text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[#005BB5] disabled:bg-[#FAFAFA] disabled:text-[#4B5563] disabled:border-gray-200 disabled:cursor-not-allowed">
                                        </td>
                                        <td class="px-4 py-2">
                                            <select :name="`players[${index}][size]`" x-model="p.size" required
                                                <?= !$canEditPlayers ? 'disabled' : '' ?>
                                                class="w-full px-3 py-1.5 bg-white border border-gray-500 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#005BB5] disabled:bg-[#FAFAFA] disabled:text-[#4B5563] disabled:border-gray-200 disabled:cursor-not-allowed">
                                                <option value="S">S</option>
                                                <option value="M">M</option>
                                                <option value="L">L</option>
                                                <option value="XL">XL</option>
                                                <option value="XXL">XXL</option>
                                                <option value="XXXL">XXXL</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="text" :name="`players[${index}][notes]`" x-model="p.notes" placeholder="e.g. Long sleeves..."
                                                <?= !$canEditPlayers ? 'disabled' : '' ?>
                                                class="w-full px-3 py-1.5 bg-white border border-gray-500 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#005BB5] disabled:bg-[#FAFAFA] disabled:text-[#4B5563] disabled:border-gray-200 disabled:cursor-not-allowed">
                                        </td>
                                        <?php if ($canEditPlayers): ?>
                                            <td class="px-4 py-2 text-right">
                                                <button type="button" @click="removePlayerRow(index)" class="text-xs font-semibold text-red-600 hover:text-red-800 transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                </template>
                                <tr x-show="players.length === 0">
                                    <td colspan="<?= $canEditPlayers ? '5' : '4' ?>" class="px-4 py-8 text-center text-slate-400">
                                        Belum ada spesifikasi pemain yang dikonfigurasi.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($canEditPlayers): ?>
                        <div class="flex justify-end pt-3 border-t border-gray-200">
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                                Perbarui Spesifikasi Pemain
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: DESIGN FILES -->
        <div x-show="activeTab === 'designs'" class="space-y-8" style="display: none;">
            <div>
                <h2 class="text-base font-bold text-[#111827]">Versi Desain & Cetak Biru</h2>
                <p class="text-sm text-[#4B5563] mt-1">Kelola maket, templat pencetakan, dan pelacakan versi.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <?php if ($canUploadDesign): ?>
                    <!-- Upload form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm space-y-4">
                            <h3 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-2">Unggah Iterasi Maket</h3>
                            <form action="<?= e(route('orders.upload-design', $order->id)) ?>#designs" method="POST" enctype="multipart/form-data" class="space-y-4">
                                <?= csrf_field() ?>
                                <?php \Core\View::includePartial('partials.premium-upload', [
                                    'id'       => 'design_file',
                                    'name'     => 'design_file',
                                    'label'    => 'Berkas Desain / Maket',
                                    'hint'     => 'Format JPG, PNG, PDF · Maksimal 10 MB',
                                    'accept'   => '.jpg,.jpeg,.png,.pdf',
                                    'required' => true,
                                    'maxMb'    => 10,
                                    'compact'  => false,
                                ]); ?>
                                <div class="space-y-2">
                                    <label for="file_name" class="block text-sm font-semibold text-[#111827]">Label / Judul Cetak Biru</label>
                                    <input type="text" name="file_name" id="file_name" required placeholder="e.g. Front Mockup V1" 
                                        class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent">
                                </div>
                                <div class="space-y-2">
                                    <label for="design_notes" class="block text-sm font-semibold text-[#111827]">Catatan Unggah</label>
                                    <textarea name="notes" id="design_notes" rows="3" placeholder="Komentar opsional mengenai peningkatan desain..." 
                                        class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent"></textarea>
                                </div>
                                <button type="submit" class="w-full py-2.5 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg shadow-sm transition-colors cursor-pointer">
                                    Unggah Berkas
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- File listing -->
                <div class="<?= $canUploadDesign ? 'lg:col-span-2' : 'lg:col-span-3' ?> space-y-4">
                    <h3 class="text-base font-bold text-[#111827]">Riwayat Versi</h3>
                    <div class="grid grid-cols-1 <?= $canUploadDesign ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3' ?> gap-4">
                        <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($order->designFiles as $file): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm flex flex-col justify-between space-y-4">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold px-2 py-0.5 rounded bg-blue-50 text-[#005BB5] border border-blue-200">V<?= e($file->version) ?></span>
                                        <span class="text-[11px] text-[#4B5563] font-mono"><?= e($file->created_at?->format('d M Y H:i') ?? '-') ?></span>
                                    </div>
                                    <h4 class="text-sm font-bold text-[#111827] truncate" title="<?= e($file->file_name) ?>"><?= e($file->file_name) ?></h4>
                                    <p class="text-xs text-[#4B5563] line-clamp-2"><?= e($file->notes ?? 'Tidak ada catatan.') ?></p>
                                    <p class="text-[10px] text-slate-400 pt-1">Oleh: <?= e($file->uploader->name ?? 'Sistem') ?></p>
                                </div>
                                
                                <?php
                                    $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                                    $isImg = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                    $isPdf = ($extension === 'pdf');
                                    $filePublicUrl = asset('storage/' . $file->file_path);
                                ?>
                                <div class="flex gap-2">
                                    <?php if ($isImg || $isPdf): ?>
                                        <button type="button"
                                            @click="$dispatch('app:preview-file', { url: '<?= e($filePublicUrl) ?>', name: <?= e(json_encode((string) $file->file_name, JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($extension)) ?>', isImage: <?= $isImg ? 'true' : 'false' ?>, isPdf: <?= $isPdf ? 'true' : 'false' ?> })"
                                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 text-xs font-bold text-[#111827] bg-slate-100 rounded-lg hover:bg-slate-200 transition-colors cursor-pointer">
                                            <i class="fa-solid <?= $isPdf ? 'fa-file-pdf text-red-600' : 'fa-eye text-[#005BB5]' ?> text-[11px]" aria-hidden="true"></i>
                                            Pratinjau
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= e($filePublicUrl) ?>" target="_blank" download 
                                        class="<?= e(($isImg || $isPdf) ? 'flex-1' : 'w-full') ?> inline-flex items-center justify-center py-2 text-xs font-bold text-[#005BB5] bg-[#005BB5]/10 rounded-lg hover:bg-[#005BB5]/20 transition-colors">
                                        <svg class="mr-1.5 h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Unduh
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; if ($__empty_1): ?>
                            <div class="<?= $canUploadDesign ? 'sm:col-span-2' : 'sm:col-span-2 lg:col-span-3' ?> text-center text-slate-400 py-12 bg-white rounded-xl border border-gray-200">
                                Belum ada berkas maket yang diunggah.
                              </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Client Attachments Section -->
            <div class="border-t border-gray-200 pt-8 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-[#111827]">Berkas Lampiran Pemesanan Klien</h3>
                    <p class="text-xs text-[#4B5563] mt-0.5">Berkas yang diunggah oleh klien saat melakukan pemesanan melalui landing page.</p>
                </div>

                <?php if (!empty($order->attachments)): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                        <?php $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($order->attachments as $attachment): $loop->iteration++; $loop->index++; ?>
                            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm flex flex-col justify-between space-y-4">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 border border-indigo-200 uppercase">
                                            <?= e(str_replace('_', ' ', $attachment->file_type)) ?>
                                        </span>
                                        <span class="text-[10px] text-[#4B5563] font-mono"><?= e($attachment->created_at?->format('d M Y') ?? '-') ?></span>
                                    </div>
                                    
                                    <?php
                                        $extension = strtolower(pathinfo($attachment->file_name, PATHINFO_EXTENSION));
                                        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                                        $isPdf = ($extension === 'pdf');
                                        $attPublicUrl = asset('storage/' . $attachment->file_path);
                                    ?>

                                    <?php if ($isImage): ?>
                                        <div @click="$dispatch('app:preview-file', { url: '<?= e($attPublicUrl) ?>', name: <?= e(json_encode((string) $attachment->file_name, JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($extension)) ?>', isImage: true, isPdf: false })"
                                             class="aspect-video w-full rounded-lg overflow-hidden border border-slate-100 bg-slate-50 flex items-center justify-center cursor-pointer">
                                            <img src="<?= e($attPublicUrl) ?>" alt="<?= e($attachment->file_name) ?>" class="object-cover w-full h-full hover:scale-105 transition-transform duration-300">
                                        </div>
                                    <?php else: ?>
                                        <div @click="$dispatch('app:preview-file', { url: '<?= e($attPublicUrl) ?>', name: <?= e(json_encode((string) $attachment->file_name, JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($extension)) ?>', isImage: false, isPdf: <?= $isPdf ? 'true' : 'false' ?> })"
                                             class="aspect-video w-full rounded-lg border border-slate-100 bg-slate-50 flex flex-col items-center justify-center text-slate-400 cursor-pointer hover:border-[#005BB5]/40 transition-colors">
                                            <i class="fa-solid <?= $isPdf ? 'fa-file-pdf text-red-500' : 'fa-file-lines text-[#005BB5]' ?> text-2xl mb-1"></i>
                                            <span class="text-[9px] font-bold uppercase font-mono text-[#111827]"><?= e($extension) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <h4 class="text-xs font-bold text-[#111827] truncate" title="<?= e($attachment->file_name) ?>"><?= e($attachment->file_name) ?></h4>
                                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                                        <span>Ukuran: <?= e(number_format($attachment->file_size / 1024, 1)) ?> KB</span>
                                    </div>
                                </div>

                                <div class="flex gap-2">
                                    <button type="button"
                                            @click="$dispatch('app:preview-file', { url: '<?= e($attPublicUrl) ?>', name: <?= e(json_encode((string) $attachment->file_name, JSON_UNESCAPED_UNICODE)) ?>, ext: '<?= e(strtoupper($extension)) ?>', isImage: <?= $isImage ? 'true' : 'false' ?>, isPdf: <?= $isPdf ? 'true' : 'false' ?> })"
                                            class="flex-1 inline-flex items-center justify-center gap-1 py-2 text-xs font-bold text-[#111827] bg-slate-100 rounded-lg hover:bg-slate-200 transition-colors cursor-pointer">
                                        <i class="fa-solid fa-eye text-[10px] text-[#005BB5]" aria-hidden="true"></i>
                                        Pratinjau
                                    </button>
                                    <a href="<?= e($attPublicUrl) ?>" download
                                       class="flex-1 inline-flex items-center justify-center py-2 text-xs font-bold text-[#005BB5] bg-[#005BB5]/10 rounded-lg hover:bg-[#005BB5]/20 transition-colors">
                                        Unduh
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-slate-400 py-8 bg-slate-50 rounded-xl border border-gray-200 text-xs">
                        Tidak ada berkas lampiran yang diunggah oleh klien untuk pesanan ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: PRODUCTION PROGRESS -->
        <div x-show="activeTab === 'production'" class="space-y-8"<?= $defaultTab !== 'production' ? ' style="display: none;"' : '' ?>>
            <?php \Core\View::includePartial('orders.partials.workflow-tab', ['order' => $order]); ?>
        </div>

        <?php if ($canViewFinancials): ?>
        <!-- TAB: INVOICES & PAYMENTS -->
        <div x-show="activeTab === 'financials'" class="space-y-8" style="display: none;">
            <div>
                <h2 class="text-base font-bold text-[#111827]">Buku Besar Faktur & Pembayaran Masuk</h2>
                <p class="text-sm text-[#4B5563] mt-1">Lacak pembayaran yang diterima, saldo utang yang tertunda, dan catatan penagihan.</p>
            </div>

            <div class="space-y-6 max-w-7xl mx-auto">
                <?php $__empty_3 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($order->invoices as $invoice): $__empty_3 = false; $loop->iteration++; $loop->index++; ?>
                    <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-200 pb-3">
                            <div>
                                <h3 class="text-base font-bold text-[#111827]">Faktur #<?= e($invoice->invoice_number) ?></h3>
                                <p class="text-xs text-[#4B5563] mt-0.5">Dibuat pada: <?= e($invoice->created_at?->format('d M Y') ?? '-') ?></p>
                            </div>
                            <div>
                                <?php
                                    $invStatusColor = match ($invoice->status) {
                                        'unpaid' => 'bg-red-50 text-red-800 border-red-200',
                                        'partially_paid' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'paid' => 'bg-green-50 text-green-800 border-green-200',
                                        default => 'bg-gray-100 text-gray-800 border-gray-200'
                                    };
                                ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border <?= e($invStatusColor) ?>">
                                    <?= e($invoice->status === 'paid' ? 'Lunas' : ($invoice->status === 'unpaid' ? 'Belum Lunas' : ($invoice->status === 'partially_paid' ? 'Dibayar Sebagian' : 'Dibatalkan'))) ?>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-sm bg-slate-50 p-4 rounded-lg border border-slate-100">
                            <div>
                                <span class="text-xs text-[#4B5563] block font-bold uppercase tracking-wider text-[10px]">Total Penagihan</span>
                                <span class="font-bold text-slate-800 text-base mt-1 block">Rp <?= e(number_format($invoice->total_amount, 0, ',', '.')) ?></span>
                            </div>
                            <div>
                                <span class="text-xs text-[#4B5563] block font-bold uppercase tracking-wider text-[10px]">Jumlah Dibayar</span>
                                <span class="font-bold text-emerald-600 text-base mt-1 block">Rp <?= e(number_format($invoice->totalPaid(), 0, ',', '.')) ?></span>
                            </div>
                            <div>
                                <span class="text-xs text-[#4B5563] block font-bold uppercase tracking-wider text-[10px]">Utang Belum Lunas</span>
                                <span class="font-bold text-rose-600 text-base mt-1 block">Rp <?= e(number_format($invoice->total_amount - $invoice->totalPaid(), 0, ',', '.')) ?></span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Riwayat Log Penagihan</h4>
                            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                                    <thead class="bg-[#FAFAFA]">
                                        <tr>
                                            <th class="px-4 py-2.5 font-semibold text-[#4B5563]">Tanggal</th>
                                            <th class="px-4 py-2.5 font-semibold text-[#4B5563]">Nomor Referensi</th>
                                            <th class="px-4 py-2.5 font-semibold text-[#4B5563]">Metode Pembayaran</th>
                                            <th class="px-4 py-2.5 font-semibold text-[#4B5563]">Jumlah</th>
                                            <th class="px-4 py-2.5 font-semibold text-[#4B5563]">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php $__empty_4 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($invoice->payments as $payment): $__empty_4 = false; $loop->iteration++; $loop->index++; ?>
                                            <tr>
                                                <td class="px-4 py-2.5 text-slate-600"><?= e($payment->payment_date?->format('d M Y') ?? $payment->created_at?->format('d M Y') ?? '-') ?></td>
                                                <td class="px-4 py-2.5 font-mono font-semibold text-[#005BB5]"><?= e($payment->reference_number) ?></td>
                                                <td class="px-4 py-2.5 text-slate-700 capitalize">
                                                    <?= e($payment->payment_method === 'cash' ? 'Tunai' : ($payment->payment_method === 'bank_transfer' ? 'Transfer Bank' : ($payment->payment_method === 'ewallet' ? 'Dompet Digital' : str_replace('_', ' ', $payment->payment_method)))) ?>
                                                </td>
                                                <td class="px-4 py-2.5 font-bold text-slate-900">Rp <?= e(number_format($payment->amount, 0, ',', '.')) ?></td>
                                                <td class="px-4 py-2.5">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border border-green-200 bg-green-50 text-green-700">Terverifikasi</span>
                                                </td>
                                            </tr>
                                        <?php endforeach; if ($__empty_4): ?>
                                            <tr>
                                                <td colspan="5" class="px-4 py-4 text-center text-slate-400">
                                                    Tidak ada pembayaran yang terdaftar untuk faktur ini.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; if ($__empty_3): ?>
                    <div class="text-center text-slate-400 py-12 bg-white rounded-xl border border-gray-200">
                        Belum ada faktur aktif yang dibuat untuk pesanan ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <!-- Lightbox Modal -->
    <template x-teleport="body">
        <div x-show="lightboxOpen" x-cloak
             class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-slate-900/75"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @keydown.escape.window="lightboxOpen = false">
            <div @click.outside="lightboxOpen = false"
                 class="relative max-w-4xl max-h-[85vh] overflow-hidden bg-white rounded-2xl border border-gray-150 shadow-2xl flex flex-col p-2 animate-fade-in-up"
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
                 x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">
                
                <button @click="lightboxOpen = false" type="button" 
                        class="absolute right-3 top-3 bg-white/85 hover:bg-white text-slate-700 hover:text-slate-900 h-8 w-8 rounded-full flex items-center justify-center shadow-md transition-all z-10 cursor-pointer" aria-label="Tutup modal">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <img :src="lightboxImg" class="max-w-full max-h-[80vh] object-contain rounded-xl" alt="Pratinjau Lampiran">
            </div>
        </div>
    </template>
</div>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
    function playerRepeater(initialPlayers) {
        return {
            players: initialPlayers || [],
            addPlayerRow() {
                this.players.push({
                    player_name: '',
                    player_number: '',
                    size: 'M',
                    notes: ''
                });
            },
            removePlayerRow(index) {
                this.players.splice(index, 1);
            }
        }
    }
</script>
<?php \Core\View::endPush(); ?>
