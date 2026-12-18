<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Pesanan - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-8" x-data="orderManager()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Pesanan Produksi Custom Apparel</h1>
            <p class="text-sm text-[#4B5563] mt-1">Lacak tahapan manufaktur, file personalisasi, dan alur kerja pesanan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <?php if (can_any(['pricing.view', 'pricing.manage'])): ?>
                <a href="<?= e(url('/pricing')) ?>" class="inline-flex items-center justify-center px-3.5 py-2.5 text-sm font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 transition-colors">
                    <i class="fa-solid fa-tags mr-2 text-xs text-[#005BB5]" aria-hidden="true"></i>
                    Master Harga
                </a>
            <?php endif; ?>
            <?php if (can('orders.create')): ?>
                <a href="<?= e(route('orders.create')) ?>" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                    <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Buat Pesanan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter & Listing Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <form action="<?= e(route('orders.index')) ?>" method="GET" class="max-w-md">
                <div class="relative">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nomor pesanan atau nama team..." 
                        class="w-full px-4 py-2.5 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                    <button type="submit" class="absolute right-2.5 top-2.5 text-[#4B5563] hover:text-[#111827]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-12 text-center">No</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nomor Pesanan</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nama Team / Pelanggan</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Jenis / Bahan</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center">Qty</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Paket</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right">Total Tagihan</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center">Status Pembayaran</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center">Status Produksi</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Deadline / Sisa Hari</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($orders as $order): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-6 py-4 text-center text-sm font-medium text-[#4B5563]"><?= e(($orders->currentPage() - 1) * $orders->perPage() + $loop->iteration) ?></td>
                            <td class="px-6 py-4 font-mono font-semibold text-[#005BB5] whitespace-nowrap">
                                <a href="<?= e(route('orders.show', $order->id)) ?>" class="hover:underline block">
                                    <?= e($order->kode_order) ?>
                                </a>
                                <?php if ($order->source === 'Landing Page'): ?>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-600 border border-indigo-150 mt-1">
                                        Landing Page
                                    </span>
                                <?php elseif ($order->source): ?>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 mt-1">
                                        <?= e($order->source) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-[#111827]"><?= e($order->nama_team ?: '-') ?></div>
                                <?php
                                    $snap = $order->customer_snapshot;
                                    $custName = is_array($snap) && !empty($snap['company_name'])
                                        ? $snap['company_name']
                                        : ($order->customer->company_name ?? null);
                                    $custPic = is_array($snap) && array_key_exists('contact_person', $snap)
                                        ? ($snap['contact_person'] ?: '-')
                                        : ($order->customer->contact_person ?? '-');
                                ?>
                                <?php if ($custName): ?>
                                    <div class="text-xs text-[#4B5563] mt-0.5 font-semibold">
                                        <?= e($custName) ?> (<?= e($custPic) ?>)
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php $ordItems = $order->items; ?>
                                <?php if (!empty($ordItems)): ?>
                                    <?php $firstIt = $ordItems[0]; ?>
                                    <div class="text-[#111827] font-semibold">
                                        <?= e($firstIt->print_type === 'full_print' ? 'Full Print' : 'Half Print') ?> &middot; <?= e($firstIt->material_name) ?>
                                        <span class="text-[11px] font-normal text-[#4B5563]">(Tipe <?= e($firstIt->material_type) ?>)</span>
                                    </div>
                                    <div class="text-xs text-[#4B5563] mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <?php if ($firstIt->logo_type && $firstIt->logo_type !== 'none'): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                                Logo <?= e(ucfirst($firstIt->logo_type)) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($firstIt->collar_type && $firstIt->collar_type !== 'none'): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-semibold">
                                                <?= e(ucwords(str_replace('_', ' ', $firstIt->collar_type))) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($firstIt->has_button): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-[#005BB5] text-[10px] font-semibold">
                                                +Kancing
                                            </span>
                                        <?php endif; ?>
                                        <?php if (count($ordItems) > 1): ?>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-[#005BB5]/10 text-[#005BB5] text-[10px] font-bold">
                                                +<?= e(count($ordItems) - 1) ?> item lain
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-[#111827] font-semibold"><?= e($order->jenis_apparel ?? '-') ?></div>
                                    <div class="text-xs text-[#4B5563] mt-0.5">Bahan: <?= e($order->bahan ?? '-') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center font-semibold text-[#111827] tabular-nums whitespace-nowrap"><?= e(number_format($order->qty_esti)) ?> <span class="text-xs font-normal text-[#4B5563]">pcs</span></td>
                            <td class="px-6 py-4">
                                <?php if (!empty($ordItems)): ?>
                                    <?php
                                        $uniquePkgs = [];
                                        foreach ($ordItems as $oi) {
                                            $uniquePkgs[$oi->package_code] = $oi->package_name;
                                        }
                                    ?>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($uniquePkgs as $pCode => $pName): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold border <?= $pCode === 'gold' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                                                <?= e($pName) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-[#4B5563] font-semibold"><?= e($order->package->name ?? '-') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap tabular-nums">
                                <div class="font-bold text-[#111827]">Rp <?= e(number_format($order->total_tagihan, 0, ',', '.')) ?></div>
                                <?php if ((float) $order->sisa_tagihan > 0): ?>
                                    <div class="text-[11px] font-medium text-rose-600 mt-0.5">Sisa: Rp <?= e(number_format($order->sisa_tagihan, 0, ',', '.')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php
                                    $paymentBadgeClass = match ($order->status_pembayaran) {
                                        'Lunas' => 'bg-green-50 text-green-700 border-green-200',
                                        'DP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'Belum DP' => 'bg-red-50 text-red-700 border-red-200',
                                        default => 'bg-gray-50 text-gray-700 border-gray-200'
                                    };
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= e($paymentBadgeClass) ?>">
                                    <?= e($order->status_pembayaran) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php
                                    $prodBadgeColor = match ($order->status_produksi) {
                                        'Antrian', 'Menunggu Review', 'Input Pesanan' => 'bg-gray-100 text-gray-800 border-gray-200',
                                        'Desain' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        'Layouting dan Verifikasi Data' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                        'Print', 'Print Sublime' => 'bg-blue-50 text-blue-800 border-blue-200',
                                        'Press' => 'bg-purple-50 text-purple-800 border-purple-200',
                                        'Pola' => 'bg-orange-50 text-orange-800 border-orange-200',
                                        'Jahit' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                                        'Finish', 'Finishing dan QC' => 'bg-green-50 text-green-800 border-green-200',
                                        'Siap Kirim', 'Pengiriman atau Pickup' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'Selesai' => 'bg-teal-50 text-teal-800 border-teal-200',
                                        default => 'bg-gray-100 text-gray-800 border-gray-200'
                                    };
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($prodBadgeColor) ?>">
                                    <?= e($order->status_produksi) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-[#111827] font-semibold"><?= e($order->deadline ? $order->deadline->format('d M Y') : '-') ?></div>
                                <?php if ($order->deadline): ?>
                                    <?php
                                        $deadlineColor = $order->deadline_color;
                                        $deadlineBadgeClass = match($deadlineColor) {
                                            'red' => 'bg-red-50 text-red-700 border-red-200',
                                            'yellow' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            default => 'bg-green-50 text-green-700 border-green-200'
                                        };
                                    ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border mt-1 <?= e($deadlineBadgeClass) ?> shadow-sm transition-colors">
                                        <?= e($order->sisa_hari_text) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="<?= e(route('orders.show', $order->id)) ?>" 
                                   class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-800 transition-colors"
                                   title="Detail Pesanan">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                                <?php if (can('orders.edit')): ?>
                                    <button type="button" @click="openEdit(<?= e($order->id) ?>)" 
                                       class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-blue-50 text-[#005BB5] hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                       title="Ubah Pesanan">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if ($order->status_produksi !== 'Selesai' && can('orders.delete')): ?>
                                    <button type="button" @click="confirmDelete(<?= e($order->id) ?>, '<?= e($order->kode_order) ?>')"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 transition-colors"
                                            title="Hapus Pesanan">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-cart-shopping text-2xl text-gray-300"></i>
                                    <span>Pesanan tidak ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($orders->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200"><?= $orders->links() ?></div>
        <?php endif; ?>
    </div>

    <!-- Create/Edit Modal -->
    <template x-teleport="body">
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="if (!customerModalOpen) modalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-[800px] overflow-hidden transform transition-all border border-gray-100 flex flex-col"
             style="max-height: 90dvh;"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-white flex-shrink-0">
                <h3 class="text-base font-bold text-[#111827]" x-text="modalTitle"></h3>
                <button @click="modalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5 no-scrollbar">
                <div x-show="loading" class="flex flex-col items-center justify-center py-12">
                    <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                    <p class="mt-4 text-sm text-gray-500 font-medium">Memuat data...</p>
                </div>
                
                <form x-show="!loading" @submit.prevent="submitForm()" class="space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Pelanggan -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Pelanggan <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <div class="flex-1 relative" x-data="{
                                    open: false,
                                    search: '',
                                    get filteredCustomers() {
                                        return customersList.filter(c => {
                                            const name = (c.company_name || '').toLowerCase();
                                            const cp = (c.contact_person || '').toLowerCase();
                                            const ph = (c.phone || '').toLowerCase();
                                            return name.includes(this.search.toLowerCase()) || cp.includes(this.search.toLowerCase()) || ph.includes(this.search.toLowerCase());
                                        });
                                    },
                                    get selectedText() {
                                        const c = customersList.find(i => i.id == formData.customer_id);
                                        if (!c) return '— Pilih Pelanggan —';
                                        return c.company_name + ' (' + (c.contact_person || '-') + ')';
                                    }
                                }" @click.outside="open = false">
                                    <button type="button" @click="open = !open"
                                            class="w-full flex items-center justify-between px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all text-left"
                                            :class="errors.customer_id ? 'border-red-400 focus:ring-2 focus:ring-red-400' : 'border-gray-200 focus:ring-2 focus:ring-[#005BB5]'">
                                        <span x-text="selectedText" class="truncate"></span>
                                        <svg class="h-4 w-4 text-[#4B5563] flex-shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div x-show="open" x-cloak
                                         class="absolute z-[110] left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg flex flex-col max-h-60 overflow-hidden"
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="opacity-0 transform scale-95 -translate-y-2"
                                         x-transition:enter-end="opacity-100 transform scale-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="opacity-100 transform scale-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 transform scale-95 -translate-y-2">
                                        <div class="p-2 border-b border-gray-200 bg-slate-50 sticky top-0">
                                            <div class="relative">
                                                <input type="text" x-model="search" placeholder="Cari nama perusahaan, kontak, atau telepon..."
                                                       class="w-full pl-8 pr-3 py-1.5 bg-white border border-gray-500 rounded-md text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#005BB5]">
                                                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-[10px] text-[#4B5563]"></i>
                                            </div>
                                        </div>
                                        <div class="flex-1 overflow-y-auto overscroll-contain py-1">
                                            <button type="button" @click="formData.customer_id = ''; open = false; search = '';"
                                                    class="w-full text-left px-4 py-2 text-xs font-semibold text-gray-500 hover:bg-slate-50 transition-colors">
                                                — Pilih Pelanggan —
                                            </button>
                                            <template x-for="cust in filteredCustomers" :key="cust.id">
                                                <button type="button"
                                                        @click="formData.customer_id = cust.id; open = false; search = '';"
                                                        :class="formData.customer_id == cust.id ? 'bg-blue-50 text-[#005BB5] font-bold' : 'text-[#111827] hover:bg-slate-50'"
                                                        class="w-full text-left px-4 py-2.5 text-xs transition-colors flex flex-col space-y-0.5">
                                                    <span class="font-semibold" x-text="cust.company_name"></span>
                                                    <span class="text-[10px] text-[#4B5563]" x-text="(cust.contact_person || '-') + ' • ' + (cust.phone || '-')"></span>
                                                </button>
                                            </template>
                                            <div x-show="filteredCustomers.length === 0" class="px-4 py-3 text-center text-xs text-slate-400">
                                                Pelanggan tidak ditemukan.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" @click="openCustomerModal()"
                                        class="flex-shrink-0 inline-flex items-center justify-center px-3 py-2.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold hover:bg-emerald-100 hover:text-emerald-800 transition-colors"
                                        title="Tambah Pelanggan Baru">
                                    <i class="fa-solid fa-plus mr-1.5 text-[10px]"></i> Tambah
                                </button>
                            </div>
                            <div x-show="errors.customer_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.customer_id"></div>
                        </div>

                        <!-- Nama Team & Bahan -->
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Team</label>
                            <input type="text" x-model="formData.nama_team" placeholder="Contoh: FC Barcelona"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.nama_team ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.nama_team" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.nama_team"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Bahan</label>
                            <input type="text" x-model="formData.bahan" placeholder="Contoh: Dryfit Jarum"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.bahan ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.bahan" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.bahan"></div>
                        </div>

                        <!-- Tanggal Masuk & Deadline -->
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Tanggal Masuk <span class="text-red-500">*</span></label>
                            <input type="date" x-model="formData.tanggal_masuk"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.tanggal_masuk ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.tanggal_masuk" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.tanggal_masuk"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Tenggat Waktu (Deadline) <span class="text-red-500">*</span></label>
                            <input type="date" x-model="formData.deadline"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.deadline ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.deadline" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.deadline"></div>
                        </div>

                        <!-- Paket & Status Produksi -->
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Paket <span class="text-red-500">*</span></label>
                            <select x-model="formData.package_id"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.package_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Paket —</option>
                                <template x-for="pkg in packagesList" :key="pkg.id">
                                    <option :value="pkg.id" x-text="pkg.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.package_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.package_id"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Status Produksi</label>
                            <select x-model="formData.status_produksi"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all border-gray-500 focus:ring-[#005BB5]"
                                    :disabled="!editId">
                                <option value="Input Pesanan">Input Pesanan</option>
                                <option value="Desain">Desain</option>
                                <option value="Layouting dan Verifikasi Data">Layouting dan Verifikasi Data</option>
                                <option value="Print Sublime">Print Sublime</option>
                                <option value="Press">Press</option>
                                <option value="Pola">Pola</option>
                                <option value="Jahit">Jahit</option>
                                <option value="Finishing dan QC">Finishing dan QC</option>
                                <option value="Pengiriman atau Pickup">Pengiriman atau Pickup</option>
                                <option value="Selesai">Selesai</option>
                                <option value="Antrian">Antrian (Legacy)</option>
                                <option value="Menunggu Review">Menunggu Review (Legacy)</option>
                            </select>
                            <div x-show="errors.status_produksi" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.status_produksi"></div>
                        </div>

                        <!-- Qty -->
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Qty <span class="text-red-500">*</span></label>
                            <input type="number" x-model.number="formData.qty_esti" min="0"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.qty_esti ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.qty_esti" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.qty_esti"></div>
                        </div>

                        <!-- Financial Fields -->
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Total Tagihan <span class="text-red-500">*</span></label>
                            <input type="text" 
                                   :value="formData.total_tagihan === '' ? '' : CrudHelpers.formatInputRupiah(formData.total_tagihan)"
                                   @input="const raw = $event.target.value.replace(/[^0-9]/g, ''); formData.total_tagihan = raw === '' ? '' : parseInt(raw, 10); $event.target.value = raw === '' ? '' : CrudHelpers.formatInputRupiah(raw)"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.total_tagihan ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.total_tagihan" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.total_tagihan"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">DP / Uang Muka <span class="text-red-500">*</span></label>
                            <input type="text" 
                                   :value="formData.dp === '' ? '' : CrudHelpers.formatInputRupiah(formData.dp)"
                                   @input="const raw = $event.target.value.replace(/[^0-9]/g, ''); formData.dp = raw === '' ? '' : parseInt(raw, 10); $event.target.value = raw === '' ? '' : CrudHelpers.formatInputRupiah(raw)"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.dp ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.dp" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.dp"></div>
                        </div>

                        <!-- Reactive Readonly Financial Summary -->
                        <div class="sm:col-span-2 p-4 bg-slate-50 border border-slate-100 rounded-xl space-y-2">
                            <div class="flex items-center justify-between text-xs font-semibold text-[#4B5563]">
                                <span>Sisa Tagihan (Otomatis):</span>
                                <span class="text-slate-800 font-bold" x-text="'Rp ' + Number(Math.max(0, formData.total_tagihan - formData.dp)).toLocaleString('id-ID')"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs font-semibold text-[#4B5563]">
                                <span>Status Pembayaran (Otomatis):</span>
                                <div>
                                    <template x-if="formData.dp <= 0">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-200">Belum DP</span>
                                    </template>
                                    <template x-if="formData.dp > 0 && (formData.total_tagihan - formData.dp) > 0">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">DP</span>
                                    </template>
                                    <template x-if="formData.dp > 0 && (formData.total_tagihan - formData.dp) <= 0">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-800 border border-green-200">Lunas</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Catatan</label>
                            <textarea x-model="formData.catatan" rows="3" placeholder="Tambahkan catatan khusus untuk produksi..."
                                      class="w-full px-4 py-2.5 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] transition-all resize-none"></textarea>
                            <div x-show="errors.catatan" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.catatan"></div>
                        </div>
                    </div>
                </form>
            </div>

            <div x-show="!loading" class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/80 flex-shrink-0">
                <button @click="modalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button type="button" @click="submitForm()" :disabled="submitting"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <i x-show="submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pesanan'">Simpan Pesanan</span>
                </button>
            </div>
        </div>
    </div>
    </template>

    <!-- Add Customer Modal -->
    <template x-teleport="body">
    <div x-show="customerModalOpen" x-cloak
         class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="customerModalOpen = false">
        <div @click.outside="customerModalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-[560px] overflow-hidden transform transition-all border border-gray-100 flex flex-col"
             style="max-height: 85vh;"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-emerald-50 to-white flex-shrink-0">
                <div class="flex items-center space-x-2">
                    <div class="h-8 w-8 rounded-lg bg-emerald-100 flex items-center justify-center">
                        <i class="fa-solid fa-user-plus text-emerald-600 text-xs"></i>
                    </div>
                    <h3 class="text-base font-bold text-[#111827]">Tambah Pelanggan Baru</h3>
                </div>
                <button @click="customerModalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5 no-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Perusahaan / Pelanggan <span class="text-red-500">*</span></label>
                        <input type="text" x-model="customerFormData.company_name" placeholder="Contoh: CV Jaya Abadi"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                               :class="customerErrors.company_name ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="customerErrors.company_name" class="text-xs text-red-600 mt-1 font-medium" x-text="customerErrors.company_name"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Narahubung</label>
                        <input type="text" x-model="customerFormData.contact_person" placeholder="Nama kontak"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                               :class="customerErrors.contact_person ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="customerErrors.contact_person" class="text-xs text-red-600 mt-1 font-medium" x-text="customerErrors.contact_person"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Telepon <span class="text-red-500">*</span></label>
                        <input type="text" x-model="customerFormData.phone" placeholder="08xxxxxxxxxx"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                               :class="customerErrors.phone ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="customerErrors.phone" class="text-xs text-red-600 mt-1 font-medium" x-text="customerErrors.phone"></div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Email</label>
                        <input type="email" x-model="customerFormData.email" placeholder="email@contoh.com"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                               :class="customerErrors.email ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="customerErrors.email" class="text-xs text-red-600 mt-1 font-medium" x-text="customerErrors.email"></div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/80 flex-shrink-0">
                <button @click="customerModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button type="button" @click="submitCustomer()" :disabled="customerSubmitting"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <i x-show="customerSubmitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                    <span x-text="customerSubmitting ? 'Menyimpan...' : 'Simpan Pelanggan'">Simpan Pelanggan</span>
                </button>
            </div>
        </div>
    </div>
    </template>

    <!-- Delete Modal -->
    <template x-teleport="body">
    <div x-show="deleteModalOpen" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="deleteModalOpen = false"
             class="bg-white rounded-xl shadow-xl max-w-md w-full overflow-hidden transform transition-all border border-gray-100"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">
            <div class="p-6">
                <div class="flex items-center space-x-3 text-red-600 mb-4">
                    <div class="h-10 w-10 rounded-full bg-red-50 flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation text-lg"></i></div>
                    <h3 class="text-base font-bold text-[#111827]">Konfirmasi Hapus</h3>
                </div>
                <p class="text-sm text-[#4B5563] leading-relaxed">Apakah Anda yakin ingin menghapus pesanan <strong class="text-[#111827]" x-text="deleteName"></strong>? Aksi ini akan menghapus semua file desain, data pemain, dan invoice terkait secara permanen.</p>
            </div>
            <div class="bg-gray-50 px-6 py-4 flex items-center justify-end space-x-3">
                <button @click="deleteModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button @click="executeDelete()" :disabled="submitting" type="button"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors shadow-sm disabled:opacity-50">
                    <i x-show="submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i> Ya, Hapus
                </button>
            </div>
        </div>
    </div>
    </template>
</div>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
function orderManager() {
    const formatDate = (dateStr) => {
        if (!dateStr) return '';
        return dateStr.includes('T') ? dateStr.split('T')[0] : dateStr;
    };

    return {
        modalOpen: false, deleteModalOpen: false, customerModalOpen: false,
        modalTitle: '', editId: null, deleteName: '', deleteId: null,
        submitting: false, loading: false, customerSubmitting: false,
        customersList: [], packagesList: [],
        customerFormData: { company_name: '', contact_person: '', phone: '', email: '', address: '', city: '' },
        customerErrors: {},
        formData: {
            customer_id: '',
            nama_team: '',
            bahan: '',
            tanggal_masuk: '',
            deadline: '',
            package_id: '',
            qty_esti: 0,
            total_tagihan: 0,
            dp: 0,
            catatan: '',
            status_produksi: 'Antrian'
        },
        errors: {},

        init() {
            const params = new URLSearchParams(window.location.search);
            const editId = params.get('edit');
            if (editId) {
                this.openEdit(editId);
            }
        },

        async openCreate() {
            this.editId = null;
            this.modalTitle = 'Buat Pesanan Baru';
            const today = new Date();
            const next2Weeks = new Date(today);
            next2Weeks.setDate(next2Weeks.getDate() + 14);
            
            this.formData = {
                customer_id: '',
                nama_team: '',
                bahan: '',
                tanggal_masuk: today.toISOString().split('T')[0],
                deadline: next2Weeks.toISOString().split('T')[0],
                package_id: '',
                qty_esti: 0,
                total_tagihan: 0,
                dp: 0,
                catatan: '',
                status_produksi: 'Antrian'
            };
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData('/orders/create');
                this.customersList = data.customers || [];
                this.packagesList = data.packages || [];
            } catch (err) {
                CrudHelpers.showToast('Gagal memuat data pendukung.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async openEdit(id) {
            this.editId = id;
            this.modalTitle = 'Ubah Pesanan';
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData(`/orders/${id}/edit`);
                this.customersList = data.customers || [];
                this.packagesList = data.packages || [];
                
                const q = data.order;
                this.formData = {
                    customer_id: q.customer_id,
                    nama_team: q.nama_team || '',
                    bahan: q.bahan || '',
                    tanggal_masuk: formatDate(q.tanggal_masuk),
                    deadline: formatDate(q.deadline),
                    package_id: q.package_id || '',
                    qty_esti: q.qty_esti || 0,
                    total_tagihan: Number(q.total_tagihan) || 0,
                    dp: Number(q.dp) || 0,
                    catatan: q.catatan || '',
                    status_produksi: q.status_produksi || 'Antrian'
                };
            } catch (err) {
                CrudHelpers.showToast('Gagal memuat data pesanan.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;
            this.errors = {};
            try {
                const url = this.editId ? `/orders/${this.editId}` : '/orders';
                const method = this.editId ? 'PUT' : 'POST';
                const result = await CrudHelpers.submitJson(url, method, this.formData);
                CrudHelpers.showToast(result.message || 'Operasi berhasil.', 'success');
                this.modalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                if (err.status === 422 && err.errors) {
                    Object.keys(err.errors).forEach(key => { this.errors[key] = err.errors[key][0]; });
                } else {
                    CrudHelpers.showToast(err.data?.message || 'Terjadi kesalahan.', 'error');
                }
            } finally {
                this.submitting = false;
            }
        },

        confirmDelete(id, name) { this.deleteId = id; this.deleteName = name; this.deleteModalOpen = true; },

        openCustomerModal() {
            this.customerFormData = { company_name: '', contact_person: '', phone: '', email: '', address: '', city: '' };
            this.customerErrors = {};
            this.customerModalOpen = true;
        },

        async submitCustomer() {
            this.customerSubmitting = true;
            this.customerErrors = {};
            try {
                const result = await CrudHelpers.submitJson('/customers', 'POST', this.customerFormData);
                CrudHelpers.showToast(result.message || 'Pelanggan berhasil ditambahkan.', 'success');
                // Add the new customer to the list and auto-select it
                if (result.data) {
                    this.customersList.push(result.data);
                    this.formData.customer_id = result.data.id;
                }
                this.customerModalOpen = false;
            } catch (err) {
                if (err.status === 422 && err.errors) {
                    Object.keys(err.errors).forEach(key => { this.customerErrors[key] = err.errors[key][0]; });
                } else {
                    CrudHelpers.showToast(err.data?.message || 'Gagal menambahkan pelanggan.', 'error');
                }
            } finally {
                this.customerSubmitting = false;
            }
        },

        async executeDelete() {
            this.submitting = true;
            try {
                const result = await CrudHelpers.deleteResource(`/orders/${this.deleteId}`);
                CrudHelpers.showToast(result.message || 'Pesanan berhasil dihapus.', 'success');
                this.deleteModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal menghapus pesanan.', 'error');
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
