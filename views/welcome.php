<?php
$pricingCatalog = null;
try {
    $pricingCatalog = (new \App\Services\PricingService())->getPricingCatalog();
} catch (\Throwable $e) {
    $pricingCatalog = null;
}

$fmtRp = static function (float|int $amount): string {
    return 'Rp ' . number_format((float) round($amount, 0), 0, ',', '.');
};

$fmtDelta = static function (float|int $amount): string {
    $rounded = (int) round($amount, 0);
    return '+Rp ' . number_format(max(0, $rounded), 0, ',', '.');
};

// Safe fallbacks matching live DB defaults in product_packages & product_options
$silverPkg = [
    'code'                  => 'silver',
    'name'                  => 'Paket Silver',
    'description'           => 'Paket produksi standar dengan opsi Half/Full Print, bahan Tipe A/B, dan logo bordir.',
    'half_print_price'      => 130000.0,
    'full_print_price'      => 150000.0,
    'allow_embroidery_logo' => true,
    'allow_rubber_logo'     => false,
    'allow_collar_options'  => false,
    'allow_button_option'   => false,
];

$goldPkg = [
    'code'                  => 'gold',
    'name'                  => 'Paket Gold',
    'description'           => 'Paket produksi premium dengan opsi Half/Full Print, bahan Tipe A/B, logo rubber, variasi kerah Wangky, dan kancing.',
    'half_print_price'      => 175000.0,
    'full_print_price'      => 200000.0,
    'allow_embroidery_logo' => false,
    'allow_rubber_logo'     => true,
    'allow_collar_options'  => true,
    'allow_button_option'   => true,
];

$typeA = [
    'code'        => 'type_a',
    'name'        => 'Tipe A',
    'price_delta' => 0.0,
    'materials'   => ['Milano', 'Benzema', 'Pique'],
];

$typeB = [
    'code'        => 'type_b',
    'name'        => 'Tipe B',
    'price_delta' => 10000.0,
    'materials'   => ['Emboss Topo', 'Emboss Straw', 'Emboss Timnas', 'Airwalk', 'Dron Nidle'],
];

$logoBordir = [
    'code'        => 'logo_bordir',
    'name'        => 'Logo Bordir',
    'price_delta' => 10000.0,
];

$logoRubber = [
    'code'        => 'logo_rubber',
    'name'        => 'Logo Rubber',
    'price_delta' => 25000.0,
];

$standardCollar = [
    'code'        => 'collar_none',
    'name'        => 'Kerah Standar',
    'price_delta' => 0.0,
];

$goldCollars = [
    ['code' => 'collar_wangky_bahan', 'name' => 'Wangky Bahan', 'price_delta' => 10000.0],
    ['code' => 'collar_wangky_rib',   'name' => 'Wangky Rib',   'price_delta' => 15000.0],
    ['code' => 'collar_wangky_rajut', 'name' => 'Wangky Rajut', 'price_delta' => 20000.0],
];

$goldButton = [
    'code'        => 'button_kancing',
    'name'        => 'Tambahan Kancing',
    'price_delta' => 5000.0,
];

$defaultSizes = ['S', 'M', 'L', 'XL', 'XXL'];

if (is_array($pricingCatalog)) {
    foreach ($pricingCatalog['packages'] ?? [] as $pkg) {
        $code = strtolower((string) ($pkg['code'] ?? ''));
        if ($code === 'silver') {
            $silverPkg = array_merge($silverPkg, $pkg);
        } elseif ($code === 'gold') {
            $goldPkg = array_merge($goldPkg, $pkg);
        }
    }

    foreach ($pricingCatalog['material_types'] ?? [] as $mt) {
        $code = strtolower((string) ($mt['code'] ?? ''));
        $names = [];
        foreach ($mt['materials'] ?? [] as $mat) {
            if (!empty($mat['name'])) {
                $names[] = (string) $mat['name'];
            }
        }
        if ($code === 'type_a') {
            $typeA = [
                'code'        => 'type_a',
                'name'        => (string) ($mt['name'] ?? $typeA['name']),
                'price_delta' => (float) ($mt['price_delta'] ?? 0.0),
                'materials'   => !empty($names) ? $names : $typeA['materials'],
            ];
        } elseif ($code === 'type_b') {
            $typeB = [
                'code'        => 'type_b',
                'name'        => (string) ($mt['name'] ?? $typeB['name']),
                'price_delta' => (float) ($mt['price_delta'] ?? 10000.0),
                'materials'   => !empty($names) ? $names : $typeB['materials'],
            ];
        }
    }

    foreach ($pricingCatalog['logos'] ?? [] as $logo) {
        $code = strtolower((string) ($logo['code'] ?? ''));
        if ($code === 'logo_bordir') {
            $logoBordir = [
                'code'        => 'logo_bordir',
                'name'        => (string) ($logo['name'] ?? $logoBordir['name']),
                'price_delta' => (float) ($logo['price_delta'] ?? 10000.0),
            ];
        } elseif ($code === 'logo_rubber') {
            $logoRubber = [
                'code'        => 'logo_rubber',
                'name'        => (string) ($logo['name'] ?? $logoRubber['name']),
                'price_delta' => (float) ($logo['price_delta'] ?? 25000.0),
            ];
        }
    }

    $liveGoldCollars = [];
    foreach ($pricingCatalog['collars'] ?? [] as $collar) {
        $code = strtolower((string) ($collar['code'] ?? ''));
        if ($code === 'collar_none') {
            $standardCollar = [
                'code'        => 'collar_none',
                'name'        => (string) ($collar['name'] ?? $standardCollar['name']),
                'price_delta' => (float) ($collar['price_delta'] ?? 0.0),
            ];
            continue;
        }
        $liveGoldCollars[] = [
            'code'        => $code,
            'name'        => (string) ($collar['name'] ?? $code),
            'price_delta' => (float) ($collar['price_delta'] ?? 0.0),
        ];
    }
    if (!empty($liveGoldCollars)) {
        $goldCollars = $liveGoldCollars;
    }

    foreach ($pricingCatalog['buttons'] ?? [] as $btn) {
        if (strtolower((string) ($btn['code'] ?? '')) === 'button_kancing') {
            $goldButton = [
                'code'        => 'button_kancing',
                'name'        => (string) ($btn['name'] ?? $goldButton['name']),
                'price_delta' => (float) ($btn['price_delta'] ?? 5000.0),
            ];
            break;
        }
    }

    if (!empty($pricingCatalog['default_sizes']) && is_array($pricingCatalog['default_sizes'])) {
        $defaultSizes = array_values(array_map('strval', $pricingCatalog['default_sizes']));
    }
}

