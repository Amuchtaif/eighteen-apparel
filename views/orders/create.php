<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Buat Pesanan Manual - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6" x-data="manualOrderBuilder()">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-3">
            <a href="<?= e(route('orders.index')) ?>"
               class="mt-0.5 inline-flex items-center justify-center h-9 w-9 rounded-lg bg-white border border-gray-200 text-[#4B5563] hover:text-[#111827] hover:bg-gray-50 transition-colors shrink-0"
               aria-label="Kembali ke daftar pesanan">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>
            <div>
                <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Buat Pesanan Manual</h1>
                <p class="text-sm text-[#4B5563] mt-0.5">Konfigurasi multi-item Paket Silver &amp; Gold dengan kalkulasi harga otomatis tervalidasi server.</p>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <?php if (can_any(['pricing.view', 'pricing.manage'])): ?>
                <a href="<?= e(url('/pricing')) ?>"
                   class="inline-flex items-center justify-center px-3.5 py-2 text-xs font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                    <i class="fa-solid fa-tags mr-2 text-[#005BB5]" aria-hidden="true"></i>
                    Master Harga
                </a>
            <?php endif; ?>
            <a href="<?= e(route('orders.index')) ?>"
               class="inline-flex items-center justify-center px-3.5 py-2 text-xs font-semibold text-[#4B5563] bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                Daftar Pesanan
            </a>
        </div>
    </div>

    <!-- Global Form Error Banner -->
    <div x-show="formError" x-cloak
         class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3.5 flex items-start gap-3 text-sm"
         role="alert">
        <i class="fa-solid fa-circle-exclamation text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
        <div class="flex-1">
            <p class="font-bold">Gagal menyimpan pesanan</p>
            <p class="text-xs mt-0.5 text-red-700" x-text="formError"></p>
        </div>
        <button type="button" @click="formError = ''" class="text-red-500 hover:text-red-700" aria-label="Tutup pesan error">
            <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
        </button>
    </div>

    <form @submit.prevent="submitOrder()" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- LEFT COLUMN: Customer, Metadata & Multi-Item Configurator -->
        <div class="xl:col-span-8 space-y-6">

            <!-- SECTION 1: Pelanggan & Info Umum Pesanan -->
            <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-visible">
                <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">1. Pelanggan &amp; Informasi Pesanan</h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Cari pelanggan terdaftar atau tambahkan pelanggan baru langsung dari halaman ini.</p>
                    </div>
                    <button type="button" @click="openCustomerModal()"
                            class="inline-flex items-center justify-center px-3 py-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition-colors shrink-0">
                        <i class="fa-solid fa-user-plus mr-1.5" aria-hidden="true"></i>
                        Pelanggan Baru
                    </button>
                </div>

                <div class="p-5 space-y-5">
                    <!-- Autocomplete Customer Picker -->
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">
                            Pelanggan <span class="text-red-500">*</span>
                        </label>

                        <!-- Selected Customer Snapshot Card -->
                        <template x-if="selectedCustomer">
                            <div class="p-4 rounded-xl border border-[#005BB5]/30 bg-blue-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#005BB5] text-white">TERPILIH</span>
                                        <h3 class="text-sm font-bold text-[#111827] truncate" x-text="selectedCustomer.company_name"></h3>
                                    </div>
                                    <div class="text-xs text-[#4B5563] flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span x-show="selectedCustomer.contact_person">
                                            <i class="fa-solid fa-user text-[10px] mr-1 text-gray-400" aria-hidden="true"></i>
                                            <span x-text="selectedCustomer.contact_person"></span>
                                        </span>
                                        <span x-show="selectedCustomer.phone" class="font-mono">
                                            <i class="fa-solid fa-phone text-[10px] mr-1 text-gray-400" aria-hidden="true"></i>
                                            <span x-text="selectedCustomer.phone"></span>
                                        </span>
                                        <span x-show="selectedCustomer.email">
                                            <i class="fa-solid fa-envelope text-[10px] mr-1 text-gray-400" aria-hidden="true"></i>
                                            <span x-text="selectedCustomer.email"></span>
                                        </span>
                                        <span x-show="selectedCustomer.city || selectedCustomer.address">
                                            <i class="fa-solid fa-location-dot text-[10px] mr-1 text-gray-400" aria-hidden="true"></i>
                                            <span x-text="[selectedCustomer.address, selectedCustomer.city].filter(Boolean).join(', ')"></span>
                                        </span>
                                    </div>
                                </div>
                                <button type="button" @click="clearSelectedCustomer()"
                                        class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors shrink-0 self-start sm:self-center">
                                    Ganti Pelanggan
                                </button>
                            </div>
                        </template>

                        <!-- Search Input (when no customer selected) -->
                        <div x-show="!selectedCustomer" class="relative" @click.outside="customerDropdownOpen = false">
                            <div class="relative">
                                <input type="text"
                                       x-ref="customerSearchInput"
                                       x-model="customerQuery"
                                       @focus="customerDropdownOpen = true"
                                       @input="onCustomerSearchInput()"
                                       @keydown.escape="customerDropdownOpen = false"
                                       placeholder="Ketik nama perusahaan, narahubung, telepon, atau kota..."
                                       autocomplete="off"
                                       class="w-full pl-10 pr-10 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-gray-400 focus:outline-none focus:ring-2 transition-all"
                                       :class="errors.customer_id ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-[#4B5563]" aria-hidden="true"></i>
                                <i x-show="searchingCustomers" x-cloak class="fa-solid fa-spinner fa-spin absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-[#005BB5]" aria-hidden="true"></i>
                            </div>

                            <!-- Live Dropdown Results -->
                            <div x-show="customerDropdownOpen" x-cloak
                                 class="absolute z-40 left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-lg max-h-72 overflow-y-auto overscroll-contain">
                                <template x-for="cust in filteredCustomers" :key="cust.id">
                                    <button type="button" @click="selectCustomer(cust)"
                                            class="w-full text-left px-4 py-3 hover:bg-blue-50/60 border-b border-gray-100 last:border-b-0 transition-colors flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-[#111827] truncate" x-text="cust.company_name"></p>
                                            <p class="text-xs text-[#4B5563] mt-0.5 truncate">
                                                <span x-text="cust.contact_person || '-'"></span>
                                                <span> &middot; </span>
                                                <span class="font-mono" x-text="cust.phone || '-'"></span>
                                                <template x-if="cust.city">
                                                    <span> &middot; <span x-text="cust.city"></span></span>
                                                </template>
                                            </p>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#005BB5] shrink-0 mt-0.5">Pilih</span>
                                    </button>
                                </template>

                                <div x-show="filteredCustomers.length === 0" class="p-4 text-center space-y-2">
                                    <p class="text-xs text-[#4B5563]">Pelanggan "<span class="font-semibold text-[#111827]" x-text="customerQuery"></span>" tidak ditemukan.</p>
                                    <button type="button" @click="openCustomerModal(customerQuery)"
                                            class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors">
                                        <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                                        Buat Pelanggan Baru
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p x-show="errors.customer_id" class="text-xs text-red-600 font-medium mt-1" x-text="errors.customer_id"></p>
                    </div>

                    <!-- Order Metadata Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                        <div>
                            <label for="nama_team" class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Team / Judul Pesanan</label>
                            <input id="nama_team" type="text" x-model="order.nama_team"
                                   placeholder="Contoh: Garuda FC Home Kit 2026"
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <p x-show="errors.nama_team" class="text-xs text-red-600 font-medium mt-1" x-text="errors.nama_team"></p>
                        </div>
                        <div>
                            <label for="jenis_apparel" class="block text-sm font-semibold text-[#111827] mb-1.5">Jenis Apparel</label>
                            <input id="jenis_apparel" type="text" list="apparelSuggestions" x-model="order.jenis_apparel"
                                   placeholder="Contoh: Jersey Bola, Jersey Futsal, Polo Shirt"
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <datalist id="apparelSuggestions">
                                <option value="Jersey Bola"></option>
                                <option value="Jersey Futsal"></option>
                                <option value="Jersey Basket"></option>
                                <option value="Jersey Running"></option>
                                <option value="Jersey Esport"></option>
                                <option value="Polo Shirt Custom"></option>
                            </datalist>
                        </div>
                        <div>
                            <label for="tanggal_masuk" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Tanggal Masuk <span class="text-red-500">*</span>
                            </label>
                            <input id="tanggal_masuk" type="date" x-model="order.tanggal_masuk" required
                                   class="w-full px-3.5 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2"
                                   :class="errors.tanggal_masuk ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <p x-show="errors.tanggal_masuk" class="text-xs text-red-600 font-medium mt-1" x-text="errors.tanggal_masuk"></p>
                        </div>
                        <div>
                            <label for="deadline" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Tenggat Waktu (Deadline) <span class="text-red-500">*</span>
                            </label>
                            <input id="deadline" type="date" x-model="order.deadline" required
                                   class="w-full px-3.5 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2"
                                   :class="errors.deadline ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <p x-show="errors.deadline" class="text-xs text-red-600 font-medium mt-1" x-text="errors.deadline"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="catatan" class="block text-sm font-semibold text-[#111827] mb-1.5">Catatan Pesanan</label>
                            <textarea id="catatan" x-model="order.catatan" rows="2"
                                      placeholder="Catatan umum produksi, jadwal pengiriman yang diinginkan, atau instruksi khusus..."
                                      class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] resize-none"></textarea>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SECTION 2: Multi-Item Konfigurator Silver & Gold -->
            <section class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">
                            2. Konfigurator Item Pesanan
                            <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-[#005BB5]/10 text-[#005BB5] tabular-nums"
                                  x-text="items.length + ' Item'"></span>
                        </h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">Tambahkan satu atau beberapa varian paket, jenis print, bahan, logo, kerah, dan ukuran.</p>
                    </div>
                    <button type="button" @click="addItem()"
                            class="inline-flex items-center justify-center px-3.5 py-2 text-xs font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm shrink-0">
                        <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                        Tambah Item
                    </button>
                </div>

                <!-- Item Cards Loop -->
                <template x-for="(item, idx) in items" :key="item.uid">
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <!-- Item Card Header -->
                        <div class="px-5 py-3.5 bg-[#FAFAFA] border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-[#111827] text-white text-xs font-bold tabular-nums"
                                      x-text="idx + 1"></span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-bold text-[#111827]" x-text="getPackage(item.package_code)?.name || 'Paket'"></span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border"
                                              :class="item.package_code === 'gold' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                              x-text="item.print_type === 'full_print' ? 'Full Print' : 'Half Print'"></span>
                                        <span class="text-xs font-semibold text-[#4B5563] tabular-nums"
                                              x-text="calcItem(item).quantity + ' pcs'"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-extrabold text-[#005BB5] tabular-nums"
                                      x-text="formatRupiah(calcItem(item).subtotal)"></span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="duplicateItem(idx)"
                                            class="inline-flex items-center justify-center h-8 px-2.5 rounded-lg bg-white border border-gray-300 text-xs font-semibold text-[#4B5563] hover:text-[#111827] hover:bg-gray-50 transition-colors"
                                            title="Duplikat item">
                                        <i class="fa-regular fa-copy mr-1 text-[11px]" aria-hidden="true"></i>
                                        Salin
                                    </button>
                                    <button type="button" x-show="items.length > 1" @click="removeItem(idx)"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition-colors"
                                            title="Hapus item" aria-label="Hapus item">
                                        <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 space-y-5">
                            <!-- Row 1: Paket & Jenis Print -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Paket Selection -->
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Pilih Paket <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <template x-for="pkg in catalog.packages" :key="pkg.code">
                                            <button type="button"
                                                    @click="selectPackage(item, pkg.code)"
                                                    class="text-left p-3 rounded-xl border transition-all"
                                                    :class="item.package_code === pkg.code
                                                        ? (pkg.code === 'gold'
                                                            ? 'border-amber-500 bg-amber-50/70 ring-2 ring-amber-400/40'
                                                            : 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/25')
                                                        : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="text-sm font-bold text-[#111827]" x-text="pkg.name"></span>
                                                    <span class="h-4 w-4 rounded-full border flex items-center justify-center shrink-0"
                                                          :class="item.package_code === pkg.code ? 'border-[#005BB5] bg-[#005BB5] text-white' : 'border-gray-400'">
                                                        <i x-show="item.package_code === pkg.code" class="fa-solid fa-check text-[9px]" aria-hidden="true"></i>
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-[#4B5563] mt-1 tabular-nums">
                                                    Mulai <span class="font-semibold text-[#111827]" x-text="formatRupiah(pkg.half_print_price)"></span>
                                                </p>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Jenis Print Selection -->
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Jenis Print <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <button type="button" @click="item.print_type = 'half_print'"
                                                class="text-left p-3 rounded-xl border transition-all"
                                                :class="item.print_type === 'half_print'
                                                    ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/25'
                                                    : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                            <span class="text-sm font-bold text-[#111827] block">Half Print</span>
                                            <span class="text-xs font-semibold text-[#005BB5] tabular-nums mt-0.5 block"
                                                  x-text="formatRupiah(getPackage(item.package_code)?.half_print_price || 0) + '/pcs'"></span>
                                        </button>
                                        <button type="button" @click="item.print_type = 'full_print'"
                                                class="text-left p-3 rounded-xl border transition-all"
                                                :class="item.print_type === 'full_print'
                                                    ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/25'
                                                    : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                            <span class="text-sm font-bold text-[#111827] block">Full Print</span>
                                            <span class="text-xs font-semibold text-[#005BB5] tabular-nums mt-0.5 block"
                                                  x-text="formatRupiah(getPackage(item.package_code)?.full_print_price || 0) + '/pcs'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 2: Tipe Bahan & Nama Bahan -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Tipe Bahan <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <template x-for="mt in catalog.material_types" :key="mt.code">
                                            <button type="button"
                                                    @click="selectMaterialType(item, mt.key)"
                                                    class="text-left px-3.5 py-2.5 rounded-lg border transition-all"
                                                    :class="item.material_type === mt.key
                                                        ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/20'
                                                        : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                                <span class="text-sm font-bold text-[#111827] block" x-text="mt.name"></span>
                                                <span class="text-xs text-[#4B5563] tabular-nums"
                                                      x-text="mt.price_delta > 0 ? '+' + formatRupiah(mt.price_delta) + '/pcs' : 'Gratis (+Rp 0)'"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Nama Bahan <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="item.material_name"
                                            class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                        <template x-for="mat in getMaterialsForType(item.material_type)" :key="mat.code">
                                            <option :value="mat.name" x-text="mat.name + (mat.price_delta > 0 ? ' (+' + formatRupiah(mat.price_delta) + ')' : '')"></option>
                                        </template>
                                    </select>
                                    <p class="text-[11px] text-[#4B5563] mt-1">
                                        Menampilkan pilihan kain khusus <span class="font-semibold text-[#111827]" x-text="'Tipe ' + item.material_type"></span>.
                                    </p>
                                </div>
                            </div>

                            <!-- Row 3: Logo, Kerah (Gold only), Kancing (Gold only) -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-gray-100">
                                <!-- Logo -->
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Tambahan Logo
                                    </label>
                                    <select x-model="item.logo_type"
                                            class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                        <template x-for="lg in getAllowedLogos(item.package_code)" :key="lg.code">
                                            <option :value="lg.key"
                                                    x-text="lg.name + (lg.price_delta > 0 ? ' (+' + formatRupiah(lg.price_delta) + '/pcs)' : ' (+Rp 0)')"></option>
                                        </template>
                                    </select>
                                    <p class="text-[11px] text-[#4B5563] mt-1"
                                       x-text="item.package_code === 'gold' ? 'Paket Gold mendukung Logo Rubber.' : 'Paket Silver mendukung Logo Bordir.'"></p>
                                </div>

                                <!-- Tipe Kerah (Gold ONLY) -->
                                <div x-show="getPackage(item.package_code)?.allow_collar_options" x-cloak>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Tipe Kerah <span class="text-amber-700">(Gold)</span>
                                    </label>
                                    <select x-model="item.collar_type"
                                            class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                        <template x-for="col in catalog.collars" :key="col.code">
                                            <option :value="col.key"
                                                    x-text="col.name + (col.price_delta > 0 ? ' (+' + formatRupiah(col.price_delta) + '/pcs)' : ' (+Rp 0)')"></option>
                                        </template>
                                    </select>
                                </div>

                                <!-- Tambahan Kancing (Gold ONLY) -->
                                <div x-show="getPackage(item.package_code)?.allow_button_option" x-cloak>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                        Tambahan Kancing <span class="text-amber-700">(Gold)</span>
                                    </label>
                                    <label class="flex items-start gap-2.5 px-3.5 py-2.5 rounded-lg border cursor-pointer transition-colors"
                                           :class="item.has_button ? 'border-[#005BB5] bg-blue-50/60' : 'border-gray-500 bg-white hover:bg-[#FAFAFA]'">
                                        <input type="checkbox" x-model="item.has_button"
                                               class="mt-0.5 h-4 w-4 rounded border-gray-400 text-[#005BB5] focus:ring-[#005BB5]">
                                        <span class="text-xs leading-snug">
                                            <span class="font-bold text-[#111827] block">
                                                Tambah Kancing (<span class="tabular-nums text-[#005BB5]" x-text="'+' + formatRupiah(getButtonOptionPrice())"></span>)
                                            </span>
                                            <span class="text-[11px] text-[#4B5563]">Berlaku untuk semua pilihan kerah Gold.</span>
                                        </span>
                                    </label>
                                </div>

                                <!-- Subtle info hint for Silver so layout stays clean -->
                                <div x-show="!getPackage(item.package_code)?.allow_collar_options" class="md:col-span-2 flex items-center">
                                    <div class="w-full px-3.5 py-2.5 rounded-lg bg-[#FAFAFA] border border-gray-200 text-xs text-[#4B5563] flex items-center gap-2">
                                        <i class="fa-solid fa-circle-info text-gray-400 shrink-0" aria-hidden="true"></i>
                                        <span>Opsi variasi kerah Wangky &amp; tambahan kancing hanya tersedia pada <strong class="text-[#111827]">Paket Gold</strong>.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 4: Rincian Ukuran & Jumlah -->
                            <div class="pt-3 border-t border-gray-100 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563]">
                                        Rincian Ukuran &amp; Jumlah Pcs <span class="text-red-500">*</span>
                                    </label>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold tabular-nums border"
                                          :class="calcItem(item).quantity > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                                          x-text="'Total Item: ' + calcItem(item).quantity + ' pcs'"></span>
                                </div>

                                <!-- Standard Sizes Grid (S, M, L, XL, XXL) -->
                                <div class="grid grid-cols-5 gap-2.5">
                                    <template x-for="sz in catalog.default_sizes" :key="sz">
                                        <div class="bg-[#FAFAFA] border border-gray-200 rounded-lg p-2 text-center">
                                            <label class="block text-xs font-bold text-[#111827] mb-1" x-text="sz"></label>
                                            <input type="number" min="0" step="1"
                                                   x-model.number="item.standard_sizes[sz]"
                                                   @input="sanitizeSizeQty(item.standard_sizes, sz)"
                                                   class="w-full px-2 py-1.5 bg-white border border-gray-500 rounded-md text-center text-base sm:text-sm font-bold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Row 5: Catatan Spesifikasi Item -->
                            <div class="pt-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">Catatan Spesifikasi Item</label>
                                <input type="text" x-model="item.spec_notes"
                                       placeholder="Contoh: Warna navy-gold, lengan panjang untuk kiper, patch sponsor di dada..."
                                       class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            </div>

                            <!-- Row 6: Live Transparent Per-Component Price Breakdown -->
                            <div class="bg-[#FAFAFA] border border-gray-200 rounded-xl p-4 space-y-2.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#4B5563]">
                                    Rincian Harga Item #<span x-text="idx + 1"></span> (per pcs)
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs tabular-nums">
                                    <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                        <span class="text-[10px] text-[#4B5563] block">Harga Dasar</span>
                                        <span class="font-bold text-[#111827]" x-text="formatRupiah(calcItem(item).base_price)"></span>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                        <span class="text-[10px] text-[#4B5563] block" x-text="'Bahan (Tipe ' + item.material_type + ')'"></span>
                                        <span class="font-bold" :class="calcItem(item).material_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                              x-text="'+' + formatRupiah(calcItem(item).material_fee)"></span>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                        <span class="text-[10px] text-[#4B5563] block">Logo</span>
                                        <span class="font-bold" :class="calcItem(item).logo_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                              x-text="'+' + formatRupiah(calcItem(item).logo_fee)"></span>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                        <span class="text-[10px] text-[#4B5563] block">Kerah</span>
                                        <span class="font-bold" :class="calcItem(item).collar_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                              x-text="'+' + formatRupiah(calcItem(item).collar_fee)"></span>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2 col-span-2 sm:col-span-1">
                                        <span class="text-[10px] text-[#4B5563] block">Kancing</span>
                                        <span class="font-bold" :class="calcItem(item).button_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                              x-text="'+' + formatRupiah(calcItem(item).button_fee)"></span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-200 text-xs tabular-nums">
                                    <span class="text-[#4B5563]">
                                        Harga/pcs <strong class="text-[#111827]" x-text="formatRupiah(calcItem(item).unit_price)"></strong>
                                        &times; <strong class="text-[#111827]" x-text="calcItem(item).quantity + ' pcs'"></strong>
                                    </span>
                                    <span class="text-sm font-extrabold text-[#111827]">
                                        Subtotal: <span class="text-[#005BB5]" x-text="formatRupiah(calcItem(item).subtotal)"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <button type="button" @click="addItem()"
                        class="w-full py-3 rounded-xl border-2 border-dashed border-gray-300 text-sm font-bold text-[#005BB5] hover:border-[#005BB5] hover:bg-blue-50/40 transition-colors">
                    <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                    Tambah Varian / Item Pesanan Lain
                </button>
            </section>
        </div>

        <!-- RIGHT COLUMN: Sticky Financial & Payment Summary -->
        <aside class="xl:col-span-4 xl:sticky xl:top-20 space-y-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 bg-[#FAFAFA]">
                    <h2 class="text-base font-bold text-[#111827]">Ringkasan Keuangan &amp; Pembayaran</h2>
                    <p class="text-xs text-[#4B5563] mt-0.5">Kalkulasi live — dihitung ulang penuh oleh server saat disimpan.</p>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Mini Item Breakdown -->
                    <div class="space-y-2 pb-3 border-b border-gray-200">
                        <template x-for="(item, idx) in items" :key="item.uid">
                            <div class="flex items-start justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[#111827] truncate">
                                        #<span x-text="idx + 1"></span>
                                        <span x-text="getPackage(item.package_code)?.name || item.package_code"></span>
                                        &middot; <span x-text="item.print_type === 'full_print' ? 'Full' : 'Half'"></span>
                                    </p>
                                    <p class="text-[11px] text-[#4B5563] tabular-nums">
                                        <span x-text="item.material_name"></span> &middot;
                                        <span x-text="calcItem(item).quantity"></span> pcs &times;
                                        <span x-text="formatRupiah(calcItem(item).unit_price)"></span>
                                    </p>
                                </div>
                                <span class="font-bold text-[#111827] tabular-nums shrink-0"
                                      x-text="formatRupiah(calcItem(item).subtotal)"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Totals -->
                    <div class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between text-[#4B5563]">
                            <span>Total Kuantitas</span>
                            <span class="font-bold text-[#111827] tabular-nums" x-text="summary.total_qty + ' pcs'"></span>
                        </div>
                        <div class="flex items-center justify-between text-[#4B5563]">
                            <span>Subtotal Semua Item</span>
                            <span class="font-bold text-[#111827] tabular-nums" x-text="formatRupiah(summary.subtotal_items)"></span>
                        </div>
                    </div>

                    <!-- Diskon & Biaya Tambahan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-3 pt-2 border-t border-gray-100">
                        <div>
                            <label for="discount_amount" class="block text-xs font-semibold text-[#111827] mb-1">Diskon (Rp)</label>
                            <input id="discount_amount" type="text" inputmode="numeric"
                                   :value="formatInputRupiah(order.discount_amount)"
                                   @input="order.discount_amount = parseRupiahInput($event.target.value); $event.target.value = formatInputRupiah(order.discount_amount)"
                                   placeholder="Rp 0"
                                   class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-semibold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <p x-show="order.discount_amount > (summary.subtotal_items + order.additional_fee)" x-cloak
                               class="text-[11px] text-red-600 font-medium mt-1">
                                Diskon melebihi subtotal + biaya tambahan.
                            </p>
                        </div>
                        <div>
                            <label for="additional_fee" class="block text-xs font-semibold text-[#111827] mb-1">Biaya Tambahan (Rp)</label>
                            <input id="additional_fee" type="text" inputmode="numeric"
                                   :value="formatInputRupiah(order.additional_fee)"
                                   @input="order.additional_fee = parseRupiahInput($event.target.value); $event.target.value = formatInputRupiah(order.additional_fee)"
                                   placeholder="Rp 0"
                                   class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-semibold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>
                    </div>

                    <!-- Grand Total -->
                    <div class="p-4 rounded-xl bg-[#111827] text-white flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-gray-300 font-semibold block">Total Pesanan</span>
                            <span class="text-[11px] text-gray-400">Subtotal &minus; Diskon + Tambahan</span>
                        </div>
                        <span class="text-xl font-extrabold tabular-nums" x-text="formatRupiah(summary.total_tagihan)"></span>
                    </div>

                    <!-- DP / Pembayaran Awal -->
                    <div class="space-y-3 pt-2 border-t border-gray-100">
                        <div class="flex items-center justify-between gap-2">
                            <label for="dp_amount" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563]">
                                DP / Pembayaran Awal
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="order.dp = 0"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded border border-gray-300 bg-white text-[#4B5563] hover:bg-gray-50">0%</button>
                                <button type="button" @click="order.dp = Math.round(summary.total_tagihan * 0.5)"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded border border-gray-300 bg-white text-[#4B5563] hover:bg-gray-50">50%</button>
                                <button type="button" @click="order.dp = summary.total_tagihan"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded border border-blue-200 bg-blue-50 text-[#005BB5] hover:bg-blue-100">Lunas</button>
                            </div>
                        </div>
                        <input id="dp_amount" type="text" inputmode="numeric"
                               :value="formatInputRupiah(order.dp)"
                               @input="order.dp = parseRupiahInput($event.target.value); $event.target.value = formatInputRupiah(order.dp)"
                               placeholder="Rp 0"
                               class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm font-bold text-[#111827] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        <p x-show="order.dp > summary.total_tagihan" x-cloak
                           class="text-[11px] text-red-600 font-medium">
                            DP tidak boleh melebihi total pesanan.
                        </p>

                        <!-- Payment Metadata (visible when DP > 0) -->
                        <div x-show="order.dp > 0" x-cloak class="space-y-3 p-3.5 rounded-xl bg-[#FAFAFA] border border-gray-200">
                            <div>
                                <label for="payment_method" class="block text-xs font-semibold text-[#111827] mb-1">Metode Pembayaran</label>
                                <select id="payment_method" x-model="order.payment_method"
                                        class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                                    <option value="bank_transfer">Transfer Bank</option>
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="qris">QRIS</option>
                                    <option value="e_wallet">E-Wallet</option>
                                </select>
                            </div>
                            <div>
                                <label for="payment_date" class="block text-xs font-semibold text-[#111827] mb-1">Tanggal Pembayaran</label>
                                <input id="payment_date" type="date" x-model="order.payment_date"
                                       class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            </div>
                            <div>
                                <label for="payment_notes" class="block text-xs font-semibold text-[#111827] mb-1">Catatan Pembayaran</label>
                                <input id="payment_notes" type="text" x-model="order.payment_notes"
                                       placeholder="Mis. Transfer BCA a.n. Budi"
                                       class="w-full px-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            </div>
                        </div>
                    </div>

                    <!-- Sisa Pembayaran & Status Preview -->
                    <div class="p-4 rounded-xl bg-[#FAFAFA] border border-gray-200 space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-semibold text-[#4B5563]">Sisa Pembayaran</span>
                            <span class="font-extrabold tabular-nums"
                                  :class="summary.sisa_tagihan > 0 ? 'text-rose-600' : 'text-emerald-700'"
                                  x-text="formatRupiah(summary.sisa_tagihan)"></span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[#4B5563]">Estimasi Status Pembayaran</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                  :class="summary.status_pembayaran === 'Lunas'
                                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                      : (summary.status_pembayaran === 'DP'
                                          ? 'bg-amber-50 text-amber-700 border-amber-200'
                                          : 'bg-red-50 text-red-700 border-red-200')"
                                  x-text="summary.status_pembayaran"></span>
                        </div>
                    </div>

                    <!-- Submit Actions -->
                    <div class="pt-2 space-y-2">
                        <button type="submit" :disabled="submitting"
                                class="w-full inline-flex items-center justify-center px-5 py-3 text-sm font-bold text-white bg-[#005BB5] rounded-xl hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            <i x-show="submitting" x-cloak class="fa-solid fa-spinner fa-spin mr-2 text-xs" aria-hidden="true"></i>
                            <span x-text="submitting ? 'Memvalidasi & Menyimpan...' : 'Simpan Pesanan'">Simpan Pesanan</span>
                        </button>
                        <a href="<?= e(route('orders.index')) ?>"
                           class="w-full inline-flex items-center justify-center px-4 py-2.5 text-xs font-semibold text-[#4B5563] bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors">
                            Batal
                        </a>
                    </div>
                </div>
            </div>
        </aside>
    </form>

    <!-- Inline Add New Customer Modal -->
    <template x-teleport="body">
        <div x-show="customerModalOpen" x-cloak
             role="dialog" aria-modal="true" aria-labelledby="new-customer-modal-title"
             @keydown.escape.window="customerModalOpen = false"
             class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-900/50"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div @click.outside="customerModalOpen = false"
                 class="bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90dvh] flex flex-col overflow-hidden border border-gray-200">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-white shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="h-8 w-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center">
                            <i class="fa-solid fa-user-plus text-emerald-700 text-xs" aria-hidden="true"></i>
                        </div>
                        <h3 id="new-customer-modal-title" class="text-base font-bold text-[#111827]">Tambah Pelanggan Baru</h3>
                    </div>
                    <button type="button" @click="customerModalOpen = false"
                            class="h-8 w-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center"
                            aria-label="Tutup modal">
                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5 space-y-4">
                    <!-- Duplicate Prevention Guard -->
                    <div x-show="possibleDuplicateCustomer" x-cloak
                         class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                        <div class="flex items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <div class="flex-1">
                                <p class="font-bold">Pelanggan serupa sudah terdaftar</p>
                                <p class="mt-0.5">
                                    <span class="font-semibold" x-text="possibleDuplicateCustomer?.company_name"></span>
                                    (<span class="font-mono" x-text="possibleDuplicateCustomer?.phone"></span>)
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="selectCustomer(possibleDuplicateCustomer); customerModalOpen = false"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-amber-900 bg-white border border-amber-300 rounded-lg hover:bg-amber-100 transition-colors">
                            Gunakan Pelanggan Ini Saja
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1">
                                Nama Perusahaan / Pelanggan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" x-model="customerForm.company_name" x-ref="newCustomerName"
                                   placeholder="Contoh: FC Nusantara / CV Maju Bersama"
                                   class="w-full px-3.5 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2"
                                   :class="customerErrors.company_name ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <p x-show="customerErrors.company_name" class="text-xs text-red-600 font-medium mt-1" x-text="customerErrors.company_name"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1">Narahubung</label>
                            <input type="text" x-model="customerForm.contact_person" placeholder="Nama PIC / Pemesan"
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                            <p x-show="customerErrors.contact_person" class="text-xs text-red-600 font-medium mt-1" x-text="customerErrors.contact_person"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1">
                                Telepon / WhatsApp <span class="text-red-500">*</span>
                            </label>
                            <input type="text" x-model="customerForm.phone" placeholder="08xxxxxxxxxx"
                                   class="w-full px-3.5 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2"
                                   :class="customerErrors.phone ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <p x-show="customerErrors.phone" class="text-xs text-red-600 font-medium mt-1" x-text="customerErrors.phone"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1">Email</label>
                            <input type="email" x-model="customerForm.email" placeholder="email@contoh.com"
                                   class="w-full px-3.5 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2"
                                   :class="customerErrors.email ? 'border-red-500 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <p x-show="customerErrors.email" class="text-xs text-red-600 font-medium mt-1" x-text="customerErrors.email"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1">Kota / Kabupaten</label>
                            <input type="text" x-model="customerForm.city" placeholder="Contoh: Bandung"
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1">Alamat</label>
                            <textarea x-model="customerForm.address" rows="2" placeholder="Alamat lengkap pengiriman / domisili"
                                      class="w-full px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] resize-none"></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-6 py-4 border-t border-gray-200 bg-[#FAFAFA] shrink-0">
                    <button type="button" @click="customerModalOpen = false"
                            class="px-4 py-2 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="button" @click="submitNewCustomer()" :disabled="customerSubmitting"
                            class="inline-flex items-center justify-center px-5 py-2 text-sm font-bold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors shadow-sm disabled:opacity-50">
                        <i x-show="customerSubmitting" x-cloak class="fa-solid fa-spinner fa-spin mr-2 text-xs" aria-hidden="true"></i>
                        <span x-text="customerSubmitting ? 'Menyimpan...' : 'Simpan & Pilih'">Simpan &amp; Pilih</span>
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
window.__ORDER_BUILDER_DATA__ = {
    customers: <?= json_encode($customers, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
    catalog: <?= json_encode($pricingCatalog, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
    today: <?= json_encode(date('Y-m-d')) ?>,
    defaultDeadline: <?= json_encode(date('Y-m-d', strtotime('+14 days'))) ?>
};

function manualOrderBuilder() {
    const boot = window.__ORDER_BUILDER_DATA__;
    const catalog = boot.catalog || { packages: [], material_types: [], material_names: [], logos: [], collars: [], buttons: [], default_sizes: ['S', 'M', 'L', 'XL', 'XXL'] };
    let uidCounter = 1;
    let searchDebounceTimer = null;

    const createDefaultItem = () => {
        const defaultPkg = catalog.packages[0]?.code || 'silver';
        const defaultMatType = catalog.material_types[0]?.key || 'A';
        const mats = catalog.material_names.filter(m => m.material_type === defaultMatType);
        const defaultMatName = mats[0]?.name || '';
        const stdSizes = {};
        (catalog.default_sizes || ['S', 'M', 'L', 'XL', 'XXL']).forEach(sz => { stdSizes[sz] = 0; });

        return {
            uid: uidCounter++,
            package_code: defaultPkg,
            print_type: 'half_print',
            material_type: defaultMatType,
            material_name: defaultMatName,
            logo_type: 'none',
            collar_type: 'none',
            has_button: false,
            standard_sizes: stdSizes,
            spec_notes: ''
        };
    };

    return {
        catalog,
        customersList: Array.isArray(boot.customers) ? boot.customers : [],
        customerQuery: '',
        customerDropdownOpen: false,
        searchingCustomers: false,
        customerModalOpen: false,
        customerSubmitting: false,
        customerForm: { company_name: '', contact_person: '', phone: '', email: '', city: '', address: '' },
        customerErrors: {},

        order: {
            customer_id: '',
            nama_team: '',
            jenis_apparel: 'Jersey Custom',
            tanggal_masuk: boot.today,
            deadline: boot.defaultDeadline,
            discount_amount: 0,
            additional_fee: 0,
            dp: 0,
            payment_method: 'bank_transfer',
            payment_date: boot.today,
            payment_notes: '',
            catatan: ''
        },

        items: [createDefaultItem()],
        submitting: false,
        formError: '',
        errors: {},

        get selectedCustomer() {
            if (!this.order.customer_id) return null;
            return this.customersList.find(c => String(c.id) === String(this.order.customer_id)) || null;
        },

        get filteredCustomers() {
            const q = (this.customerQuery || '').trim().toLowerCase();
            if (!q) return this.customersList.slice(0, 25);
            return this.customersList.filter(c => {
                return (c.company_name || '').toLowerCase().includes(q)
                    || (c.contact_person || '').toLowerCase().includes(q)
                    || (c.phone || '').toLowerCase().includes(q)
                    || (c.city || '').toLowerCase().includes(q);
            }).slice(0, 30);
        },

        get possibleDuplicateCustomer() {
            const phoneDigits = (this.customerForm.phone || '').replace(/[^0-9]/g, '');
            const compName = (this.customerForm.company_name || '').trim().toLowerCase();
            if (phoneDigits.length < 6 && compName.length < 3) return null;

            return this.customersList.find(c => {
                const cDigits = (c.phone || '').replace(/[^0-9]/g, '');
                const cName = (c.company_name || '').trim().toLowerCase();
                if (phoneDigits.length >= 6 && cDigits && cDigits === phoneDigits) return true;
                if (compName.length >= 3 && cName === compName) return true;
                return false;
            }) || null;
        },

        get summary() {
            let subtotalItems = 0;
            let totalQty = 0;
            for (const item of this.items) {
                const calc = this.calcItem(item);
                subtotalItems += calc.subtotal;
                totalQty += calc.quantity;
            }
            const discount = Math.max(0, Number(this.order.discount_amount) || 0);
            const additional = Math.max(0, Number(this.order.additional_fee) || 0);
            const totalTagihan = Math.max(0, Math.round((subtotalItems - discount + additional) * 100) / 100);
            const dp = Math.max(0, Number(this.order.dp) || 0);
            const sisa = Math.max(0, Math.round((totalTagihan - dp) * 100) / 100);

            let statusPembayaran = 'Belum DP';
            if (dp > 0) {
                statusPembayaran = (totalTagihan > 0 && sisa <= 0) ? 'Lunas' : 'DP';
            }

            return {
                total_qty: totalQty,
                subtotal_items: Math.round(subtotalItems * 100) / 100,
                total_tagihan: totalTagihan,
                sisa_tagihan: sisa,
                status_pembayaran: statusPembayaran
            };
        },

        onCustomerSearchInput() {
            this.customerDropdownOpen = true;
            const q = (this.customerQuery || '').trim();
            if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
            if (q.length < 2) return;

            searchDebounceTimer = setTimeout(async () => {
                this.searchingCustomers = true;
                try {
                    const url = CrudHelpers.resolveUrl('/customers/search?q=' + encodeURIComponent(q));
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (res.ok) {
                        const ct = res.headers.get('content-type') || '';
                        if (ct.includes('application/json')) {
                            const json = await res.json();
                            const fetched = Array.isArray(json) ? json : (json.data || json.customers || []);
                            fetched.forEach(fc => {
                                if (!this.customersList.some(existing => String(existing.id) === String(fc.id))) {
                                    this.customersList.push(fc);
                                }
                            });
                        }
                    }
                } catch (_) {
                    // Gracefully fall back to pre-loaded customers list
                } finally {
                    this.searchingCustomers = false;
                }
            }, 250);
        },

        selectCustomer(cust) {
            if (!cust) return;
            this.order.customer_id = cust.id;
            this.customerQuery = '';
            this.customerDropdownOpen = false;
            delete this.errors.customer_id;
        },

        clearSelectedCustomer() {
            this.order.customer_id = '';
            this.customerQuery = '';
            this.customerDropdownOpen = true;
            this.$nextTick(() => this.$refs.customerSearchInput?.focus());
        },

        openCustomerModal(prefillName = '') {
            this.customerForm = {
                company_name: prefillName || '',
                contact_person: '',
                phone: '',
                email: '',
                city: '',
                address: ''
            };
            this.customerErrors = {};
            this.customerModalOpen = true;
            this.$nextTick(() => this.$refs.newCustomerName?.focus());
        },

        async submitNewCustomer() {
            this.customerSubmitting = true;
            this.customerErrors = {};
            try {
                const res = await CrudHelpers.submitJson('/customers', 'POST', this.customerForm);
                if (res.data) {
                    this.customersList.unshift(res.data);
                    this.selectCustomer(res.data);
                }
                CrudHelpers.showToast(res.message || 'Pelanggan baru berhasil ditambahkan.', 'success', false);
                this.customerModalOpen = false;
            } catch (err) {
                if (err.status === 422 && err.errors) {
                    Object.keys(err.errors).forEach(k => {
                        this.customerErrors[k] = Array.isArray(err.errors[k]) ? err.errors[k][0] : err.errors[k];
                    });
                    if (err.data?.duplicate && !this.customersList.some(c => String(c.id) === String(err.data.duplicate.id))) {
                        this.customersList.push(err.data.duplicate);
                    }
                    if (err.data?.message) {
                        CrudHelpers.showToast(err.data.message, 'warning', false);
                    }
                } else {
                    CrudHelpers.showToast(err.data?.message || 'Gagal menambahkan pelanggan baru.', 'error', false);
                }
            } finally {
                this.customerSubmitting = false;
            }
        },

        getPackage(code) {
            return this.catalog.packages.find(p => p.code === code) || null;
        },

        getMaterialsForType(matTypeKey) {
            return this.catalog.material_names.filter(m => m.material_type === matTypeKey);
        },

        getAllowedLogos(packageCode) {
            const pkg = this.getPackage(packageCode);
            return this.catalog.logos.filter(lg => {
                if (lg.key === 'none') return true;
                if (lg.key === 'bordir') return Boolean(pkg?.allow_embroidery_logo);
                if (lg.key === 'rubber') return Boolean(pkg?.allow_rubber_logo);
                return !lg.package_code || lg.package_code === packageCode;
            });
        },

        getButtonOptionPrice() {
            const btn = this.catalog.buttons.find(b => b.code === 'button_kancing') || this.catalog.buttons[0];
            return Number(btn?.price_delta || 0);
        },

        selectPackage(item, packageCode) {
            item.package_code = packageCode;
            const pkg = this.getPackage(packageCode);
            if (!pkg) return;

            if (!pkg.allow_embroidery_logo && item.logo_type === 'bordir') {
                item.logo_type = 'none';
            }
            if (!pkg.allow_rubber_logo && item.logo_type === 'rubber') {
                item.logo_type = 'none';
            }
            if (!pkg.allow_collar_options) {
                item.collar_type = 'none';
            }
            if (!pkg.allow_button_option) {
                item.has_button = false;
            }
        },

        selectMaterialType(item, matTypeKey) {
            item.material_type = matTypeKey;
            const allowed = this.getMaterialsForType(matTypeKey);
            if (!allowed.some(m => m.name === item.material_name)) {
                item.material_name = allowed[0]?.name || '';
            }
        },

        sanitizeSizeQty(map, key) {
            const parsed = parseInt(map[key], 10);
            map[key] = Number.isNaN(parsed) || parsed < 0 ? 0 : parsed;
        },

        addItem() {
            this.items.push(createDefaultItem());
        },

        duplicateItem(idx) {
            const src = this.items[idx];
            const clone = JSON.parse(JSON.stringify(src));
            clone.uid = uidCounter++;
            this.items.splice(idx + 1, 0, clone);
        },

        removeItem(idx) {
            if (this.items.length <= 1) return;
            this.items.splice(idx, 1);
        },

        calcItem(item) {
            const pkg = this.getPackage(item.package_code);
            const basePrice = pkg
                ? Number(item.print_type === 'full_print' ? pkg.full_print_price : pkg.half_print_price)
                : 0;

            const mtOpt = this.catalog.material_types.find(m => m.key === item.material_type);
            const mnOpt = this.catalog.material_names.find(m => m.name === item.material_name);
            const materialFee = Number(mtOpt?.price_delta || 0) + Number(mnOpt?.price_delta || 0);

            const logoOpt = this.catalog.logos.find(l => l.key === item.logo_type);
            const logoFee = Number(logoOpt?.price_delta || 0);

            let collarFee = 0;
            if (pkg?.allow_collar_options) {
                const colOpt = this.catalog.collars.find(c => c.key === item.collar_type);
                collarFee = Number(colOpt?.price_delta || 0);
            }

            const buttonFee = (pkg?.allow_button_option && item.has_button)
                ? this.getButtonOptionPrice()
                : 0;

            let qty = 0;
            for (const sz of (this.catalog.default_sizes || ['S', 'M', 'L', 'XL', 'XXL'])) {
                qty += Math.max(0, parseInt(item.standard_sizes[sz], 10) || 0);
            }

            const unitPrice = Math.round((basePrice + materialFee + logoFee + collarFee + buttonFee) * 100) / 100;
            const subtotal = Math.round((unitPrice * qty) * 100) / 100;

            return {
                base_price: basePrice,
                material_fee: materialFee,
                logo_fee: logoFee,
                collar_fee: collarFee,
                button_fee: buttonFee,
                unit_price: unitPrice,
                quantity: qty,
                subtotal: subtotal
            };
        },

        buildSizesPayload(item) {
            const sizes = [];
            for (const sz of (this.catalog.default_sizes || ['S', 'M', 'L', 'XL', 'XXL'])) {
                const q = Math.max(0, parseInt(item.standard_sizes[sz], 10) || 0);
                if (q > 0) {
                    sizes.push({ size_label: sz, quantity: q });
                }
            }
            return sizes;
        },

        async submitOrder() {
            this.formError = '';
            this.errors = {};

            if (!this.order.customer_id) {
                this.errors.customer_id = 'Silakan pilih pelanggan terlebih dahulu.';
                this.formError = 'Pelanggan wajib dipilih.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const payloadItems = [];
            for (let i = 0; i < this.items.length; i++) {
                const item = this.items[i];
                const sizes = this.buildSizesPayload(item);
                const qty = sizes.reduce((acc, s) => acc + s.quantity, 0);
                if (qty < 1) {
                    this.formError = `Item #${i + 1} belum memiliki jumlah ukuran. Isi minimal 1 pcs pada rincian ukuran.`;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                payloadItems.push({
                    package_code: item.package_code,
                    print_type: item.print_type,
                    material_type: item.material_type,
                    material_name: item.material_name,
                    logo_type: item.logo_type,
                    collar_type: this.getPackage(item.package_code)?.allow_collar_options ? item.collar_type : 'none',
                    has_button: Boolean(this.getPackage(item.package_code)?.allow_button_option && item.has_button),
                    quantity: qty,
                    sizes: sizes,
                    spec_notes: item.spec_notes || ''
                });
            }

            if (this.order.discount_amount > (this.summary.subtotal_items + this.order.additional_fee)) {
                this.formError = 'Diskon tidak boleh melebihi subtotal item ditambah biaya tambahan.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            if (this.order.dp > this.summary.total_tagihan) {
                this.formError = 'DP / pembayaran awal tidak boleh melebihi total tagihan pesanan.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const payload = {
                customer_id: this.order.customer_id,
                nama_team: this.order.nama_team,
                jenis_apparel: this.order.jenis_apparel,
                tanggal_masuk: this.order.tanggal_masuk,
                deadline: this.order.deadline,
                discount_amount: this.order.discount_amount || 0,
                additional_fee: this.order.additional_fee || 0,
                dp: this.order.dp || 0,
                payment_method: this.order.payment_method || 'bank_transfer',
                payment_date: this.order.payment_date || boot.today,
                payment_notes: this.order.payment_notes || '',
                catatan: this.order.catatan || '',
                items: payloadItems
            };

            this.submitting = true;
            try {
                const res = await CrudHelpers.submitJson('/orders', 'POST', payload);
                CrudHelpers.showToast(res.message || 'Pesanan berhasil dibuat.', 'success', true);
                window.location.href = res.redirect_url || CrudHelpers.resolveUrl('/orders');
            } catch (err) {
                if (err.status === 422 && err.errors && Object.keys(err.errors).length > 0) {
                    Object.keys(err.errors).forEach(k => {
                        this.errors[k] = Array.isArray(err.errors[k]) ? err.errors[k][0] : err.errors[k];
                    });
                    this.formError = err.data?.message || Object.values(this.errors)[0] || 'Periksa kembali isian form pesanan.';
                } else {
                    this.formError = err.data?.message || 'Terjadi kesalahan saat menyimpan pesanan.';
                }
                CrudHelpers.showToast(this.formError, 'error', false);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } finally {
                this.submitting = false;
            }
        },

        formatRupiah(num) {
            const val = Math.round(Number(num) || 0);
            return 'Rp ' + val.toLocaleString('id-ID');
        },

        formatInputRupiah(val) {
            const num = Number(val) || 0;
            if (num <= 0) return '';
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        },

        parseRupiahInput(str) {
            const clean = String(str || '').replace(/[^0-9]/g, '');
            return clean === '' ? 0 : parseInt(clean, 10);
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
