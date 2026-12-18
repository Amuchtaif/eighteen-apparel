<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Formulir pemesanan custom apparel dan jersey printing EIGHTEEN. Rancang spesifikasi pesanan dan unggah referensi desain tim Anda.">
    <meta name="theme-color" content="#0B1220">
    <title>Studio Pemesanan Custom Apparel â€” EIGHTEEN</title>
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
<?php
$apparelOptions = [
    ['value' => 'Jersey', 'label' => 'Jersey', 'desc' => 'Full printing dryfit', 'icon' => 'fa-shirt'],
    ['value' => 'Kaos', 'label' => 'Kaos', 'desc' => 'Combed / event tee', 'icon' => 'fa-tshirt'],
    ['value' => 'Polo Shirt', 'label' => 'Polo Shirt', 'desc' => 'Kerah bordir / tim', 'icon' => 'fa-user-tie'],
    ['value' => 'Kemeja', 'label' => 'Kemeja', 'desc' => 'PDH / seragam kerja', 'icon' => 'fa-briefcase'],
    ['value' => 'Hoodie', 'label' => 'Hoodie', 'desc' => 'Fleece / komunitas', 'icon' => 'fa-vest-patches'],
    ['value' => 'Jaket', 'label' => 'Jaket', 'desc' => 'Tracktop / windbreaker', 'icon' => 'fa-layer-group'],
    ['value' => 'Rompi', 'label' => 'Rompi', 'desc' => 'Latihan / lapangan', 'icon' => 'fa-vest'],
    ['value' => 'Topi', 'label' => 'Topi', 'desc' => 'Bordir custom', 'icon' => 'fa-hat-cowboy'],
    ['value' => 'Lainnya', 'label' => 'Lainnya', 'desc' => 'Sebutkan khusus', 'icon' => 'fa-sliders'],
];
?>
<body class="bg-[#FAFAFA] text-[#111827] font-sans antialiased min-h-[100dvh] flex flex-col justify-between overflow-x-clip selection:bg-[#005BB5]/15 selection:text-[#005BB5]"
      x-data="{
          namaPemesan: <?= e(json_encode((string) old('nama_pemesan', ''), JSON_UNESCAPED_UNICODE)) ?>,
          instansi: <?= e(json_encode((string) old('instansi_komunitas', ''), JSON_UNESCAPED_UNICODE)) ?>,
          noWa: <?= e(json_encode((string) old('no_wa', ''), JSON_UNESCAPED_UNICODE)) ?>,
          namaPesanan: <?= e(json_encode((string) old('nama_pesanan', ''), JSON_UNESCAPED_UNICODE)) ?>,
          jenisApparel: <?= e(json_encode((string) old('jenis_apparel', 'Jersey'), JSON_UNESCAPED_UNICODE)) ?>,
          jenisLainnya: <?= e(json_encode((string) old('jenis_apparel_lainnya', ''), JSON_UNESCAPED_UNICODE)) ?>,
          jumlah: <?= (int) (old('jumlah_pesanan') ?: 12) ?>,
          targetDate: <?= e(json_encode((string) old('target_penggunaan', ''), JSON_UNESCAPED_UNICODE)) ?>,
          budgetFormat: '',
          budgetRaw: 0,
          submitting: false,
          files: { logo: [], design: [], color: [], supporting: [] },
          previewModal: { open: false, url: '', name: '', slotKey: '', index: 0 },
          openPreview(key, idx) {
              const item = (this.files[key] || [])[idx];
              if (!item || !item.isImage || !item.url) return;
              this.previewModal = { open: true, url: item.url, name: item.name, slotKey: key, index: idx };
          },
          closePreview() {
              this.previewModal.open = false;
          },
          stepPreview(delta) {
              const list = (this.files[this.previewModal.slotKey] || []).filter(f => f.isImage && f.url);
              if (list.length <= 1) return;
              const all = this.files[this.previewModal.slotKey] || [];
              let next = this.previewModal.index;
              for (let i = 0; i < all.length; i++) {
                  next = (next + delta + all.length) % all.length;
                  if (all[next] && all[next].isImage && all[next].url) {
                      this.previewModal = { open: true, url: all[next].url, name: all[next].name, slotKey: this.previewModal.slotKey, index: next };
                      return;
                  }
              }
          },
          get previewImageCount() {
              return (this.files[this.previewModal.slotKey] || []).filter(f => f.isImage && f.url).length;
          },
          formatRupiah(value) {
              if (!value) return '';
              let clean = String(value).replace(/[^0-9]/g, '');
              if (!clean) return '';
              return 'Rp ' + Number(clean).toLocaleString('id-ID');
          },
          updateBudget(val) {
              let clean = String(val).replace(/[^0-9]/g, '');
              this.budgetRaw = clean ? Number(clean) : 0;
              this.budgetFormat = clean ? 'Rp ' + this.budgetRaw.toLocaleString('id-ID') : '';
          },
          setBudgetPreset(amount) {
              this.budgetRaw = amount;
              this.budgetFormat = 'Rp ' + amount.toLocaleString('id-ID');
          },
          stepQty(delta) {
              let next = (Number(this.jumlah) || 1) + delta;
              this.jumlah = Math.max(1, next);
          },
          onFileChange(key, event) {
              (this.files[key] || []).forEach(item => {
                  if (item.url) URL.revokeObjectURL(item.url);
              });
              this.files[key] = Array.from(event.target.files || []).map(f => {
                  const isImage = (f.type || '').startsWith('image/') || /\.(jpe?g|png|webp|gif)$/i.test(f.name);
                  const ext = (f.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 4);
                  return {
                      name: f.name,
                      ext,
                      isImage,
                      url: isImage ? URL.createObjectURL(f) : null
                  };
              });
          },
          clearFiles(key, inputId) {
              (this.files[key] || []).forEach(item => {
                  if (item.url) URL.revokeObjectURL(item.url);
              });
              this.files[key] = [];
              const el = document.getElementById(inputId);
              if (el) el.value = '';
          },
          get totalFiles() {
              return this.files.logo.length + this.files.design.length + this.files.color.length + this.files.supporting.length;
          },
          get estimatedTotal() {
              const qty = Number(this.jumlah) || 0;
              if (qty <= 0 || this.budgetRaw <= 0) return null;
              return 'Rp ' + (qty * this.budgetRaw).toLocaleString('id-ID');
          },
          get step1Done() {
              return this.namaPemesan.trim().length > 0 && this.noWa.trim().length > 0;
          },
          get step2Done() {
              const jenisValid = this.jenisApparel && (this.jenisApparel !== 'Lainnya' || this.jenisLainnya.trim().length > 0);
              return this.namaPesanan.trim().length > 0 && jenisValid && Number(this.jumlah) >= 1;
          },
          get displayApparel() {
              if (this.jenisApparel === 'Lainnya' && this.jenisLainnya.trim()) return this.jenisLainnya.trim();
              return this.jenisApparel || 'Belum dipilih';
          },
          init() {
              this.updateBudget(<?= e(json_encode((string) old('budget_perkiraan', ''), JSON_UNESCAPED_UNICODE)) ?>);
          }
      }">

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
                    Pilih jenis apparel, tentukan jumlah produksi, dan lampirkan referensi desain. Ringkasan spesifikasi terhitung otomatis di sisi kanan.
                </p>
            </div>
            <div class="flex items-center gap-5 text-xs text-[#4B5563] border-t md:border-t-0 pt-4 md:pt-0 border-gray-200 shrink-0">
                <div>
                    <span class="font-mono text-[11px] uppercase tracking-wider text-[#4B5563] block">Min. Order</span>
                    <span class="font-bold text-sm text-[#111827] tabular-nums">12 Pcs</span>
                </div>
                <span class="h-7 w-px bg-gray-200" aria-hidden="true"></span>
                <div>
                    <span class="font-mono text-[11px] uppercase tracking-wider text-[#4B5563] block">Estimasi</span>
                    <span class="font-bold text-sm text-[#111827]">7â€“14 Hari Kerja</span>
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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

            <!-- Left Column: Interactive Order Form -->
            <form id="custom-order-form"
                  action="<?= e(route('custom-order.submit')) ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  @submit="submitting = true"
                  class="lg:col-span-8 space-y-6 reveal reveal-1">
                <?= csrf_field() ?>

                <!-- Card 1: Data Pemesan -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">01</span>
                            <div>
                                <legend class="text-base font-bold text-[#111827] leading-tight">Data Pemesan</legend>
                                <p class="text-xs text-[#4B5563] mt-0.5">Kontak utama untuk konfirmasi desain &amp; penawaran harga.</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-mono text-[#4B5563] shrink-0"><span class="text-red-700 font-bold">*</span> Wajib</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="nama_pemesan" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Lengkap <span class="text-red-700">*</span></label>
                            <input id="nama_pemesan" name="nama_pemesan" type="text" autocomplete="name" required x-model="namaPemesan"
                                   placeholder="Masukkan nama lengkap Anda"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="instansi_komunitas" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Instansi / Komunitas / Klub</label>
                            <input id="instansi_komunitas" name="instansi_komunitas" type="text" autocomplete="organization" x-model="instansi"
                                   placeholder="Masukkan nama instansi atau komunitas (opsional)"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div>
                            <label for="no_wa" class="block text-xs font-semibold text-[#111827] mb-1.5">Nomor WhatsApp <span class="text-red-700">*</span></label>
                            <input id="no_wa" name="no_wa" type="tel" inputmode="tel" autocomplete="tel" required x-model="noWa"
                                   placeholder="Masukkan nomor WhatsApp aktif"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm font-mono text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-[#111827] mb-1.5">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email')) ?>"
                                   placeholder="Masukkan alamat email aktif (opsional)"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="kota_kabupaten" class="block text-xs font-semibold text-[#111827] mb-1.5">Kota / Kabupaten Pengiriman</label>
                            <input id="kota_kabupaten" name="kota_kabupaten" type="text" autocomplete="address-level2" value="<?= e(old('kota_kabupaten')) ?>"
                                   placeholder="Masukkan kota atau kabupaten pengiriman"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>
                    </div>
                </fieldset>

                <!-- Card 2: Spesifikasi Apparel -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-gray-200">
                        <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">02</span>
                        <div>
                            <legend class="text-base font-bold text-[#111827] leading-tight">Spesifikasi Pesanan</legend>
                            <p class="text-xs text-[#4B5563] mt-0.5">Tentukan kategori apparel, kuantitas, target waktu, dan catatan teknis.</p>
                        </div>
                    </div>

                    <!-- Nama Pesanan -->
                    <div>
                        <label for="nama_pesanan" class="block text-xs font-semibold text-[#111827] mb-1.5">Nama Pesanan / Proyek <span class="text-red-700">*</span></label>
                        <input id="nama_pesanan" name="nama_pesanan" type="text" required x-model="namaPesanan"
                               placeholder="Masukkan nama pesanan atau nama tim"
                               class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                    </div>

                    <!-- Interactive Apparel Type Cards -->
                    <div>
                        <span class="block text-xs font-semibold text-[#111827] mb-2.5">Pilih Jenis Apparel <span class="text-red-700">*</span></span>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <?php foreach ($apparelOptions as $opt): ?>
                                <label class="btn-press relative flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer select-none transition-colors"
                                       :class="jenisApparel === <?= e(json_encode($opt['value'])) ?>
                                           ? 'border-[#005BB5] bg-blue-50/60 ring-1 ring-[#005BB5]'
                                           : 'border-gray-300 bg-white hover:border-gray-500 hover:bg-gray-50/60'">
                                    <input type="radio" name="jenis_apparel" value="<?= e($opt['value']) ?>" required
                                           x-model="jenisApparel" class="sr-only">
                                    <span class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 text-xs transition-colors"
                                          :class="jenisApparel === <?= e(json_encode($opt['value'])) ?>
                                              ? 'bg-[#005BB5] text-white'
                                              : 'bg-gray-100 text-[#4B5563]'"
                                          aria-hidden="true">
                                        <i class="fa-solid <?= e($opt['icon']) ?>"></i>
                                    </span>
                                    <span class="min-w-0 pr-3">
                                        <span class="block text-xs font-bold text-[#111827] leading-tight"><?= e($opt['label']) ?></span>
                                        <span class="block text-[11px] text-[#4B5563] mt-0.5 leading-snug"><?= e($opt['desc']) ?></span>
                                    </span>
                                    <span x-show="jenisApparel === <?= e(json_encode($opt['value'])) ?>" x-cloak
                                          class="absolute top-2.5 right-2.5 text-[#005BB5] text-xs" aria-hidden="true">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div x-show="jenisApparel === 'Lainnya'" x-cloak>
                        <label for="jenis_apparel_lainnya" class="block text-xs font-semibold text-[#111827] mb-1.5">Sebutkan Jenis Apparel Lainnya <span class="text-red-700">*</span></label>
                        <input id="jenis_apparel_lainnya" name="jenis_apparel_lainnya" type="text" :required="jenisApparel === 'Lainnya'" x-model="jenisLainnya"
                               placeholder="Masukkan jenis apparel yang diinginkan"
                               class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                    </div>

                    <!-- Quantity Stepper + Quick Presets -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="jumlah_pesanan" class="block text-xs font-semibold text-[#111827] mb-1.5">Jumlah Pesanan (Pcs) <span class="text-red-700">*</span></label>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="stepQty(-1)" aria-label="Kurangi jumlah"
                                        class="btn-press h-[46px] w-11 rounded-xl border border-gray-400 bg-white hover:bg-gray-100 text-[#111827] flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-minus text-xs" aria-hidden="true"></i>
                                </button>
                                <input id="jumlah_pesanan" name="jumlah_pesanan" type="number" inputmode="numeric" required min="1" x-model.number="jumlah"
                                       class="w-full min-h-[46px] px-3 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-center text-base sm:text-sm font-mono font-bold tabular-nums text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                                <button type="button" @click="stepQty(1)" aria-label="Tambah jumlah"
                                        class="btn-press h-[46px] w-11 rounded-xl border border-gray-400 bg-white hover:bg-gray-100 text-[#111827] flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <template x-for="preset in [12, 24, 36, 50, 100]" :key="preset">
                                    <button type="button" @click="jumlah = preset"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold border transition-colors"
                                            :class="Number(jumlah) === preset
                                                ? 'bg-[#111827] text-white border-[#111827]'
                                                : 'bg-gray-50 text-[#4B5563] border-gray-300 hover:border-gray-500 hover:text-[#111827]'"
                                            x-text="preset + ' pcs'"></button>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label for="budget_perkiraan" class="block text-xs font-semibold text-[#111827] mb-1.5">Budget Perkiraan per Pcs</label>
                            <input id="budget_perkiraan" name="budget_perkiraan" type="text" inputmode="numeric" x-model="budgetFormat" @input="updateBudget($event.target.value)"
                                   placeholder="Masukkan perkiraan budget per pcs"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm font-mono tabular-nums text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <button type="button" @click="setBudgetPreset(140000)" class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold border border-gray-300 bg-gray-50 text-[#4B5563] hover:border-gray-500 hover:text-[#111827] transition-colors">Rp 140rb</button>
                                <button type="button" @click="setBudgetPreset(175000)" class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold border border-gray-300 bg-gray-50 text-[#4B5563] hover:border-gray-500 hover:text-[#111827] transition-colors">Rp 175rb</button>
                                <button type="button" @click="setBudgetPreset(210000)" class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold border border-gray-300 bg-gray-50 text-[#4B5563] hover:border-gray-500 hover:text-[#111827] transition-colors">Rp 210rb</button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="target_penggunaan" class="block text-xs font-semibold text-[#111827] mb-1.5">Target Tanggal Penggunaan</label>
                            <input id="target_penggunaan" name="target_penggunaan" type="date" min="<?= e(date('Y-m-d')) ?>" x-model="targetDate"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                        </div>
                        <div class="flex items-end">
                            <p class="text-xs text-[#4B5563] leading-relaxed bg-[#FAFAFA] border border-gray-200 rounded-xl px-3.5 py-2.5 w-full">
                                <i class="fa-regular fa-clock text-[#005BB5] mr-1.5" aria-hidden="true"></i>
                                Jadwal produksi akan disesuaikan dengan target tanggal Anda.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="catatan_kebutuhan" class="block text-xs font-semibold text-[#111827] mb-1.5">Catatan Teknis &amp; Kebutuhan Khusus</label>
                        <textarea id="catatan_kebutuhan" name="catatan_kebutuhan" rows="3"
                                  placeholder="Jelaskan detail bahan (misal: dryfit benzema / milano), model kerah V-neck, nama &amp; nomor punggung, atau posisi logo sponsor..."
                                  class="w-full px-3.5 py-3 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors resize-y"><?= e(old('catatan_kebutuhan')) ?></textarea>
                    </div>
                </fieldset>

                <!-- Card 3: Visual Upload Zones -->
                <fieldset class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <span class="h-8 w-8 rounded-lg bg-[#111827] text-white font-mono text-xs font-bold flex items-center justify-center shrink-0">03</span>
                            <div>
                                <legend class="text-base font-bold text-[#111827] leading-tight">Berkas Referensi <span class="text-xs font-normal text-[#4B5563]">(Opsional)</span></legend>
                                <p class="text-xs text-[#4B5563] mt-0.5">Format JPG, PNG, PDF, AI, CDR Â· Maksimal 10 MB per berkas.</p>
                            </div>
                        </div>
                    </div>

                    <?php
                    $uploadSlots = [
                        ['id' => 'logo_files', 'key' => 'logo', 'label' => 'Logo Tim / Sponsor', 'hint' => 'PNG transparan, AI, atau CDR', 'icon' => 'fa-shield-halved'],
                        ['id' => 'design_files', 'key' => 'design', 'label' => 'Referensi Desain', 'hint' => 'Sketsa, mockup, atau contoh jersey', 'icon' => 'fa-compass-drafting'],
                        ['id' => 'color_files', 'key' => 'color', 'label' => 'Referensi Warna', 'hint' => 'Palet warna atau foto contoh', 'icon' => 'fa-palette'],
                        ['id' => 'supporting_files', 'key' => 'supporting', 'label' => 'File Pendukung', 'hint' => 'Daftar nama pemain / size chart', 'icon' => 'fa-file-lines'],
                    ];
                    ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($uploadSlots as $slot): ?>
                            <div class="relative flex flex-col justify-between p-4 rounded-xl border border-dashed transition-colors"
                                 :class="files.<?= e($slot['key']) ?>.length > 0
                                     ? 'border-[#005BB5] bg-blue-50/40 border-solid'
                                     : 'border-gray-400 bg-[#FAFAFA] hover:border-[#005BB5] hover:bg-blue-50/20'">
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
                                        <span class="font-mono text-[11px] font-bold text-[#005BB5] bg-white border border-blue-200 px-2 py-0.5 rounded-md"
                                              x-text="files.<?= e($slot['key']) ?>.length + ' file'"></span>
                                        <button type="button"
                                                @click="clearFiles('<?= e($slot['key']) ?>', '<?= e($slot['id']) ?>')"
                                                aria-label="Hapus berkas <?= e($slot['label']) ?>"
                                                title="Hapus berkas"
                                                class="h-6 w-6 rounded-md bg-white border border-gray-300 text-[#4B5563] hover:text-red-700 hover:border-red-300 flex items-center justify-center transition-colors">
                                            <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Thumbnail Preview Strip -->
                                <div x-show="files.<?= e($slot['key']) ?>.length > 0" x-cloak
                                     class="mt-3 pt-2.5 border-t border-gray-200/80 flex flex-wrap items-center gap-2">
                                    <template x-for="(file, idx) in files.<?= e($slot['key']) ?>" :key="idx">
                                        <div class="shrink-0">
                                            <template x-if="file.isImage && file.url">
                                                <button type="button"
                                                        @click="openPreview('<?= e($slot['key']) ?>', idx)"
                                                        :title="'Perbesar: ' + file.name"
                                                        :aria-label="'Lihat pratinjau gambar ' + file.name"
                                                        class="group/thumb relative h-12 w-12 rounded-lg border border-gray-300 hover:border-[#005BB5] bg-white overflow-hidden block focus-visible:ring-2 focus-visible:ring-[#005BB5]">
                                                    <img :src="file.url" :alt="file.name" class="h-full w-full object-cover transition-transform duration-200 group-hover/thumb:scale-105">
                                                    <span class="absolute inset-0 bg-[#111827]/0 group-hover/thumb:bg-[#111827]/45 flex items-center justify-center transition-colors" aria-hidden="true">
                                                        <i class="fa-solid fa-magnifying-glass-plus text-white text-xs opacity-0 group-hover/thumb:opacity-100 transition-opacity"></i>
                                                    </span>
                                                </button>
                                            </template>
                                            <template x-if="!file.isImage">
                                                <div class="relative h-12 w-12 rounded-lg border border-gray-300 bg-white overflow-hidden flex flex-col items-center justify-center px-1 text-center"
                                                     :title="file.name">
                                                    <i class="fa-regular fa-file-lines text-xs text-[#005BB5]" aria-hidden="true"></i>
                                                    <span class="font-mono text-[9px] font-bold text-[#111827] mt-0.5 leading-none" x-text="file.ext"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <label for="<?= e($slot['id']) ?>"
                                           class="h-12 px-2.5 rounded-lg border border-dashed border-gray-400 bg-white hover:border-[#005BB5] text-[11px] font-semibold text-[#005BB5] inline-flex items-center gap-1 cursor-pointer transition-colors">
                                        <i class="fa-solid fa-arrow-rotate-right text-[10px]" aria-hidden="true"></i>
                                        <span>Ganti</span>
                                    </label>
                                </div>

                                <!-- Empty State Footer -->
                                <label x-show="files.<?= e($slot['key']) ?>.length === 0" for="<?= e($slot['id']) ?>"
                                       class="mt-3 pt-2.5 border-t border-gray-200/80 flex items-center justify-between text-[11px] cursor-pointer">
                                    <span class="text-[#4B5563] font-medium">Klik untuk memilih berkas</span>
                                    <i class="fa-solid fa-arrow-up-from-bracket text-[#005BB5] shrink-0" aria-hidden="true"></i>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <!-- Mobile Submit Button (visible on < lg) -->
                <div class="lg:hidden">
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
                        <div class="absolute inset-0 bg-gradient-to-t from-[#0B1220]/80 via-[#0B1220]/15 to-transparent" aria-hidden="true"></div>
                        <div class="absolute bottom-3 left-4 right-4 flex items-end justify-between">
                            <div>
                                <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-sky-300 block">Production Spec Sheet</span>
                                <span class="text-sm font-bold text-white leading-tight block mt-0.5 truncate max-w-[220px]"
                                      x-text="namaPesanan.trim() || 'Pesanan Custom Baru'">Pesanan Custom Baru</span>
                            </div>
                            <span class="font-mono text-[11px] font-bold text-white bg-white/15 backdrop-blur-md border border-white/20 px-2 py-0.5 rounded-md tabular-nums"
                                  x-text="(Number(jumlah) || 0) + ' pcs'">12 pcs</span>
                        </div>
                    </div>

                    <!-- Live Specification Rows -->
                    <div class="p-5 space-y-4">
                        <dl class="divide-y divide-gray-200 text-xs">
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Pemesan</dt>
                                <dd class="font-semibold text-[#111827] text-right truncate max-w-[180px]"
                                    x-text="namaPemesan.trim() || 'â€”'">â€”</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Kategori Apparel</dt>
                                <dd class="font-semibold text-[#111827] text-right" x-text="displayApparel">Jersey</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Kuantitas</dt>
                                <dd class="font-mono font-bold text-[#111827] tabular-nums" x-text="(Number(jumlah) || 0) + ' pcs'">12 pcs</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Target Pakai</dt>
                                <dd class="font-mono font-medium text-[#111827] tabular-nums" x-text="targetDate || 'Fleksibel'">Fleksibel</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <dt class="text-[#4B5563]">Lampiran Berkas</dt>
                                <dd class="font-mono font-semibold text-[#111827] tabular-nums" x-text="totalFiles > 0 ? totalFiles + ' berkas' : 'Belum ada'">Belum ada</dd>
                            </div>
                        </dl>

                        <!-- Estimated Budget Highlight -->
                        <div class="rounded-xl bg-[#FAFAFA] border border-gray-200 p-3.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-xs font-semibold text-[#4B5563]">Estimasi Total</span>
                                <span class="text-base font-extrabold font-mono text-[#111827] tabular-nums"
                                      x-text="estimatedTotal || 'Menunggu penawaran'">Menunggu penawaran</span>
                            </div>
                            <p class="text-[11px] text-[#4B5563] mt-1 leading-snug">
                                Harga final dikonfirmasi tim sales sesuai bahan &amp; kerumitan desain.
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
                                <li class="flex items-center gap-2" :class="jenisApparel ? 'text-[#111827] font-medium' : 'text-[#4B5563]'">
                                    <i class="fa-solid text-xs" :class="jenisApparel ? 'fa-circle-check text-emerald-700' : 'fa-circle text-gray-300'" aria-hidden="true"></i>
                                    <span>Kategori apparel &amp; jumlah</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Desktop Primary Submit -->
                        <button type="submit" form="custom-order-form" :disabled="submitting"
                                class="btn-press group hidden lg:flex w-full min-h-[48px] py-3 px-5 bg-[#111827] hover:bg-[#005BB5] text-white text-sm font-semibold rounded-xl items-center justify-center gap-2.5 disabled:opacity-60">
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

            <div class="relative w-full max-w-3xl bg-white rounded-2xl border border-gray-200 shadow-2xl overflow-hidden flex flex-col max-max-h-[90dvh]"
                 x-transition:enter="transition ease-out duration-200 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">

                <!-- Modal Header -->
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-200 bg-white">
                    <div class="min-w-0">
                        <h3 id="preview-modal-title" class="text-sm font-bold text-[#111827] truncate" x-text="previewModal.name">Pratinjau Gambar</h3>
                        <p class="text-[11px] text-[#4B5563] mt-0.5">Pratinjau berkas referensi terpilih</p>
                    </div>
                    <button type="button" @click="closePreview()" aria-label="Tutup pratinjau gambar"
                            class="h-9 w-9 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 flex items-center justify-center shrink-0 transition-colors">
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Image Canvas -->
                <div class="relative flex-1 bg-[#F3F4F6] flex items-center justify-center p-4 sm:p-6 overflow-auto overscroll-contain min-h-[260px]">
                    <img :src="previewModal.url" :alt="previewModal.name"
                         class="max-w-full max-h-[68vh] object-contain rounded-lg shadow-sm bg-white">

                    <!-- Prev / Next Controls (when multiple images in slot) -->
                    <button type="button" x-show="previewImageCount > 1" @click="stepPreview(-1)"
                            aria-label="Gambar sebelumnya"
                            class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white border border-gray-300 text-[#111827] shadow-md flex items-center justify-center transition-colors">
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button" x-show="previewImageCount > 1" @click="stepPreview(1)"
                            aria-label="Gambar berikutnya"
                            class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white border border-gray-300 text-[#111827] shadow-md flex items-center justify-center transition-colors">
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Modal Footer -->
                <div class="px-5 py-3 border-t border-gray-200 bg-[#FAFAFA] flex items-center justify-end">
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

</body>
</html>
