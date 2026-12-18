<?php
if (auth_check() && !auth_user()->canAccessAdminPanel()) {
    \Core\View::includePartial('layouts.employee-mobile');
    return;
}
?>
<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base-url" content="<?= e(base_url_prefix()) ?>">
    <title><?= e(\Core\View::yieldSection('title', 'ERP Eighteen')) ?></title>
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
                        primary: '#005BB5',
                        primaryDark: '#004891',
                        bgDark: '#FAFAFA',
                        bgLight: '#ffffff',
                        borderGray: '#E5E7EB',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>

    <!-- CRUD Helpers JS -->
    <script src="<?= e(asset('js/crud-helpers.js')) ?>"></script>

    <!-- AlpineJS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('adminLayout', () => ({
                sidebarOpen: false,
                deleteModalOpen: false,
                deleteActionUrl: '',
                confirmDelete(url) {
                    this.deleteActionUrl = url;
                    this.deleteModalOpen = true;
                },
                toasts: [],
                addToast(message, type = 'success') {
                    const id = Date.now() + Math.random().toString(36).substr(2, 9);
                    this.toasts.push({ id, message, type, show: true });
                    setTimeout(() => {
                        this.removeToast(id);
                    }, 5000);
                },
                removeToast(id) {
                    const index = this.toasts.findIndex(t => t.id === id);
                    if (index !== -1) {
                        this.toasts[index].show = false;
                        setTimeout(() => {
                            this.toasts = this.toasts.filter(t => t.id !== id);
                        }, 250);
                    }
                },
                init() {
                    try {
                        const pending = JSON.parse(sessionStorage.getItem('pending_toasts') || '[]');
                        const now = Date.now();
                        pending.forEach(toast => {
                            if (now - toast.timestamp < 5000) {
                                this.addToast(toast.message, toast.type);
                            }
                        });
                        sessionStorage.removeItem('pending_toasts');
                    } catch (e) {
                        console.error('Error loading pending toasts:', e);
                    }
                }
            }));
        });
    </script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            color: #111827;
        }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid #005BB5;
            outline-offset: 2px;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .liquid-glass-header {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74) 0%, rgba(255, 255, 255, 0.56) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 1px 0 rgba(17, 24, 39, 0.06), 0 8px 24px -12px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <?= \Core\View::stack('styles') ?>
</head>
<body class="min-h-[100dvh] text-[#111827] bg-[#FAFAFA] antialiased overflow-x-clip" x-data="adminLayout" x-init="
    <?php if (session_get('success')): ?>
        addToast(<?= e(json_encode((string) session_get('success'), JSON_UNESCAPED_UNICODE)) ?>, 'success');
    <?php endif; ?>
    <?php if (session_get('error')): ?>
        addToast(<?= e(json_encode((string) session_get('error'), JSON_UNESCAPED_UNICODE)) ?>, 'error');
    <?php endif; ?>
    <?php if ($errors->any()): ?>
        <?php foreach ($errors->all() as $error): ?>
            addToast(<?= e(json_encode((string) $error, JSON_UNESCAPED_UNICODE)) ?>, 'error');
        <?php endforeach; ?>
    <?php endif; ?>
