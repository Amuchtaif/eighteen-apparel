<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Master Harga Paket & Opsi - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-8" x-data="pricingMasterManager()">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Master Harga Paket Silver &amp; Gold</h1>
            <p class="text-sm text-[#4B5563] mt-1">Atur harga dasar Half Print / Full Print serta tarif tambahan bahan, logo, kerah, dan kancing dari database.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <?php if (can('orders.create')): ?>
                <a href="<?= e(route('orders.create')) ?>"
                   class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                    <i class="fa-solid fa-plus mr-2 text-xs" aria-hidden="true"></i>
                    Buat Pesanan Manual
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Snapshot Immutability Notice -->
    <div class="bg-blue-50/70 border border-blue-200 rounded-xl px-4 py-3.5 flex items-start gap-3 text-xs text-[#111827]">
        <i class="fa-solid fa-shield-halved text-[#005BB5] mt-0.5 text-sm shrink-0" aria-hidden="true"></i>
        <div>
            <p class="font-bold">Perlindungan Snapshot Harga Historis</p>
            <p class="text-[#4B5563] mt-0.5">
                Perubahan harga di halaman ini <strong>hanya berlaku untuk pesanan baru</strong>. Seluruh pesanan yang sudah tersimpan tetap menggunakan snapshot harga pada saat transaksi dibuat. Setiap perubahan tercatat otomatis di Audit Log.
                <?php if (!$canManage): ?>
                    <span class="block mt-1 font-semibold text-amber-800">Mode Baca Saja: Anda hanya memiliki izin melihat konfigurasi harga (membutuhkan izin <code class="font-mono">pricing.manage</code> untuk mengubah).</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Section 1: Master Product Packages (Silver & Gold) -->
    <section class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-[#111827]">1. Harga Dasar Paket (per pcs)</h2>
            <p class="text-xs text-[#4B5563] mt-0.5">Menentukan harga dasar Half Print dan Full Print serta aturan fitur yang aktif pada masing-masing paket.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <template x-for="pkg in packages" :key="pkg.id">
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
                    <!-- Package Card Header -->
                    <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3"
                         :class="pkg.code === 'gold' ? 'bg-amber-50/50' : 'bg-[#FAFAFA]'">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-extrabold uppercase tracking-wider border"
                                  :class="pkg.code === 'gold'
                                      ? 'bg-amber-100 text-amber-900 border-amber-300'
                                      : 'bg-slate-200 text-slate-800 border-slate-300'"
                                  x-text="pkg.code"></span>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-[#111827] truncate" x-text="pkg.name"></h3>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border shrink-0"
                              :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-600 border-gray-300'"
                              x-text="pkg.is_active ? 'Aktif' : 'Nonaktif'"></span>
                    </div>

                    <div class="p-5 space-y-5 flex-1">
                        <!-- Capabilities Badges -->
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold border"
                                  :class="pkg.allow_embroidery_logo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-400 border-gray-200 line-through'">
                                Logo Bordir
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold border"
                                  :class="pkg.allow_rubber_logo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-400 border-gray-200 line-through'">
                                Logo Rubber
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold border"
                                  :class="pkg.allow_collar_options ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-400 border-gray-200 line-through'">
                                Variasi Kerah Wangky
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold border"
                                  :class="pkg.allow_button_option ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-400 border-gray-200 line-through'">
                                Tambahan Kancing
                            </span>
                        </div>

                        <p class="text-xs text-[#4B5563] leading-relaxed" x-text="pkg.description || '-'"></p>

                        <!-- Editable Price Fields -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#111827] mb-1.5">Harga Half Print (/pcs)</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-[#4B5563]">Rp</span>
                                    <input type="number" min="0" step="500"
                                           x-model.number="pkg.half_print_price"
                                           :disabled="!canManage"
                                           class="w-full pl-9 pr-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-bold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5] disabled:bg-gray-50 disabled:text-[#4B5563]">
                                </div>
                                <p class="text-[11px] text-[#4B5563] mt-1 tabular-nums" x-text="formatRupiah(pkg.half_print_price)"></p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#111827] mb-1.5">Harga Full Print (/pcs)</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-[#4B5563]">Rp</span>
                                    <input type="number" min="0" step="500"
                                           x-model.number="pkg.full_print_price"
                                           :disabled="!canManage"
                                           class="w-full pl-9 pr-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-bold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5] disabled:bg-gray-50 disabled:text-[#4B5563]">
                                </div>
                                <p class="text-[11px] text-[#4B5563] mt-1 tabular-nums" x-text="formatRupiah(pkg.full_print_price)"></p>
                            </div>
                        </div>

                        <?php if ($canManage): ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-2 border-t border-gray-100">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" x-model="pkg.is_active"
                                           class="h-4 w-4 rounded border-gray-400 text-[#005BB5] focus:ring-[#005BB5]">
                                    <span class="text-xs font-semibold text-[#111827]">Paket Aktif untuk Pesanan Baru</span>
                                </label>
                                <input type="text" x-model="pkg.reason" placeholder="Alasan perubahan (opsional, untuk audit log)"
                                       class="w-full px-3 py-1.5 bg-white border border-gray-500 rounded-lg text-base sm:text-xs text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($canManage): ?>
                        <div class="px-5 py-3.5 bg-[#FAFAFA] border-t border-gray-200 flex items-center justify-end">
                            <button type="button" @click="savePackage(pkg)" :disabled="savingPackageId === pkg.id"
                                    class="inline-flex items-center justify-center px-4 py-2 text-xs font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50">
                                <i x-show="savingPackageId === pkg.id" x-cloak class="fa-solid fa-spinner fa-spin mr-1.5" aria-hidden="true"></i>
                                <span x-text="savingPackageId === pkg.id ? 'Menyimpan...' : 'Simpan Harga ' + pkg.name"></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </template>
        </div>
    </section>

    <!-- Section 2: Master Product Options (Grouped) -->
    <section class="space-y-6">
        <div>
            <h2 class="text-base font-bold text-[#111827]">2. Tarif Tambahan &amp; Opsi Produk</h2>
            <p class="text-xs text-[#4B5563] mt-0.5">Kelola tambahan biaya per pcs dan status aktif untuk bahan, logo, tipe kerah, serta kancing.</p>
        </div>

        <?php foreach ($groupLabels as $groupKey => $meta): ?>
            <?php if (empty($groupedOptions[$groupKey])) continue; ?>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 bg-[#FAFAFA]">
                    <h3 class="text-sm font-bold text-[#111827]"><?= e($meta['title']) ?></h3>
                    <p class="text-xs text-[#4B5563] mt-0.5"><?= e($meta['subtitle']) ?></p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nama Opsi</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Kode</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Cakupan</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-52">Tambahan Harga (/pcs)</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center w-28">Status</th>
                                <?php if ($canManage): ?>
                                    <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right w-32">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <template x-for="opt in optionsByGroup('<?= e($groupKey) ?>')" :key="opt.id">
                                <tr class="hover:bg-[#FAFAFA] transition-colors">
                                    <td class="px-5 py-3.5 font-semibold text-[#111827]" x-text="opt.name"></td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-[#4B5563]" x-text="opt.code"></td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <template x-if="opt.package_code">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded font-bold uppercase border"
                                                  :class="opt.package_code === 'gold' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                                  x-text="'Paket ' + opt.package_code"></span>
                                        </template>
                                        <template x-if="!opt.package_code && opt.parent_code">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded font-semibold bg-blue-50 text-[#005BB5] border border-blue-200"
                                                  x-text="opt.parent_code === 'type_a' ? 'Tipe A' : (opt.parent_code === 'type_b' ? 'Tipe B' : opt.parent_code)"></span>
                                        </template>
                                        <template x-if="!opt.package_code && !opt.parent_code">
                                            <span class="text-[#4B5563]">Silver &amp; Gold</span>
                                        </template>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-[#4B5563]">Rp</span>
                                            <input type="number" min="0" step="500"
                                                   x-model.number="opt.price_delta"
                                                   :disabled="!canManage"
                                                   class="w-full pl-9 pr-3 py-1.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-bold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5] disabled:bg-gray-50 disabled:text-[#4B5563]">
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <?php if ($canManage): ?>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none text-xs font-semibold">
                                                <input type="checkbox" x-model="opt.is_active"
                                                       class="h-4 w-4 rounded border-gray-400 text-[#005BB5] focus:ring-[#005BB5]">
                                                <span :class="opt.is_active ? 'text-emerald-700' : 'text-gray-500'"
                                                      x-text="opt.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                            </label>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border"
                                                  :class="opt.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-600 border-gray-200'"
                                                  x-text="opt.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <button type="button" @click="saveOption(opt)" :disabled="savingOptionId === opt.id"
                                                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors disabled:opacity-50">
                                                <i x-show="savingOptionId === opt.id" x-cloak class="fa-solid fa-spinner fa-spin mr-1.5 text-[10px]" aria-hidden="true"></i>
                                                <span x-text="savingOptionId === opt.id ? '...' : 'Simpan'">Simpan</span>
                                            </button>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Formula Reference Footer -->
    <section class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-[#111827] mb-2">Rumus Perhitungan Backend</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-[#4B5563]">
            <div class="p-3 rounded-lg bg-[#FAFAFA] border border-gray-200 font-mono">
                Harga/pcs = Harga Dasar + Bahan + Logo + Kerah + Kancing
            </div>
            <div class="p-3 rounded-lg bg-[#FAFAFA] border border-gray-200 font-mono">
                Total Pesanan = &Sigma;(Harga/pcs &times; Qty) &minus; Diskon + Biaya Tambahan
            </div>
        </div>
    </section>
</div>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
<?php
    $flatOptions = [];
    foreach ($groupedOptions as $grp => $optList) {
        foreach ($optList as $o) {
            $flatOptions[] = [
                'id'           => (int) $o->id,
                'package_code' => $o->package_code,
                'option_group' => (string) $o->option_group,
                'code'         => (string) $o->code,
                'name'         => (string) $o->name,
                'parent_code'  => $o->parent_code,
                'price_delta'  => round((float) $o->price_delta, 2),
                'is_active'    => (bool) $o->is_active,
            ];
        }
    }
    $pkgBoot = [];
    foreach ($packages as $p) {
        $pkgBoot[] = [
            'id'                    => (int) $p->id,
            'code'                  => (string) $p->code,
            'name'                  => (string) $p->name,
            'description'           => (string) ($p->description ?? ''),
            'half_print_price'      => round((float) $p->half_print_price, 2),
            'full_print_price'      => round((float) $p->full_print_price, 2),
            'allow_embroidery_logo' => (bool) $p->allow_embroidery_logo,
            'allow_rubber_logo'     => (bool) $p->allow_rubber_logo,
            'allow_collar_options'  => (bool) $p->allow_collar_options,
            'allow_button_option'   => (bool) $p->allow_button_option,
            'is_active'             => (bool) $p->is_active,
            'reason'                => '',
        ];
    }
?>
window.__PRICING_MASTER__ = {
    canManage: <?= $canManage ? 'true' : 'false' ?>,
    packages: <?= json_encode($pkgBoot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
    options: <?= json_encode($flatOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
};

function pricingMasterManager() {
    const boot = window.__PRICING_MASTER__;

    return {
        canManage: Boolean(boot.canManage),
        packages: boot.packages || [],
        options: boot.options || [],
        savingPackageId: null,
        savingOptionId: null,

        optionsByGroup(group) {
            return this.options.filter(o => o.option_group === group);
        },

        formatRupiah(num) {
            const val = Math.round(Number(num) || 0);
            return 'Rp ' + val.toLocaleString('id-ID');
        },

        async savePackage(pkg) {
            if (!this.canManage) return;
            this.savingPackageId = pkg.id;
            try {
                const res = await CrudHelpers.submitJson(`/pricing/packages/${pkg.id}`, 'PUT', {
                    half_print_price: Number(pkg.half_print_price) || 0,
                    full_print_price: Number(pkg.full_print_price) || 0,
                    is_active: pkg.is_active ? 1 : 0,
                    reason: pkg.reason || ''
                });
                pkg.reason = '';
                CrudHelpers.showToast(res.message || 'Harga paket berhasil diperbarui.', 'success', false);
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memperbarui harga paket.', 'error', false);
            } finally {
                this.savingPackageId = null;
            }
        },

        async saveOption(opt) {
            if (!this.canManage) return;
            this.savingOptionId = opt.id;
            try {
                const res = await CrudHelpers.submitJson(`/pricing/options/${opt.id}`, 'PUT', {
                    price_delta: Number(opt.price_delta) || 0,
                    is_active: opt.is_active ? 1 : 0
                });
                CrudHelpers.showToast(res.message || 'Tarif opsi berhasil diperbarui.', 'success', false);
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memperbarui tarif opsi.', 'error', false);
            } finally {
                this.savingOptionId = null;
            }
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
