<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base-url" content="<?= e(base_url_prefix()) ?>">

    <title><?= e(\Core\View::yieldSection('title', 'Eighteen - Portal Karyawan')) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
    <meta name="description" content="Dasbor karyawan untuk sistem ERP Eighteen Custom Apparel.">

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
                        'accent-hover': '#004891',
                        surface: '#FAFAFA',
                        'surface-card': '#FFFFFF',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: #111827;
            background-color: #FAFAFA;
        }
        :focus-visible {
            outline: 2px solid #005BB5;
            outline-offset: 2px;
        }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .pb-safe {
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }
        .liquid-glass-header {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.56) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 1px 0 rgba(17, 24, 39, 0.06), 0 8px 24px -12px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        @media (prefers-reduced-motion: no-preference) {
            @keyframes fadeInUp {
                from { opacity: 0; transform: translateY(8px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .animate-fade-in-up {
                animation: fadeInUp 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
            }
            .animate-fade-in-up-delay-1 { animation-delay: 45ms; }
            .animate-fade-in-up-delay-2 { animation-delay: 90ms; }
            .animate-fade-in-up-delay-3 { animation-delay: 135ms; }
            .btn-press {
                transition: transform 120ms cubic-bezier(0.2, 0, 0, 1), background-color 150ms ease, border-color 150ms ease;
            }
            .btn-press:active {
                transform: scale(0.97);
            }
        }
    </style>
    <?= \Core\View::stack('styles') ?>
</head>
<body class="min-h-[100dvh] text-[#111827] bg-[#FAFAFA] overflow-x-clip">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#111827] focus:text-white focus:rounded-lg focus:text-sm focus:font-semibold">
        Lompat ke konten utama
    </a>

    <div class="min-h-[100dvh] flex flex-col max-w-lg mx-auto relative bg-[#FAFAFA] sm:border-x sm:border-gray-200">

        <!-- Top Header Bar (Liquid Glass) -->
        <header class="liquid-glass-header sticky top-0 z-30 pt-[env(safe-area-inset-top)] flex-shrink-0">
            <div class="flex items-center justify-between gap-2 px-4 h-14">
                <a href="<?= e(route('employee.dashboard')) ?>" class="flex items-center gap-2 text-[#111827] min-w-0 focus-visible:rounded-md">
                    <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="" class="h-7 w-7 object-contain shrink-0" aria-hidden="true">
                    <span class="text-sm font-extrabold tracking-tight uppercase shrink-0">EIGHTEEN</span>
                    <span class="text-xs font-medium text-[#4B5563] border-l border-gray-300 pl-2 truncate hidden xs:inline sm:inline">Portal Staf</span>
                </a>
                <div class="flex items-center shrink-0">
                    <form action="<?= e(route('logout')) ?>" method="POST" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" aria-label="Keluar dari akun" title="Keluar"
                                class="btn-press inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-gray-300 bg-white/90 hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs font-semibold text-[#111827] transition-colors">
                            <i class="fa-solid fa-right-from-bracket text-xs" aria-hidden="true"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Main Content (Natural Document Scroll) -->
        <main id="main-content" class="flex-1 px-4 pt-5 pb-[calc(5.5rem+env(safe-area-inset-bottom))]">
            <?php if (session_get('success')): ?>
                <div role="status" class="mb-4 rounded-lg bg-emerald-50 px-3.5 py-3 text-sm font-medium text-emerald-800 border border-emerald-200 flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check mt-0.5 text-emerald-700 shrink-0" aria-hidden="true"></i>
                    <span><?= e(session_get('success')) ?></span>
                </div>
            <?php endif; ?>
            <?php if (session_get('error')): ?>
                <div role="alert" class="mb-4 rounded-lg bg-red-50 px-3.5 py-3 text-sm font-medium text-red-800 border border-red-200 flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-xmark mt-0.5 text-red-700 shrink-0" aria-hidden="true"></i>
                    <span><?= e(session_get('error')) ?></span>
                </div>
            <?php endif; ?>

            <?= \Core\View::yieldSection('content') ?>
        </main>

        <!-- Bottom Navigation Bar -->
        <nav aria-label="Navigasi karyawan" class="fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-gray-200 max-w-lg mx-auto sm:border-x">
            <div class="flex items-center justify-center px-4 pt-2 pb-safe">
                <a href="<?= e(route('employee.dashboard')) ?>"
                   id="nav-absensi"
                   <?= route_is('employee.dashboard') ? 'aria-current="page"' : '' ?>
                   class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold transition-colors <?= route_is('employee.dashboard') ? 'bg-blue-50 text-[#005BB5]' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100' ?>">
                    <i class="fa-solid fa-fingerprint text-base" aria-hidden="true"></i>
                    <span>Absensi</span>
                </a>
            </div>
        </nav>

    </div>
    <?= \Core\View::stack('scripts') ?>
</body>
</html>