">
    <div class="min-h-[100dvh] flex flex-col lg:flex-row lg:h-[100dvh] lg:overflow-hidden">

        <!-- Mobile & Tablet Sidebar Backdrop -->
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
             @click="sidebarOpen = false"
             style="display: none;"></div>

        <?php \Core\View::includePartial('layouts.sidebar'); ?>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0 bg-[#FAFAFA]">
            <!-- Top Header Bar (Liquid Glass) -->
            <header class="liquid-glass-header sticky top-0 z-30 flex min-h-[64px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 pt-[env(safe-area-inset-top)] flex-shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button @click="sidebarOpen = true" type="button" aria-label="Buka menu navigasi"
                            class="inline-flex items-center justify-center h-10 w-10 rounded-lg text-[#111827] hover:bg-gray-100 shrink-0 lg:hidden">
                        <i class="fa-solid fa-bars text-base" aria-hidden="true"></i>
                    </button>
                    <span class="text-base font-extrabold tracking-[0.12em] text-[#111827] truncate lg:hidden">EIGHTEEN</span>
                </div>

                <!-- User Profile Dropdown -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button @click="open = !open" type="button" class="flex items-center gap-3 focus:outline-none group min-h-[40px]">
                        <div class="text-right hidden sm:block">
                            <span class="text-xs font-semibold text-[#111827] block leading-tight group-hover:text-[#005BB5] transition-colors">
                                <?= e(auth_user()->name ?? 'Pengguna') ?>
                            </span>
                            <span class="text-[11px] text-[#4B5563] block leading-tight">
                                <?= e(auth_user()->role->name ?? 'Staf') ?>
                                <?php if (auth_user() && auth_user()->isFullAccess() && !auth_user()->isSuperAdmin()): ?>
                                    · <span class="font-semibold text-[#005BB5]">Full Access</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="h-9 w-9 rounded-lg bg-[#111827] flex items-center justify-center font-mono font-semibold text-white text-xs uppercase">
                            <?= e(substr(auth_user()->name ?? 'A', 0, 2)) ?>
                        </div>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-52 origin-top-right rounded-lg bg-white border border-gray-200 py-1 shadow-md z-50"
                         x-cloak>
                        <div class="px-4 py-2.5 border-b border-gray-100">
                            <p class="text-xs font-bold text-[#111827] truncate"><?= e(auth_user()->name ?? 'Pengguna') ?></p>
                            <p class="text-[11px] text-[#4B5563] truncate mt-0.5"><?= e(auth_user()->email ?? '') ?></p>
                        </div>
                        <a href="<?= e(url('/')) ?>" class="flex items-center px-4 py-2 text-xs font-medium text-[#4B5563] hover:text-[#111827] hover:bg-gray-50 transition-colors">
                            <i class="fa-solid fa-house mr-2.5 text-[11px]" aria-hidden="true"></i>
                            Halaman Utama
                        </a>
                        <a href="<?= e(route('settings.edit')) ?>" class="flex items-center px-4 py-2 text-xs font-medium text-[#4B5563] hover:text-[#111827] hover:bg-gray-50 transition-colors">
                            <i class="fa-solid fa-gear mr-2.5 text-[11px]" aria-hidden="true"></i>
                            Pengaturan Akun
                        </a>
                        <div class="border-t border-gray-100 my-1"></div>
                        <form action="<?= e(route('logout')) ?>" method="POST" class="w-full">
                            <?= csrf_field() ?>
                            <button type="submit" class="w-full flex items-center px-4 py-2 text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors text-left">
                                <i class="fa-solid fa-right-from-bracket mr-2.5 text-[11px]" aria-hidden="true"></i>
                                Keluar Panel
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <!-- Dashboard Body -->
            <main class="flex-1 min-h-0 lg:overflow-y-auto overscroll-contain p-4 sm:p-6 lg:p-8 pb-[max(2.5rem,env(safe-area-inset-bottom))] bg-[#FAFAFA]">
                <?= \Core\View::yieldSection('content') ?>
            </main>
        </div>
    </div>

    <!-- Page-specific Modals -->
    <?= \Core\View::stack('modals') ?>

    <!-- Global Delete Confirmation Modal -->
    <div x-show="deleteModalOpen"
         role="dialog" aria-modal="true" aria-labelledby="delete-modal-title"
         @keydown.escape.window="deleteModalOpen = false"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak>
        <div @click.outside="deleteModalOpen = false"
             class="bg-white rounded-xl shadow-lg max-w-md w-full overflow-hidden border border-gray-200">
            <div class="p-6">
                <h3 id="delete-modal-title" class="text-base font-bold text-[#111827]">Konfirmasi Hapus</h3>
                <p class="text-sm text-[#4B5563] leading-relaxed mt-2">Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="bg-[#FAFAFA] border-t border-gray-200 px-6 py-3.5 flex items-center justify-end gap-2.5">
                <button @click="deleteModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2 text-xs font-semibold text-[#111827] bg-white border border-gray-500 rounded-lg hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <form :action="deleteActionUrl" method="POST" class="inline">
                    <?= csrf_field() ?>
                    <?= method_field('DELETE') ?>
                    <button type="submit" class="inline-flex items-center justify-center px-4 py-2 text-xs font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="fixed top-5 right-5 z-[200] flex flex-col space-y-2.5 w-[90%] max-w-[360px] pointer-events-none">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="toast.show"
                 x-transition:enter="transition ease-out duration-200 transform"
                 x-transition:enter-start="translate-y-2 opacity-0"
                 x-transition:enter-end="translate-y-0 opacity-100"
                 x-transition:leave="transition ease-in duration-150 transform"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 :class="{
                     'bg-white border-emerald-300 text-[#111827]': toast.type === 'success',
                     'bg-white border-red-300 text-[#111827]': toast.type === 'error',
                     'bg-white border-amber-300 text-[#111827]': toast.type === 'warning'
                 }"
                 class="pointer-events-auto relative flex items-center pl-4 pr-10 py-3 rounded-lg border shadow-md"
                 role="alert">
                <span class="w-2 h-2 rounded-full mr-3 flex-shrink-0"
                      :class="{
                          'bg-emerald-600': toast.type === 'success',
                          'bg-red-600': toast.type === 'error',
                          'bg-amber-500': toast.type === 'warning'
                      }"></span>
                <div class="flex-1 text-xs font-medium leading-snug" x-text="toast.message"></div>
                <button @click="removeToast(toast.id)" type="button" aria-label="Tutup notifikasi"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition-colors">
                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </template>
    </div>

    <?= \Core\View::stack('scripts') ?>
</body>
</html>
