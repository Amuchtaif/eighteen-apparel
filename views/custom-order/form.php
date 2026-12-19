<?php
$pricingCatalog = $pricingCatalog ?? [
    'packages'       => [],
    'material_types' => [],
    'material_names' => [],
    'logos'          => [],
    'collars'        => [],
    'buttons'        => [],
    'default_sizes'  => ['S', 'M', 'L', 'XL', 'XXL'],
];
$preselectedPackage = $preselectedPackage ?? null;
$oldItemsJson = old('items_json', '');

$minStartPrice = null;
foreach (($pricingCatalog['packages'] ?? []) as $pkgItem) {
    $half = (float) ($pkgItem['half_print_price'] ?? 0);
    if ($half > 0 && ($minStartPrice === null || $half < $minStartPrice)) {
        $minStartPrice = $half;
    }
}
$startPriceLabel = $minStartPrice !== null
    ? 'Rp ' . number_format($minStartPrice, 0, ',', '.')
    : 'Rp 130.000';

$uploadSlots = [
    ['id' => 'logo_files', 'key' => 'logo', 'label' => 'Logo Tim / Sponsor', 'hint' => 'PNG transparan, AI, atau CDR', 'icon' => 'fa-shield-halved'],
    ['id' => 'design_files', 'key' => 'design', 'label' => 'Referensi Desain', 'hint' => 'Sketsa, mockup, atau contoh jersey', 'icon' => 'fa-compass-drafting'],
    ['id' => 'color_files', 'key' => 'color', 'label' => 'Referensi Warna', 'hint' => 'Palet warna atau foto contoh', 'icon' => 'fa-palette'],
    ['id' => 'supporting_files', 'key' => 'supporting', 'label' => 'File Pendukung', 'hint' => 'Daftar nama pemain / size chart', 'icon' => 'fa-file-lines'],
];

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Formulir pemesanan custom apparel dan jersey printing EIGHTEEN. Konfigurasi Paket Silver &amp; Gold, pilih bahan, rincian ukuran standar, dan unggah referensi desain tim Anda.">
    <meta name="theme-color" content="#0B1220">
    <title>Studio Pemesanan Custom Apparel &mdash; EIGHTEEN</title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#111827',
                        muted: '#4B5563',
                        accent: '#005BB5',
                        accentHover: '#004891',
                        surface: '#FAFAFA',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        a, button { -webkit-tap-highlight-color: transparent; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid #005BB5;
            outline-offset: 2px;
        }
        .liquid-glass-header {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.56) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 1px 0 rgba(17, 24, 39, 0.06), 0 8px 24px -12px rgba(15, 23, 42, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        @media (prefers-reduced-motion: no-preference) {
            @keyframes fadeUp {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .reveal { animation: fadeUp 300ms cubic-bezier(0.22, 1, 0.36, 1) both; }
            .reveal-1 { animation-delay: 50ms; }
            .reveal-2 { animation-delay: 100ms; }
            .btn-press {
                transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 140ms cubic-bezier(0.2, 0, 0, 1);
            }
            .btn-press:not(:disabled):active { transform: scale(0.98); }
        }
    </style>
</head>
<body class="bg-[#FAFAFA] text-[#111827] font-sans antialiased min-h-[100dvh] flex flex-col justify-between overflow-x-clip selection:bg-[#005BB5]/15 selection:text-[#005BB5]"
      x-data="customOrderStudio()">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-[#111827] focus:text-white focus:px-4 focus:py-2.5 focus:rounded-lg focus:text-xs focus:font-semibold">
        Lewati ke formulir pemesanan
    </a>

    <!-- Sticky Studio Topbar (Liquid Glass) -->
    <header class="liquid-glass-header w-full sticky top-0 z-30 pt-[env(safe-area-inset-top)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="<?= e(url('/')) ?>" class="inline-flex items-center gap-2.5 min-h-[44px] focus-visible:rounded-lg">
                    <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="" aria-hidden="true" class="h-7 w-7 object-contain">
                    <span class="text-base font-extrabold tracking-[0.14em] text-[#111827]">EIGHTEEN</span>
                </a>
                <span class="hidden sm:inline-block h-4 w-px bg-gray-300" aria-hidden="true"></span>
                <span class="hidden sm:inline-block font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#4B5563]">
                    Custom Order Studio
                </span>
            </div>

            <!-- Compact Step Indicator (Desktop) -->
            <div class="hidden md:flex items-center gap-5 text-xs font-semibold">
                <div class="flex items-center gap-2" :class="step1Done ? 'text-[#005BB5]' : 'text-[#111827]'">
                    <span class="h-5 w-5 rounded-full flex items-center justify-center font-mono text-[10px]"
                          :class="step1Done ? 'bg-[#005BB5] text-white' : 'bg-gray-200 text-[#111827]'">
                        <template x-if="step1Done"><i class="fa-solid fa-check" aria-hidden="true"></i></template>
                        <template x-if="!step1Done"><span>1</span></template>
                    </span>
                    <span>Pemesan</span>
                </div>
                <span class="w-5 h-px bg-gray-300" aria-hidden="true"></span>
                <div class="flex items-center gap-2" :class="step2Done ? 'text-[#005BB5]' : 'text-[#4B5563]'">
                    <span class="h-5 w-5 rounded-full flex items-center justify-center font-mono text-[10px]"
                          :class="step2Done ? 'bg-[#005BB5] text-white' : 'bg-gray-200 text-[#4B5563]'">
                        <template x-if="step2Done"><i class="fa-solid fa-check" aria-hidden="true"></i></template>
                        <template x-if="!step2Done"><span>2</span></template>
                    </span>
                    <span>Spesifikasi</span>
                </div>
                <span class="w-5 h-px bg-gray-300" aria-hidden="true"></span>
                <div class="flex items-center gap-2" :class="totalFiles > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'">
                    <span class="h-5 w-5 rounded-full flex items-center justify-center font-mono text-[10px]"
                          :class="totalFiles > 0 ? 'bg-[#005BB5] text-white' : 'bg-gray-200 text-[#4B5563]'">
                        <template x-if="totalFiles > 0"><i class="fa-solid fa-check" aria-hidden="true"></i></template>
                        <template x-if="totalFiles === 0"><span>3</span></template>
                    </span>
                    <span>Referensi</span>
                </div>
            </div>

            <a href="<?= e(url('/')) ?>" class="inline-flex items-center gap-2 min-h-[40px] px-3 rounded-lg text-xs font-semibold text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
                <span>Beranda</span>
            </a>
        </div>
    </header>

    <!-- Editorial Intro Strip -->
    <section class="bg-white border-b border-gray-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 md:py-10 flex flex-col md:flex-row md:items-end md:justify-between gap-5 reveal">
            <div class="space-y-2 max-w-2xl">
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-[#005BB5]">
                    Formulir Spesifikasi Produksi
                </p>
                <h1 class="text-2xl sm:text-3xl lg:text-[34px] font-extrabold tracking-tight text-[#111827] leading-[1.15]">
                    Rancang Pesanan Custom Tim Anda.
                </h1>
                <p class="text-sm text-[#4B5563] leading-relaxed">
                    Konfigurasikan Paket Silver atau Paket Gold, pilih jenis print, bahan, variasi tambahan, serta rincian ukuran S&ndash;XXL. Total tagihan dihitung otomatis di sisi kanan.
                </p>
            </div>
            <div class="flex items-center gap-5 text-xs text-[#4B5563] border-t md:border-t-0 pt-4 md:pt-0 border-gray-200 shrink-0">
                <div>
                    <span class="font-mono text-[11px] uppercase tracking-wider text-[#4B5563] block">Harga Mulai</span>
                    <span class="font-bold text-sm text-[#111827] tabular-nums"><?= e($startPriceLabel) ?> / pcs</span>
                </div>
                <span class="h-7 w-px bg-gray-200" aria-hidden="true"></span>
                <div>
                    <span class="font-mono text-[11px] uppercase tracking-wider text-[#4B5563] block">Estimasi</span>
                    <span class="font-bold text-sm text-[#111827]">7&ndash;14 Hari Kerja</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Main 2-Column Studio Workspace -->
    <main id="main-content" class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 md:py-10 flex-1">

        <?php if (session_get('error')): ?>
            <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-3.5 rounded-xl text-xs font-semibold mb-6 flex items-start gap-2.5" role="alert">
                <i class="fa-solid fa-circle-exclamation text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                <span><?= e(session_get('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errors->any()): ?>
            <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-4 rounded-xl text-xs space-y-1.5 mb-6" role="alert">
                <div class="font-bold flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-red-600" aria-hidden="true"></i>
                    <span>Mohon perbaiki isian berikut:</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    <?php foreach ($errors->all() as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Client-side Validation Error Banner -->
        <div x-show="clientError" x-cloak
             class="bg-red-50 border border-red-300 text-red-800 px-4 py-3.5 rounded-xl text-xs font-semibold mb-6 flex items-start justify-between gap-3"
             role="alert">
            <div class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                <span x-text="clientError"></span>
            </div>
            <button type="button" @click="clientError = ''" aria-label="Tutup pesan kesalahan" class="text-red-600 hover:text-red-800 shrink-0">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

            <!-- Left Column: Interactive Order Form -->
            <form id="custom-order-form"
                  action="<?= e(route('custom-order.submit')) ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  @submit="handleSubmit($event)"
                  class="lg:col-span-8 space-y-6 reveal reveal-1">
                <?= csrf_field() ?>
                <input type="hidden" name="items_json" :value="itemsJsonPayload">

                <!-- Card 01: Data Pemesan -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">01</span>
                            <div>
                                <legend class="text-base font-bold text-[#111827] leading-tight">Data Pemesan</legend>
                                <p class="text-xs text-[#4B5563] mt-0.5">Kontak utama untuk konfirmasi desain &amp; rincian tagihan.</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-mono text-[#4B5563] shrink-0"><span class="text-red-700 font-bold">*</span> Wajib</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="nama_pemesan" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Lengkap <span class="text-red-700">*</span></label>
                            <input id="nama_pemesan" name="nama_pemesan" type="text" autocomplete="name" required x-model="namaPemesan"
                                   placeholder="Masukkan nama lengkap Anda"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="instansi_komunitas" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Instansi / Komunitas / Klub</label>
                            <input id="instansi_komunitas" name="instansi_komunitas" type="text" autocomplete="organization" x-model="instansi"
                                   placeholder="Masukkan nama instansi, klub, atau komunitas (opsional)"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div>
                            <label for="no_wa" class="block text-xs font-semibold text-[#111827] mb-1.5">Nomor WhatsApp <span class="text-red-700">*</span></label>
                            <input id="no_wa" name="no_wa" type="tel" inputmode="tel" autocomplete="tel" required x-model="noWa"
                                   placeholder="Masukkan nomor WhatsApp aktif"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm font-mono text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-[#111827] mb-1.5">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email')) ?>"
                                   placeholder="Masukkan alamat email aktif (opsional)"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="kota_kabupaten" class="block text-xs font-semibold text-[#111827] mb-1.5">Kota / Kabupaten Pengiriman</label>
                            <input id="kota_kabupaten" name="kota_kabupaten" type="text" autocomplete="address-level2" value="<?= e(old('kota_kabupaten')) ?>"
                                   placeholder="Masukkan kota atau kabupaten pengiriman"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>
                    </div>
                </fieldset>

                <!-- Card 02: Informasi Pesanan & Rincian Item Paket Silver / Gold -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">02</span>
                            <div>
                                <legend class="text-base font-bold text-[#111827] leading-tight">Informasi Pesanan &amp; Rincian Item</legend>
                                <p class="text-xs text-[#4B5563] mt-0.5">Konfigurasi multi-item Paket Silver &amp; Paket Gold dengan kalkulasi harga otomatis.</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#005BB5]/10 text-[#005BB5] tabular-nums shrink-0"
                              x-text="items.length + ' Item'">1 Item</span>
                    </div>

                    <!-- Order General Info -->
                    <div class="space-y-4">
                        <div>
                            <label for="nama_pesanan" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Pesanan / Tim <span class="text-red-700">*</span></label>
                            <input id="nama_pesanan" name="nama_pesanan" type="text" required x-model="namaPesanan"
                                   placeholder="Masukkan nama pesanan atau nama tim (misal: Home Kit 2026)"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="target_penggunaan" class="block text-xs font-semibold text-[#111827] mb-1.5">Target Tanggal Penggunaan</label>
                                <input id="target_penggunaan" name="target_penggunaan" type="date" min="<?= e(date('Y-m-d')) ?>" x-model="targetDate"
                                       class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                            </div>
                            <div class="flex items-end">
                                <p class="text-xs text-[#4B5563] leading-relaxed bg-[#FAFAFA] border border-gray-200 rounded-xl px-3.5 py-2.5 w-full">
                                    <i class="fa-regular fa-clock text-[#005BB5] mr-1.5" aria-hidden="true"></i>
                                    Kosongkan jika fleksibel (estimasi standar 14 hari dari pesanan masuk).
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="catatan_kebutuhan" class="block text-xs font-semibold text-[#111827] mb-1.5">Catatan Umum Pesanan</label>
                            <textarea id="catatan_kebutuhan" name="catatan_kebutuhan" rows="2"
                                      placeholder="Tambahkan catatan umum produksi, permintaan jadwal kirim, atau instruksi khusus tim..."
                                      class="w-full px-3.5 py-2.5 bg-white border border-gray-500 hover:border-gray-700 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors resize-y"><?= e(old('catatan_kebutuhan')) ?></textarea>
                        </div>
                    </div>

                    <!-- Multi-item Configurator Header -->
                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-[#111827]">Konfigurator Varian Item (Paket Silver &amp; Gold)</h2>
                            <p class="text-xs text-[#4B5563] mt-0.5">Tambahkan beberapa varian jika tim memiliki kombinasi paket, bahan, atau warna berbeda (misal: Pemain &amp; Kiper).</p>
                        </div>
                        <button type="button" @click="addItem()"
                                class="btn-press inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 text-xs font-bold text-white bg-[#005BB5] hover:bg-[#004891] rounded-xl transition-colors shrink-0">
                            <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                            Tambah Item
                        </button>
                    </div>

                    <!-- Item Cards Loop -->
                    <div class="space-y-5">
                        <template x-for="(item, idx) in items" :key="item.uid">
                            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                                <!-- Item Card Header -->
                                <div class="px-4 sm:px-5 py-3.5 bg-[#FAFAFA] border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-[#111827] text-white font-mono text-xs font-bold tabular-nums shrink-0"
                                              x-text="idx + 1"></span>
                                        <div class="min-w-0 flex items-center gap-2 flex-wrap">
                                            <span class="text-sm font-bold text-[#111827]" x-text="getPackage(item.package_code)?.name || 'Paket'"></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border"
                                                  :class="item.package_code === 'gold' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                                  x-text="item.print_type === 'full_print' ? 'Full Print' : 'Half Print'"></span>
                                            <span class="text-xs font-semibold text-[#4B5563] font-mono tabular-nums"
                                                  x-text="calcItem(item).quantity + ' pcs'"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-sm font-extrabold font-mono text-[#005BB5] tabular-nums"
                                              x-text="formatRupiah(calcItem(item).subtotal)"></span>
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="duplicateItem(idx)"
                                                    class="btn-press inline-flex items-center justify-center h-8 px-2.5 rounded-lg bg-white border border-gray-300 text-xs font-semibold text-[#4B5563] hover:text-[#111827] hover:bg-gray-50 transition-colors"
                                                    title="Duplikat item">
                                                <i class="fa-regular fa-copy mr-1 text-[11px]" aria-hidden="true"></i>
                                                Salin
                                            </button>
                                            <button type="button" x-show="items.length > 1" @click="removeItem(idx)"
                                                    class="btn-press inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition-colors"
                                                    title="Hapus item" aria-label="Hapus item">
                                                <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-4 sm:p-5 space-y-5">
                                    <!-- Row 1: Paket & Jenis Print -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <!-- Pilih Paket -->
                                        <div>
                                            <span class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Pilih Paket <span class="text-red-700">*</span>
                                            </span>
                                            <div class="grid grid-cols-2 gap-2.5">
                                                <template x-for="pkg in catalog.packages" :key="pkg.code">
                                                    <button type="button"
                                                            @click="selectPackage(item, pkg.code)"
                                                            class="btn-press text-left p-3 rounded-xl border transition-all"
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

                                        <!-- Jenis Print -->
                                        <div>
                                            <span class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Jenis Print <span class="text-red-700">*</span>
                                            </span>
                                            <div class="grid grid-cols-2 gap-2.5">
                                                <button type="button" @click="item.print_type = 'half_print'"
                                                        class="btn-press text-left p-3 rounded-xl border transition-all"
                                                        :class="item.print_type === 'half_print'
                                                            ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/25'
                                                            : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                                    <span class="text-sm font-bold text-[#111827] block">Half Print</span>
                                                    <span class="text-xs font-semibold text-[#005BB5] font-mono tabular-nums mt-0.5 block"
                                                          x-text="formatRupiah(getPackage(item.package_code)?.half_print_price || 0) + '/pcs'"></span>
                                                </button>
                                                <button type="button" @click="item.print_type = 'full_print'"
                                                        class="btn-press text-left p-3 rounded-xl border transition-all"
                                                        :class="item.print_type === 'full_print'
                                                            ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/25'
                                                            : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                                    <span class="text-sm font-bold text-[#111827] block">Full Print</span>
                                                    <span class="text-xs font-semibold text-[#005BB5] font-mono tabular-nums mt-0.5 block"
                                                          x-text="formatRupiah(getPackage(item.package_code)?.full_print_price || 0) + '/pcs'"></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Row 2: Tipe Bahan & Nama Bahan -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100">
                                        <div>
                                            <span class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Tipe Bahan <span class="text-red-700">*</span>
                                            </span>
                                            <div class="grid grid-cols-2 gap-2.5">
                                                <template x-for="mt in catalog.material_types" :key="mt.code">
                                                    <button type="button"
                                                            @click="selectMaterialType(item, mt.key)"
                                                            class="btn-press text-left px-3.5 py-2.5 rounded-lg border transition-all"
                                                            :class="item.material_type === mt.key
                                                                ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/20'
                                                                : 'border-gray-300 bg-white hover:bg-[#FAFAFA]'">
                                                        <span class="text-sm font-bold text-[#111827] block" x-text="mt.name"></span>
                                                        <span class="text-xs text-[#4B5563] font-mono tabular-nums"
                                                              x-text="mt.price_delta > 0 ? '+' + formatRupiah(mt.price_delta) + '/pcs' : 'Gratis (+Rp 0)'"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>

                                        <div>
                                            <label :for="'mat-name-' + item.uid" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Nama Bahan <span class="text-red-700">*</span>
                                            </label>
                                            <select :id="'mat-name-' + item.uid" x-model="item.material_name"
                                                    class="w-full min-h-[44px] px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15">
                                                <template x-for="mat in getMaterialsForType(item.material_type)" :key="mat.code">
                                                    <option :value="mat.name" :selected="item.material_name === mat.name"
                                                            x-text="mat.name + (mat.price_delta > 0 ? ' (+' + formatRupiah(mat.price_delta) + ')' : '')"></option>
                                                </template>
                                            </select>
                                            <p class="text-[11px] text-[#4B5563] mt-1">
                                                Pilihan kain khusus <span class="font-semibold text-[#111827]" x-text="'Tipe ' + item.material_type"></span>.
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Row 3: Logo, Kerah (Gold only), Kancing (Gold only) -->
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-gray-100">
                                        <!-- Tambahan Logo -->
                                        <div>
                                            <label :for="'logo-type-' + item.uid" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Tambahan Logo
                                            </label>
                                            <select :id="'logo-type-' + item.uid" x-model="item.logo_type"
                                                    class="w-full min-h-[44px] px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15">
                                                <template x-for="lg in getAllowedLogos(item.package_code)" :key="lg.code">
                                                    <option :value="lg.key" :selected="item.logo_type === lg.key"
                                                            x-text="lg.name + (lg.price_delta > 0 ? ' (+' + formatRupiah(lg.price_delta) + '/pcs)' : ' (+Rp 0)')"></option>
                                                </template>
                                            </select>
                                            <p class="text-[11px] text-[#4B5563] mt-1"
                                               x-text="item.package_code === 'gold' ? 'Paket Gold mendukung Logo Rubber.' : 'Paket Silver mendukung Logo Bordir.'"></p>
                                        </div>

                                        <!-- Tipe Kerah (Khusus Paket Gold) -->
                                        <div x-show="getPackage(item.package_code)?.allow_collar_options" x-cloak>
                                            <label :for="'collar-type-' + item.uid" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Tipe Kerah <span class="text-amber-700">(Gold)</span>
                                            </label>
                                            <select :id="'collar-type-' + item.uid" x-model="item.collar_type"
                                                    class="w-full min-h-[44px] px-3.5 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15">
                                                <template x-for="col in catalog.collars" :key="col.code">
                                                    <option :value="col.key" :selected="item.collar_type === col.key"
                                                            x-text="col.name + (col.price_delta > 0 ? ' (+' + formatRupiah(col.price_delta) + '/pcs)' : ' (+Rp 0)')"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <!-- Tambahan Kancing (Khusus Paket Gold) -->
                                        <div x-show="getPackage(item.package_code)?.allow_button_option" x-cloak>
                                            <span class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">
                                                Tambahan Kancing <span class="text-amber-700">(Gold)</span>
                                            </span>
                                            <label class="flex items-start gap-2.5 px-3.5 py-2.5 min-h-[44px] rounded-lg border cursor-pointer transition-colors"
                                                   :class="item.has_button ? 'border-[#005BB5] bg-blue-50/60' : 'border-gray-500 bg-white hover:bg-[#FAFAFA]'">
                                                <input type="checkbox" x-model="item.has_button"
                                                       class="mt-0.5 h-4 w-4 rounded border-gray-400 text-[#005BB5] focus:ring-[#005BB5]">
                                                <span class="text-xs leading-snug">
                                                    <span class="font-bold text-[#111827] block">
                                                        Tambah Kancing (<span class="font-mono tabular-nums text-[#005BB5]" x-text="'+' + formatRupiah(getButtonOptionPrice())"></span>)
                                                    </span>
                                                    <span class="text-[11px] text-[#4B5563]">Tersedia untuk semua kerah Gold.</span>
                                                </span>
                                            </label>
                                        </div>

                                        <!-- Info Hint when Silver is selected -->
                                        <div x-show="!getPackage(item.package_code)?.allow_collar_options" class="md:col-span-2 flex items-center">
                                            <div class="w-full px-3.5 py-2.5 rounded-lg bg-[#FAFAFA] border border-gray-200 text-xs text-[#4B5563] flex items-center gap-2">
                                                <i class="fa-solid fa-circle-info text-gray-400 shrink-0" aria-hidden="true"></i>
                                                <span>Opsi variasi kerah Wangky &amp; tambahan kancing tersedia khusus pada <strong class="text-[#111827]">Paket Gold</strong>.</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Row 4: Rincian Ukuran & Jumlah Pcs (Standard Sizes S, M, L, XL, XXL ONLY) -->
                                    <div class="pt-3 border-t border-gray-100 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="block text-xs font-bold uppercase tracking-wider text-[#4B5563]">
                                                Rincian Ukuran &amp; Jumlah Pcs (S&ndash;XXL) <span class="text-red-700">*</span>
                                            </span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold font-mono tabular-nums border"
                                                  :class="calcItem(item).quantity > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                                                  x-text="'Total Item: ' + calcItem(item).quantity + ' pcs'"></span>
                                        </div>

                                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2.5">
                                            <template x-for="sz in standardSizesList" :key="sz">
                                                <div class="bg-[#FAFAFA] border border-gray-200 rounded-lg p-2 text-center">
                                                    <label :for="'sz-' + item.uid + '-' + sz" class="block text-xs font-bold text-[#111827] mb-1" x-text="sz"></label>
                                                    <input :id="'sz-' + item.uid + '-' + sz"
                                                           type="number" inputmode="numeric" min="0" step="1"
                                                           x-model.number="item.standard_sizes[sz]"
                                                           @input="sanitizeSizeQty(item.standard_sizes, sz)"
                                                           class="w-full px-2 py-1.5 bg-white border border-gray-500 rounded-md text-center text-base sm:text-sm font-mono font-bold text-[#111827] tabular-nums focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15">
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Row 5: Catatan Spesifikasi per Item -->
                                    <div class="pt-1">
                                        <label :for="'spec-notes-' + item.uid" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">Catatan Spesifikasi Item</label>
                                        <input :id="'spec-notes-' + item.uid" type="text" x-model="item.spec_notes"
                                               placeholder="Contoh: Warna dominan navy-putih, lengan panjang khusus kiper, posisi logo sponsor..."
                                               class="w-full min-h-[42px] px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15">
                                    </div>

                                    <!-- Row 6: Transparent Live Per-Component Price Breakdown -->
                                    <div class="bg-[#FAFAFA] border border-gray-200 rounded-xl p-4 space-y-2.5">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#4B5563]">
                                            Rincian Harga Item #<span x-text="idx + 1"></span> (per pcs)
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs tabular-nums">
                                            <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                                <span class="text-[10px] text-[#4B5563] block">Harga Dasar</span>
                                                <span class="font-bold font-mono text-[#111827]" x-text="formatRupiah(calcItem(item).base_price)"></span>
                                            </div>
                                            <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                                <span class="text-[10px] text-[#4B5563] block" x-text="'Bahan (Tipe ' + item.material_type + ')'"></span>
                                                <span class="font-bold font-mono" :class="calcItem(item).material_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                                      x-text="'+' + formatRupiah(calcItem(item).material_fee)"></span>
                                            </div>
                                            <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                                <span class="text-[10px] text-[#4B5563] block">Logo</span>
                                                <span class="font-bold font-mono" :class="calcItem(item).logo_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                                      x-text="'+' + formatRupiah(calcItem(item).logo_fee)"></span>
                                            </div>
                                            <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2">
                                                <span class="text-[10px] text-[#4B5563] block">Kerah</span>
                                                <span class="font-bold font-mono" :class="calcItem(item).collar_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                                      x-text="'+' + formatRupiah(calcItem(item).collar_fee)"></span>
                                            </div>
                                            <div class="bg-white border border-gray-200 rounded-lg px-2.5 py-2 col-span-2 sm:col-span-1">
                                                <span class="text-[10px] text-[#4B5563] block">Kancing</span>
                                                <span class="font-bold font-mono" :class="calcItem(item).button_fee > 0 ? 'text-[#005BB5]' : 'text-[#4B5563]'"
                                                      x-text="'+' + formatRupiah(calcItem(item).button_fee)"></span>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-200 text-xs tabular-nums">
                                            <span class="text-[#4B5563]">
                                                Harga/pcs <strong class="font-mono text-[#111827]" x-text="formatRupiah(calcItem(item).unit_price)"></strong>
                                                &times; <strong class="font-mono text-[#111827]" x-text="calcItem(item).quantity + ' pcs'"></strong>
                                            </span>
                                            <span class="text-sm font-extrabold text-[#111827]">
                                                Subtotal: <span class="font-mono text-[#005BB5]" x-text="formatRupiah(calcItem(item).subtotal)"></span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem()"
                            class="btn-press w-full py-3 rounded-xl border-2 border-dashed border-gray-300 text-xs sm:text-sm font-bold text-[#005BB5] hover:border-[#005BB5] hover:bg-blue-50/40 transition-colors">
                        <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                        Tambah Varian / Item Pesanan Lain
                    </button>
                </fieldset>

                <!-- Card 03: Berkas Referensi (Opsional) -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">03</span>
                            <div>
                                <legend class="text-base font-bold text-[#111827] leading-tight">Berkas Referensi <span class="text-xs font-normal text-[#4B5563]">(Opsional)</span></legend>
                                <p class="text-xs text-[#4B5563] mt-0.5">Format JPG, PNG, PDF, AI, CDR &middot; Maksimal 10 MB per berkas.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($uploadSlots as $slot): ?>
                            <div class="relative flex flex-col justify-between p-4 rounded-xl border-2 border-dashed transition-all"
                                 @dragover.prevent="draggingSlot = '<?= e($slot['key']) ?>'"
                                 @dragenter.prevent="draggingSlot = '<?= e($slot['key']) ?>'"
                                 @dragleave.prevent="if (draggingSlot === '<?= e($slot['key']) ?>') draggingSlot = ''"
                                 @drop.prevent="onFileDrop('<?= e($slot['key']) ?>', '<?= e($slot['id']) ?>', $event)"
                                 :class="draggingSlot === '<?= e($slot['key']) ?>'
                                     ? 'border-[#005BB5] bg-blue-50/70 ring-2 ring-[#005BB5]/15 border-solid'
                                     : (files.<?= e($slot['key']) ?>.length > 0
                                         ? 'border-[#005BB5]/60 bg-blue-50/30 border-solid'
                                         : 'border-gray-300 bg-[#FAFAFA] hover:border-[#005BB5] hover:bg-blue-50/20')">
                                <input id="<?= e($slot['id']) ?>" type="file" name="<?= e($slot['id']) ?>[]" multiple
                                       accept=".jpg,.jpeg,.png,.pdf,.ai,.cdr"
                                       @change="onFileChange('<?= e($slot['key']) ?>', $event)"
                                       class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <label for="<?= e($slot['id']) ?>" class="flex items-center gap-2.5 cursor-pointer flex-1 min-w-0">
                                        <span class="h-9 w-9 rounded-lg flex items-center justify-center text-xs shrink-0 transition-colors"
                                              :class="files.<?= e($slot['key']) ?>.length > 0
                                                  ? 'bg-[#005BB5] text-white'
                                                  : 'bg-white border border-gray-300 text-[#4B5563]'"
                                              aria-hidden="true">
                                            <i class="fa-solid <?= e($slot['icon']) ?>"></i>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-xs font-bold text-[#111827]"><?= e($slot['label']) ?></span>
                                            <span class="block text-[11px] text-[#4B5563] mt-0.5"><?= e($slot['hint']) ?></span>
                                        </span>
                                    </label>
                                    <div x-show="files.<?= e($slot['key']) ?>.length > 0" x-cloak class="flex items-center gap-1.5 shrink-0">
                                        <span class="font-mono text-[11px] font-bold text-[#005BB5] bg-white border border-blue-200 px-2 py-0.5 rounded-md tabular-nums"
                                              x-text="files.<?= e($slot['key']) ?>.length + ' file'"></span>
                                        <button type="button"
                                                @click="clearFiles('<?= e($slot['key']) ?>', '<?= e($slot['id']) ?>')"
                                                aria-label="Hapus berkas <?= e($slot['label']) ?>"
                                                title="Hapus berkas"
                                                class="h-6 w-6 rounded-md bg-white border border-gray-300 text-[#4B5563] hover:text-red-700 hover:border-red-300 flex items-center justify-center transition-colors cursor-pointer">
                                            <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Premium 52x52 Thumbnail & Document Preview Strip -->
                                <div x-show="files.<?= e($slot['key']) ?>.length > 0" x-cloak
                                     class="mt-3 pt-2.5 border-t border-gray-200/80 flex flex-wrap items-center gap-2">
                                    <template x-for="(file, fIdx) in files.<?= e($slot['key']) ?>" :key="fIdx">
                                        <div class="shrink-0">
                                            <template x-if="file.isImage && file.url">
                                                <button type="button"
                                                        @click="openPreview('<?= e($slot['key']) ?>', fIdx)"
                                                        :title="'Pratinjau: ' + file.name + ' (' + file.sizeText + ')'"
                                                        :aria-label="'Lihat pratinjau gambar ' + file.name"
                                                        class="group/thumb relative h-13 w-13 h-[52px] w-[52px] rounded-lg border border-gray-300 hover:border-[#005BB5] bg-white overflow-hidden block cursor-pointer focus-visible:ring-2 focus-visible:ring-[#005BB5]">
                                                    <img :src="file.url" :alt="file.name" class="h-full w-full object-cover transition-transform duration-200 group-hover/thumb:scale-105">
                                                    <span class="absolute inset-0 bg-[#111827]/0 group-hover/thumb:bg-[#111827]/45 flex items-center justify-center transition-colors" aria-hidden="true">
                                                        <i class="fa-solid fa-magnifying-glass-plus text-white text-xs opacity-0 group-hover/thumb:opacity-100 transition-opacity"></i>
                                                    </span>
                                                </button>
                                            </template>
                                            <template x-if="!file.isImage">
                                                <button type="button"
                                                        @click="openPreview('<?= e($slot['key']) ?>', fIdx)"
                                                        :title="'Pratinjau dokumen: ' + file.name + ' (' + file.sizeText + ')'"
                                                        :aria-label="'Lihat pratinjau dokumen ' + file.name"
                                                        class="group/thumb relative h-[52px] w-[52px] rounded-lg border overflow-hidden flex flex-col items-center justify-center px-1 text-center cursor-pointer transition-colors focus-visible:ring-2 focus-visible:ring-[#005BB5]"
                                                        :class="file.isPdf ? 'border-red-200 bg-red-50/75 text-red-600 hover:border-red-400' : 'border-blue-200 bg-white text-[#005BB5] hover:border-[#005BB5]'">
                                                    <i class="fa-solid text-sm" :class="file.isPdf ? 'fa-file-pdf' : 'fa-file-lines'" aria-hidden="true"></i>
                                                    <span class="font-mono text-[9px] font-bold mt-0.5 leading-none" x-text="file.ext"></span>
                                                    <span class="absolute inset-0 bg-[#111827]/0 group-hover/thumb:bg-[#111827]/45 flex items-center justify-center transition-colors" aria-hidden="true">
                                                        <i class="fa-solid fa-eye text-white text-xs opacity-0 group-hover/thumb:opacity-100 transition-opacity"></i>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                    <label for="<?= e($slot['id']) ?>"
                                           class="h-[52px] px-3 rounded-lg border border-dashed border-gray-400 bg-white hover:border-[#005BB5] hover:bg-blue-50/40 text-[11px] font-semibold text-[#005BB5] inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <i class="fa-solid fa-arrow-rotate-right text-[10px]" aria-hidden="true"></i>
                                        <span>Ganti</span>
                                    </label>
                                </div>

                                <!-- Empty State Footer -->
                                <label x-show="files.<?= e($slot['key']) ?>.length === 0" for="<?= e($slot['id']) ?>"
                                       class="mt-3 pt-2.5 border-t border-gray-200/80 flex items-center justify-between text-[11px] cursor-pointer">
                                    <span class="text-[#4B5563] font-medium">Klik atau seret berkas ke sini</span>
                                    <i class="fa-solid fa-cloud-arrow-up text-[#005BB5] shrink-0" aria-hidden="true"></i>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <!-- Mobile Submit Button (visible on < lg) -->
                <div class="lg:hidden space-y-2.5">
                    <div class="bg-[#111827] text-white rounded-xl px-4 py-3 flex items-center justify-between gap-2 tabular-nums">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-gray-300 block">Estimasi Total Tagihan</span>
                            <span class="text-[11px] text-gray-400" x-text="items.length + ' item · ' + summary.total_qty + ' pcs'"></span>
                        </div>
                        <span class="text-base font-extrabold font-mono" x-text="formatRupiah(summary.total_tagihan)"></span>
                    </div>
                    <button type="submit" :disabled="submitting"
                            class="btn-press w-full min-h-[50px] py-3.5 px-5 bg-[#005BB5] hover:bg-[#004891] text-white text-sm font-semibold rounded-xl flex items-center justify-center gap-2.5 disabled:opacity-60">
                        <i x-show="submitting" x-cloak class="fa-solid fa-spinner fa-spin text-xs" aria-hidden="true"></i>
                        <span x-text="submitting ? 'Mengirim pesanan...' : 'Kirim Formulir Pemesanan'">Kirim Formulir Pemesanan</span>
                        <i x-show="!submitting" class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <!-- Right Column: Sticky Live Production Spec Sheet -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-5 reveal reveal-2" aria-label="Ringkasan spesifikasi pesanan">
                <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">
                    <!-- Editorial Product Photo Header -->
                    <div class="relative aspect-[16/9] bg-[#0B1220] overflow-hidden">
                        <img src="<?= e(asset('assets/images/editorial-order.jpg')) ?>"
                             alt="Flat-lay jersey custom dryfit EIGHTEEN dengan katalog bahan"
                             class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#0B1220]/85 via-[#0B1220]/20 to-transparent" aria-hidden="true"></div>
                        <div class="absolute bottom-3 left-4 right-4 flex items-end justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-sky-300 block">Production Spec Sheet</span>
                                <span class="text-sm font-bold text-white leading-tight block mt-0.5 truncate max-w-[210px]"
                                      x-text="namaPesanan.trim() || 'Pesanan Custom Baru'">Pesanan Custom Baru</span>
                            </div>
                            <span class="font-mono text-[11px] font-bold text-white bg-white/15 backdrop-blur-md border border-white/20 px-2 py-0.5 rounded-md tabular-nums shrink-0"
                                  x-text="summary.total_qty + ' pcs'">0 pcs</span>
                        </div>
                    </div>

                    <!-- Live Specification Rows & Per-Item Breakdown -->
                    <div class="p-5 space-y-4">
                        <dl class="divide-y divide-gray-200 text-xs">
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Pemesan</dt>
                                <dd class="font-semibold text-[#111827] text-right truncate max-w-[180px]"
                                    x-text="namaPemesan.trim() || '—'">&mdash;</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Total Kuantitas</dt>
                                <dd class="font-mono font-bold text-[#111827] tabular-nums" x-text="summary.total_qty + ' pcs'">0 pcs</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Target Pakai</dt>
                                <dd class="font-mono font-medium text-[#111827] tabular-nums" x-text="targetDate || 'Fleksibel'">Fleksibel</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Lampiran Berkas</dt>
                                <dd class="font-mono font-semibold text-[#111827] tabular-nums" x-text="totalFiles > 0 ? totalFiles + ' berkas' : 'Belum ada'">Belum ada</dd>
                            </div>
                        </dl>

                        <!-- Per-Item Mini Breakdown -->
                        <div class="pt-3 border-t border-gray-200 space-y-2.5">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#4B5563]">Rincian Item</p>
                            <div class="space-y-2 max-h-56 overflow-y-auto overscroll-contain pr-0.5">
                                <template x-for="(item, idx) in items" :key="item.uid">
                                    <div class="flex items-start justify-between gap-2 text-xs pb-2 border-b border-gray-100 last:border-b-0 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-[#111827] truncate">
                                                #<span x-text="idx + 1"></span>
                                                <span x-text="getPackage(item.package_code)?.name || item.package_code"></span>
                                                &middot; <span x-text="item.print_type === 'full_print' ? 'Full' : 'Half'"></span>
                                            </p>
                                            <p class="text-[11px] text-[#4B5563] tabular-nums truncate">
                                                <span x-text="item.material_name || ('Tipe ' + item.material_type)"></span>
                                                &middot; <span class="font-mono" x-text="calcItem(item).quantity + ' pcs'"></span>
                                                &times; <span class="font-mono" x-text="formatRupiah(calcItem(item).unit_price)"></span>
                                            </p>
                                        </div>
                                        <span class="font-bold font-mono text-[#111827] tabular-nums shrink-0"
                                              x-text="formatRupiah(calcItem(item).subtotal)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Live Estimasi Total Tagihan -->
                        <div class="rounded-xl bg-[#111827] text-white p-4 space-y-1">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-300">Estimasi Total Tagihan</span>
                            </div>
                            <div class="text-xl font-extrabold font-mono tabular-nums tracking-tight"
                                 x-text="formatRupiah(summary.total_tagihan)">Rp 0</div>
                            <p class="text-[11px] text-gray-300 leading-snug pt-0.5">
                                Kalkulasi real-time dari katalog harga &amp; diverifikasi ulang oleh server saat pesanan dikirim.
                            </p>
                        </div>

                        <!-- Live Completeness Checklist -->
                        <div class="space-y-2 pt-1">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#4B5563]">Kelengkapan Wajib</p>
                            <ul class="space-y-1.5 text-xs">
                                <li class="flex items-center gap-2" :class="namaPemesan.trim() ? 'text-[#111827] font-medium' : 'text-[#4B5563]'">
                                    <i class="fa-solid text-xs" :class="namaPemesan.trim() ? 'fa-circle-check text-emerald-700' : 'fa-circle text-gray-300'" aria-hidden="true"></i>
                                    <span>Nama pemesan</span>
                                </li>
                                <li class="flex items-center gap-2" :class="noWa.trim() ? 'text-[#111827] font-medium' : 'text-[#4B5563]'">
                                    <i class="fa-solid text-xs" :class="noWa.trim() ? 'fa-circle-check text-emerald-700' : 'fa-circle text-gray-300'" aria-hidden="true"></i>
                                    <span>Nomor WhatsApp aktif</span>
                                </li>
                                <li class="flex items-center gap-2" :class="namaPesanan.trim() ? 'text-[#111827] font-medium' : 'text-[#4B5563]'">
                                    <i class="fa-solid text-xs" :class="namaPesanan.trim() ? 'fa-circle-check text-emerald-700' : 'fa-circle text-gray-300'" aria-hidden="true"></i>
                                    <span>Nama pesanan / tim</span>
                                </li>
                                <li class="flex items-center gap-2" :class="itemsReady ? 'text-[#111827] font-medium' : 'text-[#4B5563]'">
                                    <i class="fa-solid text-xs" :class="itemsReady ? 'fa-circle-check text-emerald-700' : 'fa-circle text-gray-300'" aria-hidden="true"></i>
                                    <span>Minimal 1 item qty &ge; 1 pcs (S&ndash;XXL)</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Desktop Primary Submit -->
                        <button type="submit" form="custom-order-form" :disabled="submitting"
                                class="btn-press group hidden lg:flex w-full min-h-[48px] py-3 px-5 bg-[#005BB5] hover:bg-[#004891] text-white text-sm font-semibold rounded-xl items-center justify-center gap-2.5 disabled:opacity-60">
                            <i x-show="submitting" x-cloak class="fa-solid fa-spinner fa-spin text-xs" aria-hidden="true"></i>
                            <span x-text="submitting ? 'Mengirim pesanan...' : 'Kirim Formulir Pemesanan'">Kirim Formulir Pemesanan</span>
                            <i x-show="!submitting" class="fa-solid fa-arrow-right text-xs transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <!-- Trust Note -->
                <div class="bg-white border border-gray-200 rounded-xl px-4 py-3.5 flex items-start gap-3 text-xs text-[#4B5563]">
                    <i class="fa-solid fa-headset text-[#005BB5] mt-0.5 shrink-0" aria-hidden="true"></i>
                    <p class="leading-relaxed">
                        Setelah terkirim, Anda langsung mendapat <strong class="text-[#111827]">kode pelacakan produksi</strong> dan konsultasi desain gratis via WhatsApp.
                    </p>
                </div>
            </aside>

        </div>
    </main>

    <!-- Image Preview Lightbox Modal -->
    <template x-teleport="body">
        <div x-show="previewModal.open"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="preview-modal-title"
             @keydown.escape.window="closePreview()"
             @keydown.arrow-left.window="if (previewModal.open) stepPreview(-1)"
             @keydown.arrow-right.window="if (previewModal.open) stepPreview(1)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-[#0B1220]/75 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click.self="closePreview()">

            <div class="relative w-full max-w-3xl bg-white rounded-2xl border border-gray-200 shadow-2xl overflow-hidden flex flex-col max-h-[90dvh]"
                 x-transition:enter="transition ease-out duration-200 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">

                <!-- Modal Header -->
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-200 bg-white shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 rounded-lg border flex items-center justify-center shrink-0"
                             :class="previewModal.isPdf ? 'bg-red-50 border-red-200 text-red-600' : (previewModal.isImage ? 'bg-blue-50 border-blue-200 text-[#005BB5]' : 'bg-slate-100 border-slate-200 text-slate-600')"
                             aria-hidden="true">
                            <i class="fa-solid text-sm" :class="previewModal.isPdf ? 'fa-file-pdf' : (previewModal.isImage ? 'fa-image' : 'fa-file-lines')"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="preview-modal-title" class="text-sm font-bold text-[#111827] truncate" x-text="previewModal.name">Pratinjau Dokumen</h3>
                            <p class="text-[11px] text-[#4B5563] mt-0.5 flex items-center gap-2">
                                <span class="font-mono font-bold uppercase text-[10px]" x-text="previewModal.ext"></span>
                                <span x-show="previewModal.sizeText" class="font-mono tabular-nums" x-text="previewModal.sizeText"></span>
                                <span x-text="previewModal.isPdf ? '· Pratinjau PDF' : (previewModal.isImage ? '· Pratinjau Gambar' : '· Dokumen Siap Unggah')"></span>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a x-show="previewModal.url" :href="previewModal.url" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-[#FAFAFA] text-xs font-semibold text-[#111827] transition-colors">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                            <span class="hidden sm:inline">Tab Baru</span>
                        </a>
                        <button type="button" @click="closePreview()" aria-label="Tutup pratinjau dokumen"
                                class="h-9 w-9 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <!-- Document / Image Canvas -->
                <div class="relative flex-1 bg-[#F3F4F6] flex items-center justify-center p-4 sm:p-6 overflow-auto overscroll-contain min-h-[280px]">
                    <template x-if="previewModal.isImage && previewModal.url">
                        <img :src="previewModal.url" :alt="previewModal.name"
                             class="max-w-full max-h-[68vh] object-contain rounded-lg shadow-sm bg-white border border-gray-200">
                    </template>
                    <template x-if="previewModal.isPdf && previewModal.url">
                        <iframe :src="previewModal.url" title="Pratinjau Dokumen PDF"
                                class="w-full h-[68vh] rounded-lg border border-gray-200 bg-white shadow-sm"></iframe>
                    </template>
                    <template x-if="!previewModal.isImage && !previewModal.isPdf">
                        <div class="bg-white border border-gray-200 rounded-xl p-8 max-w-md w-full text-center space-y-3 shadow-sm">
                            <div class="h-14 w-14 mx-auto rounded-2xl bg-blue-50 border border-blue-200 text-[#005BB5] flex items-center justify-center">
                                <i class="fa-regular fa-file-lines text-2xl" aria-hidden="true"></i>
                            </div>
                            <p class="text-sm font-bold text-[#111827] break-words" x-text="previewModal.name"></p>
                            <p class="text-xs text-[#4B5563]">
                                Format <strong class="font-mono uppercase" x-text="previewModal.ext"></strong>
                                <span x-show="previewModal.sizeText"> &middot; <span class="font-mono tabular-nums" x-text="previewModal.sizeText"></span></span>
                            </p>
                            <p class="text-xs text-[#4B5563] leading-relaxed bg-[#FAFAFA] border border-gray-200 rounded-lg p-3">
                                Berkas vektor/desain siap diunggah bersama pesanan Anda.
                            </p>
                        </div>
                    </template>

                    <!-- Prev / Next Controls (when multiple files in slot) -->
                    <button type="button" x-show="previewImageCount > 1" @click="stepPreview(-1)"
                            aria-label="Berkas sebelumnya"
                            class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white border border-gray-300 text-[#111827] shadow-md flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button" x-show="previewImageCount > 1" @click="stepPreview(1)"
                            aria-label="Berkas berikutnya"
                            class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white border border-gray-300 text-[#111827] shadow-md flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Modal Footer -->
                <div class="px-5 py-3 border-t border-gray-200 bg-[#FAFAFA] flex items-center justify-end shrink-0">
                    <button type="button" @click="closePreview()"
                            class="btn-press px-4 py-2 rounded-lg border border-gray-500 bg-white hover:bg-gray-100 text-xs font-semibold text-[#111827]">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Footer -->
    <footer class="w-full border-t border-gray-200 bg-white mt-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row justify-between items-center text-xs text-[#4B5563] gap-3">
            <div>&copy; 2026 EIGHTEEN Custom Apparel. Semua hak dilindungi.</div>
            <div class="flex items-center gap-1 font-medium">
                Made with <i class="fa-solid fa-heart text-red-600 mx-0.5" aria-hidden="true"></i> by <span class="font-bold text-[#111827]">Code with Andi</span>
            </div>
        </div>
    </footer>

    <script>
    window.__CUSTOM_ORDER_BOOT__ = {
        catalog: <?= json_encode($pricingCatalog, $jsonFlags) ?>,
        preselectedPackage: <?= json_encode($preselectedPackage, $jsonFlags) ?>,
        old: {
            namaPemesan: <?= json_encode((string) old('nama_pemesan', ''), $jsonFlags) ?>,
            instansi: <?= json_encode((string) old('instansi_komunitas', ''), $jsonFlags) ?>,
            noWa: <?= json_encode((string) old('no_wa', ''), $jsonFlags) ?>,
            namaPesanan: <?= json_encode((string) old('nama_pesanan', ''), $jsonFlags) ?>,
            targetDate: <?= json_encode((string) old('target_penggunaan', ''), $jsonFlags) ?>,
            itemsJson: <?= json_encode((string) $oldItemsJson, $jsonFlags) ?>
        }
    };

    function customOrderStudio() {
        const boot = window.__CUSTOM_ORDER_BOOT__ || {};
        const catalog = boot.catalog || {
            packages: [],
            material_types: [],
            material_names: [],
            logos: [],
            collars: [],
            buttons: [],
            default_sizes: ['S', 'M', 'L', 'XL', 'XXL']
        };
        const standardSizesList = (Array.isArray(catalog.default_sizes) && catalog.default_sizes.length > 0)
            ? catalog.default_sizes
            : ['S', 'M', 'L', 'XL', 'XXL'];
        let uidCounter = 1;

        const resolvePackageCode = (preferred) => {
            if (preferred && catalog.packages.some(p => p.code === preferred)) {
                return preferred;
            }
            return catalog.packages[0]?.code || 'silver';
        };

        const createDefaultItem = (preferredPackage = null) => {
            const pkgCode = resolvePackageCode(preferredPackage || boot.preselectedPackage);
            const defaultMatType = catalog.material_types[0]?.key || 'A';
            const mats = catalog.material_names.filter(m => m.material_type === defaultMatType);
            const defaultMatName = mats[0]?.name || '';
            const stdSizes = {};
            standardSizesList.forEach(sz => { stdSizes[sz] = 0; });

            return {
                uid: uidCounter++,
                package_code: pkgCode,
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

        const hydrateInitialItems = () => {
            const rawJson = boot.old?.itemsJson || '';
            if (rawJson) {
                try {
                    const parsed = JSON.parse(rawJson);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        return parsed.map(src => {
                            const pkgCode = resolvePackageCode(src.package_code);
                            const pkg = catalog.packages.find(p => p.code === pkgCode);
                            const matType = catalog.material_types.some(mt => mt.key === src.material_type)
                                ? src.material_type
                                : (catalog.material_types[0]?.key || 'A');
                            const allowedMats = catalog.material_names.filter(m => m.material_type === matType);
                            const matName = allowedMats.some(m => m.name === src.material_name)
                                ? src.material_name
                                : (allowedMats[0]?.name || '');

                            let logoType = src.logo_type || 'none';
                            if (logoType === 'bordir' && !pkg?.allow_embroidery_logo) logoType = 'none';
                            if (logoType === 'rubber' && !pkg?.allow_rubber_logo) logoType = 'none';

                            const stdSizes = {};
                            standardSizesList.forEach(sz => { stdSizes[sz] = 0; });
                            if (Array.isArray(src.sizes)) {
                                src.sizes.forEach(entry => {
                                    const lbl = String(entry.size_label || '').toUpperCase();
                                    if (Object.prototype.hasOwnProperty.call(stdSizes, lbl)) {
                                        stdSizes[lbl] = Math.max(0, parseInt(entry.quantity, 10) || 0);
                                    }
                                });
                            }

                            return {
                                uid: uidCounter++,
                                package_code: pkgCode,
                                print_type: src.print_type === 'full_print' ? 'full_print' : 'half_print',
                                material_type: matType,
                                material_name: matName,
                                logo_type: logoType,
                                collar_type: pkg?.allow_collar_options ? (src.collar_type || 'none') : 'none',
                                has_button: Boolean(pkg?.allow_button_option && src.has_button),
                                standard_sizes: stdSizes,
                                spec_notes: String(src.spec_notes || '')
                            };
                        });
                    }
                } catch (_) {
                    // Ignore malformed old JSON and fall back to fresh default item
                }
            }
            return [createDefaultItem(boot.preselectedPackage)];
        };

        return {
            catalog,
            standardSizesList,
            namaPemesan: boot.old?.namaPemesan || '',
            instansi: boot.old?.instansi || '',
            noWa: boot.old?.noWa || '',
            namaPesanan: boot.old?.namaPesanan || '',
            targetDate: boot.old?.targetDate || '',
            items: hydrateInitialItems(),
            submitting: false,
            clientError: '',
            files: { logo: [], design: [], color: [], supporting: [] },
            draggingSlot: '',
            previewModal: { open: false, url: '', name: '', ext: '', sizeText: '', isImage: false, isPdf: false, slotKey: '', index: 0 },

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
                if (this.clientError) {
                    this.clientError = '';
                }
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
                for (const sz of this.standardSizesList) {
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
                for (const sz of this.standardSizesList) {
                    const q = Math.max(0, parseInt(item.standard_sizes[sz], 10) || 0);
                    if (q > 0) {
                        sizes.push({ size_label: sz, quantity: q });
                    }
                }
                return sizes;
            },

            get itemsJsonPayload() {
                const payload = this.items.map(item => {
                    const pkg = this.getPackage(item.package_code);
                    const sizes = this.buildSizesPayload(item);
                    const qty = sizes.reduce((sum, s) => sum + s.quantity, 0);
                    return {
                        package_code: item.package_code,
                        print_type: item.print_type,
                        material_type: item.material_type,
                        material_name: item.material_name,
                        logo_type: item.logo_type,
                        collar_type: pkg?.allow_collar_options ? item.collar_type : 'none',
                        has_button: Boolean(pkg?.allow_button_option && item.has_button),
                        quantity: qty,
                        sizes: sizes,
                        spec_notes: item.spec_notes || ''
                    };
                });
                return JSON.stringify(payload);
            },

            get summary() {
                let subtotalItems = 0;
                let totalQty = 0;
                for (const item of this.items) {
                    const calc = this.calcItem(item);
                    subtotalItems += calc.subtotal;
                    totalQty += calc.quantity;
                }
                const roundedTotal = Math.round(subtotalItems * 100) / 100;
                return {
                    total_qty: totalQty,
                    subtotal_items: roundedTotal,
                    total_tagihan: roundedTotal
                };
            },

            get itemsReady() {
                return this.items.length > 0 && this.items.every(it => this.calcItem(it).quantity >= 1);
            },

            get step1Done() {
                return this.namaPemesan.trim().length > 0 && this.noWa.trim().length > 0;
            },

            get step2Done() {
                return this.namaPesanan.trim().length > 0 && this.itemsReady;
            },

            get totalFiles() {
                return this.files.logo.length + this.files.design.length + this.files.color.length + this.files.supporting.length;
            },

            get previewImageCount() {
                return (this.files[this.previewModal.slotKey] || []).length;
            },

            formatFileSize(bytes) {
                const sz = Number(bytes) || 0;
                if (sz < 1024) return sz + ' B';
                if (sz < 1024 * 1024) return (sz / 1024).toFixed(1) + ' KB';
                return (sz / (1024 * 1024)).toFixed(2) + ' MB';
            },

            openPreview(key, idx) {
                const item = (this.files[key] || [])[idx];
                if (!item) return;
                this.previewModal = {
                    open: true,
                    url: item.url || '',
                    name: item.name,
                    ext: item.ext,
                    sizeText: item.sizeText || '',
                    isImage: !!item.isImage,
                    isPdf: !!item.isPdf,
                    slotKey: key,
                    index: idx
                };
            },

            closePreview() {
                this.previewModal.open = false;
            },

            stepPreview(delta) {
                const all = this.files[this.previewModal.slotKey] || [];
                if (all.length <= 1) return;
                const next = (this.previewModal.index + delta + all.length) % all.length;
                this.openPreview(this.previewModal.slotKey, next);
            },

            mapSelectedFiles(fileList) {
                return Array.from(fileList || []).map(f => {
                    const mime = (f.type || '').toLowerCase();
                    const isImage = mime.startsWith('image/') || /\.(jpe?g|png|webp|gif)$/i.test(f.name);
                    const isPdf = mime === 'application/pdf' || /\.pdf$/i.test(f.name);
                    const ext = (f.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 4);
                    return {
                        name: f.name,
                        ext,
                        sizeText: this.formatFileSize(f.size),
                        isImage,
                        isPdf,
                        url: (isImage || isPdf) ? URL.createObjectURL(f) : null
                    };
                });
            },

            onFileChange(key, event) {
                (this.files[key] || []).forEach(item => {
                    if (item.url) URL.revokeObjectURL(item.url);
                });
                this.files[key] = this.mapSelectedFiles(event.target.files);
            },

            onFileDrop(key, inputId, event) {
                this.draggingSlot = '';
                const dropped = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files : null;
                if (!dropped || dropped.length === 0) return;
                const el = document.getElementById(inputId);
                if (el && typeof DataTransfer !== 'undefined') {
                    try {
                        const dt = new DataTransfer();
                        Array.from(dropped).forEach(f => dt.items.add(f));
                        el.files = dt.files;
                    } catch (_) {}
                }
                (this.files[key] || []).forEach(item => {
                    if (item.url) URL.revokeObjectURL(item.url);
                });
                this.files[key] = this.mapSelectedFiles(dropped);
            },

            clearFiles(key, inputId) {
                (this.files[key] || []).forEach(item => {
                    if (item.url) URL.revokeObjectURL(item.url);
                });
                this.files[key] = [];
                const el = document.getElementById(inputId);
                if (el) el.value = '';
            },

            handleSubmit(event) {
                this.clientError = '';
                for (let i = 0; i < this.items.length; i++) {
                    const qty = this.calcItem(this.items[i]).quantity;
                    if (qty < 1) {
                        event.preventDefault();
                        this.submitting = false;
                        this.clientError = `Item #${i + 1} belum memiliki jumlah pcs. Isi minimal 1 pcs pada rincian ukuran S, M, L, XL, atau XXL.`;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }
                }
                this.submitting = true;
            },

            formatRupiah(num) {
                const val = Math.round(Number(num) || 0);
                return 'Rp ' + val.toLocaleString('id-ID');
            }
        };
    }
    </script>

</body>
</html>
