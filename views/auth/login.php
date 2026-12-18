<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Masuk ke panel operasional dan ERP EIGHTEEN Custom Apparel.">
    <meta name="theme-color" content="#111827">
    <title>Masuk Staf & Admin — EIGHTEEN</title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
    <style>
        [x-cloak] { display: none !important; }
        a:focus-visible, button:focus-visible, input:focus-visible {
            outline: 2px solid #005BB5;
            outline-offset: 2px;
        }
        .liquid-glass-header {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.56) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 1px 0 rgba(17, 24, 39, 0.06), 0 8px 24px -12px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        .studio-canvas {
            background-color: #FAFAFA;
            background-image: radial-gradient(rgba(17, 24, 39, 0.06) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        @media (prefers-reduced-motion: no-preference) {
            @keyframes fadeUp {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .reveal { animation: fadeUp 280ms cubic-bezier(0.22, 1, 0.36, 1) both; }
            .btn-press {
                transition: background-color 160ms ease, color 160ms ease, border-color 160ms ease, transform 140ms cubic-bezier(0.2, 0, 0, 1);
            }
            .btn-press:not(:disabled):active { transform: scale(0.98); }
        }
    </style>
</head>
<body class="min-h-[100dvh] studio-canvas text-[#111827] font-sans antialiased flex flex-col justify-between overflow-x-clip selection:bg-[#005BB5]/15 selection:text-[#005BB5]">

    <!-- Topbar Header (Liquid Glass) -->
    <header class="liquid-glass-header w-full sticky top-0 z-30 pt-[env(safe-area-inset-top)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="<?= e(url('/')) ?>" class="inline-flex items-center gap-2.5 min-h-[44px] focus-visible:rounded-lg">
                <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="" aria-hidden="true" class="h-7 w-7 object-contain">
                <span class="text-base font-extrabold tracking-[0.14em] text-[#111827]">EIGHTEEN</span>
            </a>
            <a href="<?= e(url('/')) ?>" class="inline-flex items-center gap-2 min-h-[40px] px-3 rounded-lg text-xs font-semibold text-[#4B5563] hover:text-[#111827] hover:bg-gray-100/80 transition-colors">
                <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </header>

    <!-- Single-Side Centered Login Card -->
    <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-10 sm:py-14">
        <div class="w-full max-w-[440px] reveal">
            <div class="bg-white border border-gray-200 rounded-2xl shadow-[0_12px_36px_-18px_rgba(15,23,42,0.16)] overflow-hidden">

                <div class="p-6 sm:p-8">
                    <!-- Heading -->
                    <div class="mb-7">
                        <h1 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#111827] leading-tight">
                            Masuk ke Panel Staf
                        </h1>
                        <p class="mt-2 text-sm text-[#4B5563] leading-relaxed">
                            Gunakan akun staf atau admin untuk mengelola produksi, faktur, dan absensi tim.
                        </p>
                    </div>

                    <?php if ($errors->any()): ?>
                        <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-3.5 rounded-xl text-xs space-y-1.5 mb-6" role="alert">
                            <div class="font-bold flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation text-red-600" aria-hidden="true"></i>
                                <span>Gagal Masuk</span>
                            </div>
                            <ul class="list-disc pl-5 space-y-0.5">
                                <?php foreach ($errors->all() as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (session_get('error')): ?>
                        <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-3.5 rounded-xl text-xs font-medium mb-6 flex items-start gap-2.5" role="alert">
                            <i class="fa-solid fa-circle-exclamation text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span><?= e(session_get('error')) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Form Control -->
                    <form action="<?= e(route('login.post')) ?>" method="POST"
                          class="space-y-5"
                          x-data="{ showPass: false, submitting: false }"
                          @submit="submitting = true">
                        <?= csrf_field() ?>

                        <div class="space-y-1.5">
                            <label for="email" class="block text-xs font-semibold text-[#111827]">Alamat Email</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#6B7280]" aria-hidden="true">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </span>
                                <input id="email" name="email" type="email" autocomplete="email" required autofocus value="<?= e(old('email')) ?>"
                                       placeholder="Masukkan alamat email Anda"
                                       class="w-full min-h-[48px] pl-10 pr-3.5 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="password" class="block text-xs font-semibold text-[#111827]">Kata Sandi</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#6B7280]" aria-hidden="true">
                                    <i class="fa-solid fa-lock text-xs"></i>
                                </span>
                                <input id="password" name="password" :type="showPass ? 'text' : 'password'" autocomplete="current-password" required
                                       placeholder="Masukkan kata sandi"
                                       class="w-full min-h-[48px] pl-10 pr-12 py-2.5 bg-white border border-gray-400 hover:border-gray-600 rounded-xl text-base sm:text-sm text-[#111827] placeholder-gray-500 focus:border-[#005BB5] focus:ring-2 focus:ring-[#005BB5]/15 transition-colors">
                                <button type="button" @click="showPass = !showPass"
                                        :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#4B5563] hover:text-[#111827] transition-colors">
                                    <i class="fa-regular text-sm" :class="showPass ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label for="remember" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input id="remember" name="remember" type="checkbox"
                                       class="h-4 w-4 rounded border-gray-500 text-[#005BB5] focus:ring-[#005BB5]">
                                <span class="text-xs font-medium text-[#4B5563]">Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        <button type="submit" :disabled="submitting"
                                class="btn-press group w-full min-h-[48px] px-5 py-3 bg-[#111827] hover:bg-[#005BB5] text-white text-sm font-semibold rounded-xl flex items-center justify-center gap-2.5 disabled:opacity-60 disabled:cursor-not-allowed">
                            <i x-show="submitting" x-cloak class="fa-solid fa-spinner fa-spin text-xs" aria-hidden="true"></i>
                            <span x-text="submitting ? 'Memverifikasi akun...' : 'Masuk ke Panel'">Masuk ke Panel</span>
                            <i x-show="!submitting" class="fa-solid fa-arrow-right text-xs transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>

                <!-- Card Footer Strip -->
                <div class="px-6 sm:px-8 py-4 bg-[#FAFAFA] border-t border-gray-200 flex items-center justify-between gap-3 text-xs text-[#4B5563]">
                    <span>Ingin memesan jersey custom?</span>
                    <a href="<?= e(route('custom-order.form')) ?>" class="font-semibold text-[#005BB5] hover:text-[#004891] hover:underline inline-flex items-center gap-1 shrink-0">
                        <span>Formulir Order</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full border-t border-gray-200 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#4B5563]">
            <span>&copy; 2026 EIGHTEEN Custom Apparel</span>
            <span>Made with <i class="fa-solid fa-heart text-red-600 mx-0.5" aria-hidden="true"></i> by <strong class="text-[#111827]">Code with Andi</strong></span>
        </div>
    </footer>

</body>
</html>