$basePrices = array_filter([
    (float) $silverPkg['half_print_price'],
    (float) $silverPkg['full_print_price'],
    (float) $goldPkg['half_print_price'],
    (float) $goldPkg['full_print_price'],
], static fn (float $price): bool => $price > 0);

$lowestPrice = !empty($basePrices) ? min($basePrices) : 130000.0;
$lowestPriceFormatted = $fmtRp($lowestPrice);
$lowestPriceShort = ($lowestPrice >= 1000 && fmod($lowestPrice, 1000.0) == 0.0)
    ? 'Rp ' . number_format($lowestPrice / 1000, 0, ',', '.') . 'rb'
    : $lowestPriceFormatted;

$sizeRangeLabel = count($defaultSizes) >= 2
    ? ($defaultSizes[0] . '–' . $defaultSizes[count($defaultSizes) - 1])
    : implode(', ', $defaultSizes);
?>
<!DOCTYPE html>
<html lang="id" data-type="product">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="page-type" content="product">
    <meta name="site-kind" content="other">
    <meta name="description" content="EIGHTEEN Custom Apparel melayani produksi jersey custom Half Print & Full Print mulai <?= e($lowestPriceFormatted) ?>/pcs, minimal 12 pcs, dengan pelacakan produksi real-time.">
    <meta name="theme-color" content="#0F172A">
    <meta property="og:type" content="website">
    <meta property="og:title" content="EIGHTEEN — Custom Apparel & Pelacakan Produksi">
    <meta property="og:description" content="Produksi jersey custom Half Print & Full Print bahan premium mulai <?= e($lowestPriceFormatted) ?>/pcs dengan pelacakan progres real-time.">
    <meta property="og:image" content="<?= e(asset('assets/images/main-logo.png')) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <title>EIGHTEEN - Pakaian Kustom & Portal ERP</title>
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
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        :root {
            --duration-quick: 150ms;
            --duration-fast: 250ms;
            --ease-smooth-out: cubic-bezier(0.22, 1, 0.36, 1);
        }
        [x-cloak] { display: none !important; }
        html {
            scroll-padding-block-start: 64px;
        }
        @media (prefers-reduced-motion: no-preference) {
            html {
                scroll-behavior: smooth;
            }
            .btn-press {
                transition: background-color var(--duration-quick) ease-out,
                            border-color var(--duration-quick) ease-out,
                            color var(--duration-quick) ease-out,
                            transform var(--duration-quick) ease-out;
            }
            .btn-press:not(:disabled):active {
                transform: scale(0.98);
            }
        }
        a, button {
            -webkit-tap-highlight-color: transparent;
        }
        a:focus-visible,
        button:focus-visible,
        input:focus-visible {
            outline: 2px solid #005BB5;
            outline-offset: 2px;
        }
        #cta a:focus-visible,
        #cta button:focus-visible {
            outline-color: #93C5FD;
        }
        .text-balance { text-wrap: balance; }
        .text-pretty { text-wrap: pretty; }
        .liquid-glass-header {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.56) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 1px 0 rgba(17, 24, 39, 0.06), 0 8px 24px -12px rgba(15, 23, 42, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
    </style>
</head>
<body class="bg-surface text-ink font-sans antialiased overflow-x-clip selection:bg-accent/15 selection:text-accent">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-ink focus:text-white focus:px-4 focus:py-2.5 focus:rounded-lg focus:text-xs focus:font-semibold">
        Lewati ke konten utama
    </a>

    <!-- Navbar (Desktop + Mobile Disclosure Menu, Liquid Glass) -->
    <header id="main-header" x-data="{ mobileOpen: false }" @keydown.escape.window="mobileOpen = false"
            class="liquid-glass-header sticky top-0 z-40 w-full pt-[env(safe-area-inset-top)] transition-shadow duration-200">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3" aria-label="Navigasi Utama">
            <a href="#hero" class="flex items-center min-h-[44px] text-lg sm:text-xl font-extrabold tracking-[0.12em] text-ink shrink-0">
                EIGHTEEN
            </a>
            <div class="hidden md:flex items-center space-x-7 text-[13px] font-semibold text-muted" id="nav-links">
                <a href="#hero" class="py-2 hover:text-ink transition-colors text-accent">Beranda</a>
                <a href="#features" class="py-2 hover:text-ink transition-colors">Keunggulan</a>
                <a href="#tracker" class="py-2 hover:text-ink transition-colors">Lacak Pesanan</a>
                <a href="#pricing" class="py-2 hover:text-ink transition-colors">Harga</a>
                <a href="#testimonials" class="py-2 hover:text-ink transition-colors">Testimoni</a>
                <a href="#faq" class="py-2 hover:text-ink transition-colors">F.A.Q</a>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= e(route('login')) ?>" class="btn-press inline-flex items-center justify-center min-h-[44px] bg-ink hover:bg-gray-800 text-white px-5 py-2.5 rounded-lg text-xs font-semibold">
                    Masuk Staf
                </a>
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen"
                        aria-controls="mobile-nav"
                        aria-label="Buka atau tutup menu navigasi"
                        class="md:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-gray-500 bg-white text-ink hover:bg-gray-50">
                    <i class="fa-solid text-sm" :class="mobileOpen ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
                </button>
            </div>
        </nav>

        <!-- Mobile Navigation Panel -->
        <div id="mobile-nav"
             x-show="mobileOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-[250ms]"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-out duration-[150ms]"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="md:hidden border-t border-gray-200 bg-white px-6 py-3">
            <div class="flex flex-col divide-y divide-gray-100 text-sm font-semibold text-ink">
                <a href="#hero" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">Beranda</a>
                <a href="#features" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">Keunggulan</a>
                <a href="#tracker" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">Lacak Pesanan</a>
                <a href="#pricing" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">Harga</a>
                <a href="#testimonials" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">Testimoni</a>
                <a href="#faq" @click="mobileOpen = false" class="py-3 min-h-[44px] flex items-center hover:text-accent">F.A.Q</a>
            </div>
        </div>
    </header>

    <main id="main-content">

    <!-- Hero Section -->
    <section id="hero" class="min-h-[calc(100svh-64px)] flex items-center bg-white border-b border-gray-200">
        <div class="w-full max-w-7xl mx-auto px-6 py-14 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">
            <div class="lg:col-span-7 space-y-7">
                <h1 class="text-balance text-4xl sm:text-5xl lg:text-[54px] font-extrabold tracking-tight leading-[1.08] text-ink">
                    Custom Apparel<br>
                    <span class="text-accent">Tanpa Batas Kreativitas.</span>
                </h1>
                <p class="text-pretty text-muted text-base leading-relaxed max-w-prose">
                    Produksi jersey custom full printing dengan pilihan bahan dryfit premium, akurasi warna sublimasi tinggi, dan kontrol jahitan di setiap tahap pengerjaan.
                </p>

                <div class="flex flex-col sm:flex-row gap-3 pt-1">
                    <a href="<?= e(route('custom-order.form')) ?>" class="btn-press inline-flex items-center justify-center min-h-[46px] bg-accent hover:bg-accentHover text-white font-semibold px-7 py-3 rounded-lg text-sm">
                        Pesan Custom Apparel
                    </a>
                    <a href="#tracker" class="btn-press inline-flex items-center justify-center min-h-[46px] bg-white hover:bg-gray-50 border border-gray-500 text-ink font-semibold px-7 py-3 rounded-lg text-sm">
                        Lacak Pesanan
                    </a>
                </div>

                <!-- Hairline Fact Row -->
                <div class="grid grid-cols-3 gap-6 pt-6 border-t border-gray-200 max-w-lg tabular-nums">
                    <div>
                        <div class="font-mono text-lg font-bold text-ink">12 pcs</div>
                        <div class="text-xs text-muted mt-0.5">Minimal order</div>
                    </div>
                    <div>
                        <div class="font-mono text-lg font-bold text-ink">7–14 Hari</div>
                        <div class="text-xs text-muted mt-0.5">Waktu produksi</div>
                    </div>
                    <div>
                        <div class="font-mono text-lg font-bold text-ink"><?= e($lowestPriceShort) ?></div>
                        <div class="text-xs text-muted mt-0.5">Mulai per pcs</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 flex justify-center lg:justify-end">
                <img src="<?= e(asset('assets/images/main-logo.png')) ?>" alt="EIGHTEEN Custom Apparel" class="w-full max-w-sm lg:max-w-md object-contain">
            </div>
        </div>
    </section>

    <!-- Keunggulan Section -->
    <section id="features" class="lg:min-h-[calc(100svh-64px)] flex items-center bg-surface border-b border-gray-200 py-20 lg:py-24">
        <div class="w-full max-w-7xl mx-auto px-6 space-y-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                <div class="lg:col-span-7">
                    <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                        Standar Produksi Konveksi EIGHTEEN
                    </h2>
                </div>
                <div class="lg:col-span-5">
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Setiap pesanan dikerjakan dengan alur terukur dari persiapan pola, cetak sublimasi, hingga kontrol kualitas sebelum pengiriman.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 border-t border-gray-200 divide-y md:divide-y-0 md:divide-x divide-gray-200">
                <div class="py-8 md:pr-8 lg:pr-10 space-y-3">
                    <span class="font-mono text-xs font-semibold text-accent tabular-nums">01</span>
                    <h3 class="text-base font-bold text-ink">Produksi Presisi &amp; Cepat</h3>
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Dilengkapi mesin sublimasi modern dan penjahit berpengalaman untuk menjaga konsistensi warna, potongan pola, serta daya tahan jahitan.
                    </p>
                </div>
                <div class="py-8 md:px-8 lg:px-10 space-y-3">
                    <span class="font-mono text-xs font-semibold text-accent tabular-nums">02</span>
                    <h3 class="text-base font-bold text-ink">Pelacakan Tahap Real-Time</h3>
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Pantau langsung status pengerjaan pesanan Anda dari antrean, print, press, pola, jahit, hingga siap kirim menggunakan kode order.
                    </p>
                </div>
                <div class="py-8 md:pl-8 lg:pl-10 space-y-3">
                    <span class="font-mono text-xs font-semibold text-accent tabular-nums">03</span>
                    <h3 class="text-base font-bold text-ink">Kustomisasi Penuh Per Pemain</h3>
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Bebas menentukan desain jersey, ukuran berbeda tiap pemain, nama punggung, nomor, hingga penempatan logo sponsor tanpa batas warna.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Editorial Dark Action Band -->
    <section id="cta" class="bg-[#0F172A] text-white py-20 lg:py-24 border-b border-slate-800">
        <div class="w-full max-w-7xl mx-auto px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-3">
                <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                    Siap Memproduksi Jersey untuk Tim Anda?
                </h2>
                <p class="text-pretty text-slate-300 text-sm sm:text-base leading-relaxed max-w-prose">
                    Kirimkan referensi desain atau detail kebutuhan tim Anda. Tim produksi kami siap membantu dari konsultasi bahan hingga pengiriman.
                </p>
            </div>
            <div class="lg:col-span-5 flex flex-col sm:flex-row lg:justify-end gap-3">
                <a href="<?= e(route('custom-order.form')) ?>" class="btn-press inline-flex items-center justify-center min-h-[46px] bg-accent hover:bg-accentHover text-white font-semibold px-7 py-3 rounded-lg text-sm">
                    Pesan Custom Apparel
                </a>
                <a href="<?= e(route('login')) ?>" class="btn-press inline-flex items-center justify-center min-h-[46px] bg-transparent hover:bg-white/10 border border-slate-400 text-white font-semibold px-7 py-3 rounded-lg text-sm">
                    Masuk Staf
                </a>
            </div>
        </div>
    </section>

    <!-- Tracking Section -->
    <section id="tracker" class="lg:min-h-[calc(100svh-64px)] flex items-center bg-white border-b border-gray-200 py-20 lg:py-24">
        <div class="w-full max-w-7xl mx-auto px-6 space-y-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                <div class="lg:col-span-7">
                    <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                        Lacak Status Produksi Pesanan
                    </h2>
                </div>
                <div class="lg:col-span-5">
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Masukkan nomor pesanan Anda untuk melihat tahap pengerjaan terbaru langsung dari sistem produksi kami.
                    </p>
                </div>
            </div>

            <div x-data="{
                orderCode: '',
                loading: false,
                errorMsg: '',
                orderData: null,
                stages: [],
                translateStatus(status) {
                    if (!status) return '-';
                    const s = status.toLowerCase();
                    if (s === 'draft') return 'Draf';
                    if (s === 'confirmed') return 'Dikonfirmasi';
                    if (s === 'in production' || s === 'in_production') return 'Dalam Produksi';
                    if (s === 'ready to ship' || s === 'ready_to_ship') return 'Siap Dikirim';
                    if (s === 'completed') return 'Selesai';
                    if (s === 'cancelled') return 'Dibatalkan';
                    return status;
                },
                stageStatusLabel(status) {
                    if (status === 'completed') return 'Selesai';
                    if (status === 'active') return 'Sedang diproses';
                    return 'Menunggu';
                },
                trackOrder() {
                    if (!this.orderCode.trim()) {
                        this.errorMsg = 'Masukkan nomor pesanan (contoh: ORD-202612-0002) lalu pilih Lacak Pesanan.';
                        this.orderData = null;
                        this.$nextTick(() => this.$refs.orderInput && this.$refs.orderInput.focus());
                        return;
                    }
                    this.loading = true;
                    this.errorMsg = '';
                    this.orderData = null;
                    fetch(`<?= e(route('orders.track-public')) ?>?code=${encodeURIComponent(this.orderCode.trim())}`)
                        .then(res => {
                            if (!res.ok) {
                                return res.json().then(data => { throw new Error(data.message || 'Pesanan tidak ditemukan. Periksa kembali nomor pesanan Anda lalu coba lagi.'); });
                            }
                            return res.json();
                        })
                        .then(data => {
                            if (data.success) {
                                this.orderData = data.order;
                                this.stages = data.stages;
                            } else {
                                this.errorMsg = data.message || 'Gagal memuat status pesanan. Periksa nomor pesanan lalu coba lagi.';
                            }
                        })
                        .catch(err => {
                            this.errorMsg = err.message || 'Gagal memuat status pesanan. Periksa koneksi Anda lalu coba lagi.';
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                }
            }" class="w-full bg-surface border border-gray-200 rounded-xl p-6 md:p-8">
                <form @submit.prevent="trackOrder()" class="space-y-2.5" novalidate>
                    <label for="order-code-input" class="block text-xs font-semibold text-ink">Nomor Pesanan</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <input id="order-code-input"
                                   x-ref="orderInput"
                                   name="code"
                                   type="text"
                                   autocomplete="off"
                                   x-model="orderCode"
                                   :aria-invalid="Boolean(errorMsg)"
                                   :aria-describedby="errorMsg ? 'tracker-error' : null"
                                   placeholder="Contoh: ORD-202612-0002"
                                   class="w-full min-h-[46px] bg-white border border-gray-500 focus:border-accent focus:ring-1 focus:ring-accent rounded-lg px-4 py-3 font-mono text-base sm:text-sm text-ink placeholder-gray-500 transition-colors">
                        </div>
                        <button type="submit" :disabled="loading"
                                class="btn-press inline-flex items-center justify-center min-h-[46px] bg-accent hover:bg-accentHover disabled:bg-gray-600 disabled:text-white disabled:cursor-not-allowed text-white font-semibold px-7 py-3 rounded-lg text-sm">
                            <span x-text="loading ? 'Mencari...' : 'Lacak Pesanan'">Lacak Pesanan</span>
                        </button>
                    </div>
                </form>

                <!-- Stable live region for status & error announcements -->
                <div role="status" aria-live="polite">
                    <div id="tracker-error" x-show="errorMsg" x-cloak class="mt-4 p-4 bg-red-50 border border-red-300 rounded-lg text-red-700 text-xs font-semibold">
                        <span x-text="errorMsg"></span>
                    </div>
                </div>

                <div x-show="orderData" x-cloak class="mt-8 space-y-8">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 p-5 bg-white border border-gray-200 rounded-lg tabular-nums">
                        <div>
                            <div class="text-xs text-muted">Nomor Pesanan</div>
                            <div class="font-mono text-sm font-bold text-ink mt-1" x-text="orderData?.order_number"></div>
                        </div>
                        <div>
                            <div class="text-xs text-muted">Status Saat Ini</div>
                            <div class="text-sm font-bold text-accent mt-1" x-text="translateStatus(orderData?.status)"></div>
                        </div>
                        <div>
                            <div class="text-xs text-muted">Tanggal Masuk</div>
                            <div class="text-sm font-bold text-ink mt-1" x-text="orderData?.date"></div>
                        </div>
                        <div>
                            <div class="text-xs text-muted">Estimasi Selesai</div>
                            <div class="text-sm font-bold text-ink mt-1" x-text="orderData?.deadline"></div>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-muted">Tahapan Produksi</h3>
                        <ol class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-8 gap-y-6 gap-x-3">
                            <template x-for="(stage, index) in stages" :key="index">
                                <li class="flex flex-col items-center text-center px-1"
                                    :aria-current="stage.status === 'active' ? 'step' : null">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center border-2 flex-shrink-0 transition-colors"
                                         :class="{
                                             'bg-[#00880d] border-[#00880d] text-white': stage.status === 'completed',
                                             'bg-accent border-accent text-white ring-4 ring-accent/15': stage.status === 'active',
                                             'bg-white border-gray-500 text-muted': stage.status === 'pending'
                                         }">
                                        <template x-if="stage.status === 'completed'">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="stage.status !== 'completed'">
                                            <span class="font-mono text-[11px] font-bold tabular-nums" x-text="index + 1"></span>
                                        </template>
                                    </div>
                                    <span class="text-xs font-semibold mt-2 leading-tight w-full"
                                          :title="stage.name"
                                          :class="stage.status === 'pending' ? 'text-muted' : 'text-ink'"
                                          x-text="stage.name"></span>
                                    <span class="text-[11px] font-medium mt-0.5"
                                          :class="stage.status === 'active' ? 'text-accent font-semibold' : 'text-muted'"
                                          x-text="stageStatusLabel(stage.status)"></span>
                                </li>
                            </template>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section id="pricing" class="lg:min-h-[calc(100svh-64px)] flex items-center bg-surface border-b border-gray-200 py-20 lg:py-24">
        <div class="w-full max-w-7xl mx-auto px-6 space-y-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                <div class="lg:col-span-7">
                    <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                        Paket Harga Jersey Custom
                    </h2>
                </div>
                <div class="lg:col-span-5">
                    <p class="text-pretty text-sm text-muted leading-relaxed">
                        Harga transparan untuk Paket Silver &amp; Paket Gold dengan pilihan cetak Half Print maupun Full Print, langsung tersinkronisasi dengan sistem pemesanan kami.
                    </p>
                </div>
            </div>

            <!-- 2 Side-by-Side Package Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                <!-- Paket Silver -->
                <article class="p-7 sm:p-8 rounded-xl bg-white border border-gray-200 flex flex-col">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="text-xl font-extrabold tracking-tight text-ink"><?= e($silverPkg['name']) ?></h3>
                        <span class="font-mono text-xs font-semibold uppercase tracking-wider text-muted">Standar</span>
                    </div>
                    <p class="text-pretty text-sm text-muted mt-2 mb-6 leading-relaxed">
                        <?= e($silverPkg['description']) ?>
                    </p>

                    <!-- 2-Column Price Strip -->
                    <div class="grid grid-cols-2 gap-4 py-5 mb-6 border-y border-gray-200 tabular-nums">
                        <div class="pr-4 border-r border-gray-200">
                            <div class="text-xs font-semibold uppercase tracking-wider text-muted">Half Print</div>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1">
                                <span class="text-xl sm:text-2xl xl:text-[28px] font-extrabold tracking-tight text-ink"><?= e($fmtRp($silverPkg['half_print_price'])) ?></span>
                                <span class="text-xs text-muted">/pcs</span>
                            </div>
                        </div>
                        <div class="pl-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-muted">Full Print</div>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1">
                                <span class="text-xl sm:text-2xl xl:text-[28px] font-extrabold tracking-tight text-ink"><?= e($fmtRp($silverPkg['full_print_price'])) ?></span>
                                <span class="text-xs text-muted">/pcs</span>
                            </div>
                        </div>
                    </div>

                    <ul class="space-y-3.5 mb-8 flex-1 text-sm text-ink leading-relaxed">
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Bahan <strong><?= e($typeA['name']) ?></strong> (<?= e(implode(', ', $typeA['materials'])) ?> — <?= $typeA['price_delta'] > 0 ? e($fmtDelta($typeA['price_delta']) . '/pcs') : 'termasuk' ?>)
                                atau <strong><?= e($typeB['name']) ?></strong> (<?= e(implode(', ', $typeB['materials'])) ?> — <span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($typeB['price_delta'])) ?>/pcs</span>)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Opsi tambahan <strong><?= e($logoBordir['name']) ?></strong> (<span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($logoBordir['price_delta'])) ?>/pcs</span>)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>Rincian ukuran lengkap <strong><?= e($sizeRangeLabel) ?></strong></span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>Pelacakan produksi <strong>9 tahap</strong> secara real-time</span>
                        </li>
                    </ul>

                    <a href="<?= e(route('custom-order.form', ['package' => 'silver'])) ?>" class="btn-press w-full inline-flex items-center justify-center min-h-[46px] bg-ink hover:bg-gray-800 text-white font-semibold px-6 py-3 rounded-lg text-sm">
                        Pesan Paket Silver
                    </a>
                </article>

                <!-- Paket Gold (Featured Editorial Highlight) -->
                <article class="p-7 sm:p-8 rounded-xl bg-white border border-[#005BB5] ring-1 ring-[#005BB5] flex flex-col">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="text-xl font-extrabold tracking-tight text-ink"><?= e($goldPkg['name']) ?></h3>
                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-accent">Pilihan Utama</span>
                    </div>
                    <p class="text-pretty text-sm text-muted mt-2 mb-6 leading-relaxed">
                        <?= e($goldPkg['description']) ?>
                    </p>

                    <!-- 2-Column Price Strip -->
                    <div class="grid grid-cols-2 gap-4 py-5 mb-6 border-y border-gray-200 tabular-nums">
                        <div class="pr-4 border-r border-gray-200">
                            <div class="text-xs font-semibold uppercase tracking-wider text-muted">Half Print</div>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1">
                                <span class="text-xl sm:text-2xl xl:text-[28px] font-extrabold tracking-tight text-ink"><?= e($fmtRp($goldPkg['half_print_price'])) ?></span>
                                <span class="text-xs text-muted">/pcs</span>
                            </div>
                        </div>
                        <div class="pl-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-muted">Full Print</div>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1">
                                <span class="text-xl sm:text-2xl xl:text-[28px] font-extrabold tracking-tight text-ink"><?= e($fmtRp($goldPkg['full_print_price'])) ?></span>
                                <span class="text-xs text-muted">/pcs</span>
                            </div>
                        </div>
                    </div>

                    <ul class="space-y-3.5 mb-8 flex-1 text-sm text-ink leading-relaxed">
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Semua pilihan bahan <strong><?= e($typeA['name']) ?></strong> (<span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($typeA['price_delta'])) ?></span>) &amp; <strong><?= e($typeB['name']) ?></strong> (<span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($typeB['price_delta'])) ?>/pcs</span>)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Opsi tambahan <strong><?= e($logoRubber['name']) ?></strong> (<span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($logoRubber['price_delta'])) ?>/pcs</span>)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Pilihan Kerah Gold (<?php foreach ($goldCollars as $idx => $collar): ?><?= $idx > 0 ? ', ' : '' ?><?= e($collar['name']) ?> <span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($collar['price_delta'])) ?></span><?php endforeach; ?>)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Opsi <strong><?= e($goldButton['name']) ?></strong> (<span class="font-mono text-xs font-semibold text-ink tabular-nums"><?= e($fmtDelta($goldButton['price_delta'])) ?>/pcs</span> untuk semua kerah Gold)
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-accent mt-1 text-xs flex-shrink-0" aria-hidden="true"></i>
                            <span>Rincian ukuran lengkap <strong><?= e($sizeRangeLabel) ?></strong> &amp; pelacakan produksi 9 tahap</span>
                        </li>
                    </ul>

                    <a href="<?= e(route('custom-order.form', ['package' => 'gold'])) ?>" class="btn-press w-full inline-flex items-center justify-center min-h-[46px] bg-accent hover:bg-accentHover text-white font-semibold px-6 py-3 rounded-lg text-sm">
                        Pesan Paket Gold
                    </a>
                </article>
            </div>

            <!-- Architectural Summary Grid: Rincian Pilihan Bahan & Opsi Tambahan -->
            <div class="rounded-xl bg-white border border-gray-200 overflow-hidden">
                <div class="px-6 sm:px-8 py-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-ink">Rincian Pilihan Bahan &amp; Opsi Tambahan</h3>
                        <p class="text-xs text-muted mt-0.5">Tambahan biaya per pcs dihitung transparan sesuai spesifikasi pesanan Anda.</p>
                    </div>
                    <span class="font-mono text-xs font-medium text-muted tabular-nums">Ukuran standar <?= e($sizeRangeLabel) ?></span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-gray-200">
                    <!-- Column 1: Bahan Tipe A & B -->
                    <div class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-accent">01 · Bahan Tipe A &amp; B</span>
                            <span class="text-xs text-muted">Silver &amp; Gold</span>
                        </div>
                        <ul class="space-y-4 text-sm">
                            <li class="space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold text-ink"><?= e($typeA['name']) ?></span>
                                    <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($typeA['price_delta'])) ?>/pcs</span>
                                </div>
                                <p class="text-xs text-muted leading-relaxed"><?= e(implode(', ', $typeA['materials'])) ?></p>
                            </li>
                            <li class="pt-3 border-t border-gray-100 space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold text-ink"><?= e($typeB['name']) ?></span>
                                    <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($typeB['price_delta'])) ?>/pcs</span>
                                </div>
                                <p class="text-xs text-muted leading-relaxed"><?= e(implode(', ', $typeB['materials'])) ?></p>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 2: Tambahan Logo -->
                    <div class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-accent">02 · Tambahan Logo</span>
                            <span class="text-xs text-muted">Opsional</span>
                        </div>
                        <ul class="space-y-4 text-sm">
                            <li class="space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold text-ink"><?= e($logoBordir['name']) ?></span>
                                    <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($logoBordir['price_delta'])) ?>/pcs</span>
                                </div>
                                <p class="text-xs text-muted">Tersedia pada <?= e($silverPkg['name']) ?></p>
                            </li>
                            <li class="pt-3 border-t border-gray-100 space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold text-ink"><?= e($logoRubber['name']) ?></span>
                                    <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($logoRubber['price_delta'])) ?>/pcs</span>
                                </div>
                                <p class="text-xs text-muted">Tersedia pada <?= e($goldPkg['name']) ?></p>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 3: Kerah & Kancing Khusus Gold -->
                    <div class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-accent">03 · Kerah &amp; Kancing</span>
                            <span class="text-xs text-muted">Khusus Gold</span>
                        </div>
                        <ul class="space-y-2.5 text-sm">
                            <li class="flex items-baseline justify-between gap-3">
                                <span class="text-muted"><?= e($standardCollar['name']) ?></span>
                                <span class="font-mono text-xs font-semibold text-muted tabular-nums shrink-0"><?= e($fmtDelta($standardCollar['price_delta'])) ?>/pcs</span>
                            </li>
                            <?php foreach ($goldCollars as $collar): ?>
                            <li class="flex items-baseline justify-between gap-3">
                                <span class="font-semibold text-ink"><?= e($collar['name']) ?></span>
                                <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($collar['price_delta'])) ?>/pcs</span>
                            </li>
                            <?php endforeach; ?>
                            <li class="pt-3 mt-1 border-t border-gray-100 space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold text-ink"><?= e($goldButton['name']) ?></span>
                                    <span class="font-mono text-xs font-semibold text-ink tabular-nums shrink-0"><?= e($fmtDelta($goldButton['price_delta'])) ?>/pcs</span>
                                </div>
                                <p class="text-xs text-muted">Berlaku untuk semua variasi kerah Gold</p>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimoni Section -->
    <section id="testimonials" class="bg-white border-b border-gray-200 py-20 lg:py-24">
        <div class="w-full max-w-7xl mx-auto px-6 space-y-12">
            <div class="max-w-xl">
                <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                    Dipercaya Tim Olahraga &amp; Korporasi
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 border-t border-gray-200 divide-y md:divide-y-0 md:divide-x divide-gray-200">
                <blockquote class="py-8 md:pr-8 lg:pr-10 flex flex-col justify-between space-y-6">
                    <p class="text-pretty text-sm text-ink leading-relaxed">
                        &ldquo;Hasil cetakan warna jersey sesuai dengan mockup desain yang kami kirim. Fitur pelacakan produksinya memudahkan kami memantau progres pengerjaan.&rdquo;
                    </p>
                    <footer>
                        <div class="text-sm font-bold text-ink">Andi Permana</div>
                        <div class="text-xs text-muted">Kapten, FC Garuda</div>
                    </footer>
                </blockquote>

                <blockquote class="py-8 md:px-8 lg:px-10 flex flex-col justify-between space-y-6">
                    <p class="text-pretty text-sm text-ink leading-relaxed">
                        &ldquo;Pengelolaan roster nama, nomor, dan ukuran per pemain berjalan rapi tanpa kesalahan cetak. Pengiriman selesai tepat sebelum turnamen dimulai.&rdquo;
                    </p>
                    <footer>
                        <div class="text-sm font-bold text-ink">Rian Dewantara</div>
                        <div class="text-xs text-muted">Manajer, Nusantara Five Esports</div>
                    </footer>
                </blockquote>

                <blockquote class="py-8 md:pl-8 lg:pl-10 flex flex-col justify-between space-y-6">
                    <p class="text-pretty text-sm text-ink leading-relaxed">
                        &ldquo;Administrasi faktur dan konfirmasi bukti transfer sangat tertib. Memudahkan proses pengadaan seragam tim untuk kebutuhan internal perusahaan.&rdquo;
                    </p>
                    <footer>
                        <div class="text-sm font-bold text-ink">Siti Halimah</div>
                        <div class="text-xs text-muted">Procurement, Bank Central</div>
                    </footer>
                </blockquote>
            </div>
        </div>
    </section>

    <!-- FAQ Section (2-column split + symmetric 250ms transitions-polish accordion) -->
    <section id="faq" class="bg-surface border-b border-gray-200 py-20 lg:py-24">
        <div class="w-full max-w-7xl mx-auto px-6 grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            <div class="lg:col-span-5 space-y-5">
                <h2 class="text-balance text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                    Pertanyaan Umum
                </h2>
                <p class="text-pretty text-sm text-muted leading-relaxed">
                    Informasi ringkas mengenai cara pemesanan, estimasi pengerjaan, dan alur konfirmasi pembayaran di EIGHTEEN.
                </p>
                <div class="pt-1">
                    <a href="<?= e(route('custom-order.form')) ?>" class="btn-press inline-flex items-center justify-center min-h-[46px] bg-accent hover:bg-accentHover text-white font-semibold px-7 py-3 rounded-lg text-sm">
                        Pesan Custom Apparel
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7 border-t border-gray-200 divide-y divide-gray-200" x-data="{ open: 1 }">
                <div>
                    <button type="button" @click="open = open === 1 ? null : 1" :aria-expanded="open === 1" aria-controls="faq-panel-1"
                            class="w-full min-h-[56px] py-5 flex items-center justify-between text-left gap-4">
                        <h3 class="text-sm sm:text-base font-bold text-ink">Bagaimana cara melacak pesanan pakaian saya?</h3>
                        <span class="font-mono text-lg text-muted flex-shrink-0 transition-transform duration-[250ms]" :class="open === 1 ? 'rotate-180' : ''" x-text="open === 1 ? '−' : '+'" aria-hidden="true"></span>
                    </button>
                    <div id="faq-panel-1" x-show="open === 1" x-cloak
                         x-transition:enter="transition ease-out duration-[250ms]"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-out duration-[250ms]"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="pb-5 text-pretty text-sm text-muted leading-relaxed">
                        Masukkan nomor pesanan Anda (misalnya ORD-202612-0002) pada kolom Lacak Status Produksi di atas untuk melihat progres pengerjaan secara langsung.
                    </div>
                </div>

                <div>
                    <button type="button" @click="open = open === 2 ? null : 2" :aria-expanded="open === 2" aria-controls="faq-panel-2"
                            class="w-full min-h-[56px] py-5 flex items-center justify-between text-left gap-4">
                        <h3 class="text-sm sm:text-base font-bold text-ink">Berapa lama estimasi waktu produksi jersey custom?</h3>
                        <span class="font-mono text-lg text-muted flex-shrink-0 transition-transform duration-[250ms]" :class="open === 2 ? 'rotate-180' : ''" x-text="open === 2 ? '−' : '+'" aria-hidden="true"></span>
                    </button>
                    <div id="faq-panel-2" x-show="open === 2" x-cloak
                         x-transition:enter="transition ease-out duration-[250ms]"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-out duration-[250ms]"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="pb-5 text-pretty text-sm text-muted leading-relaxed">
                        Rata-rata pengerjaan produksi jersey berkisar antara 7 hingga 14 hari kerja setelah desain final disetujui dan uang muka (DP) terkonfirmasi.
                    </div>
                </div>

                <div>
                    <button type="button" @click="open = open === 3 ? null : 3" :aria-expanded="open === 3" aria-controls="faq-panel-3"
                            class="w-full min-h-[56px] py-5 flex items-center justify-between text-left gap-4">
                        <h3 class="text-sm sm:text-base font-bold text-ink">Bagaimana cara mengirim bukti pembayaran DP atau pelunasan?</h3>
                        <span class="font-mono text-lg text-muted flex-shrink-0 transition-transform duration-[250ms]" :class="open === 3 ? 'rotate-180' : ''" x-text="open === 3 ? '−' : '+'" aria-hidden="true"></span>
                    </button>
                    <div id="faq-panel-3" x-show="open === 3" x-cloak
                         x-transition:enter="transition ease-out duration-[250ms]"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-out duration-[250ms]"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="pb-5 text-pretty text-sm text-muted leading-relaxed">
                        Klien dapat mengirimkan bukti transfer melalui WhatsApp admin resmi kami atau email dengan menyertakan nomor pesanan.
                    </div>
                </div>
            </div>
        </div>
    </section>

    </main>

    <!-- Footer -->
    <footer class="max-w-7xl mx-auto px-6 py-10 flex flex-col sm:flex-row justify-between items-center text-xs text-muted gap-4">
        <div>&copy; 2026 EIGHTEEN Custom Apparel. Hak Cipta Dilindungi Undang-Undang.</div>
        <div class="flex items-center gap-1 font-medium">
            Made with <i class="fa-solid fa-heart text-red-600 mx-0.5" aria-hidden="true"></i> by <span class="font-bold text-ink">Code with Andi</span>
        </div>
    </footer>

    <!-- Header Shadow & Scrollspy -->
    <script>
        const header = document.getElementById('main-header');
        const trackedIds = ['hero', 'features', 'tracker', 'pricing', 'testimonials', 'faq'];
        const sections = trackedIds.map(id => document.getElementById(id)).filter(Boolean);
        const navLinks = document.querySelectorAll('#nav-links a');

        window.addEventListener('scroll', () => {
            header.classList.toggle('shadow-sm', window.scrollY > 10);

            const headerHeight = header ? header.offsetHeight : 64;
            let current = 'hero';
            sections.forEach(section => {
                if ((window.scrollY + headerHeight + 8) >= section.offsetTop) {
                    current = section.getAttribute('id');
                }
            });

            navLinks.forEach(link => {
                const isActive = link.getAttribute('href') === '#' + current;
                link.classList.toggle('text-accent', isActive);
                link.classList.toggle('text-muted', !isActive);
            });
        }, { passive: true });
    </script>
</body>
</html>
