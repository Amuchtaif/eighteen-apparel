<?php
$user = auth_user();
$isSuperAdmin = $user ? $user->isSuperAdmin() : false;
$isFullAccess = $user ? $user->isFullAccess() : false;
$isExecutive = $isSuperAdmin || $isFullAccess || ($user && $user->hasRole(['Owner']));
$canAccessPanel = $user ? $user->canAccessAdminPanel() : false;

$initialUnreadNotifications = auth_check()
    ? \App\Services\NotificationService::getUnreadCount((int) auth_id())
    : 0;

$mobileNavTabs = [
    [
        'id' => 'nav-absensi',
        'label' => 'Absensi',
        'href' => route('employee.dashboard'),
        'icon' => 'fa-fingerprint',
        'active' => route_is('employee.dashboard'),
    ],
];
if (can('production.view')) {
    $mobileNavTabs[] = [
        'id' => 'nav-monitoring',
        'label' => 'Monitoring',
        'href' => route('production.monitoring'),
        'icon' => 'fa-industry',
        'active' => route_is('production.*'),
    ];
}
if (can('orders.view')) {
    $mobileNavTabs[] = [
        'id' => 'nav-orders',
        'label' => 'Pesanan',
        'href' => route('orders.index'),
        'icon' => 'fa-cart-shopping',
        'active' => route_is('orders.*'),
    ];
}
if ($isExecutive) {
    $mobileNavTabs[] = [
        'id' => 'nav-dashboard',
        'label' => 'Dasbor',
        'href' => route('dashboard'),
        'icon' => 'fa-chart-pie',
        'active' => route_is('dashboard'),
    ];
} elseif ($canAccessPanel && count($mobileNavTabs) < 4) {
    $mobileNavTabs[] = [
        'id' => 'nav-settings',
        'label' => 'Akun',
        'href' => route('settings.edit'),
        'icon' => 'fa-gear',
        'active' => route_is('settings.edit'),
    ];
}
?>
<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base-url" content="<?= e(base_url_prefix()) ?>">
    <meta name="theme-color" content="#005BB5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Eighteen">

    <title><?= e(\Core\View::yieldSection('title', 'Eighteen - Portal Karyawan')) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset('assets/images/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(asset('assets/images/site.webmanifest')) ?>">
    <meta name="description" content="Dasbor karyawan dan monitoring produksi untuk sistem ERP Eighteen Custom Apparel.">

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

    <script src="<?= e(asset('js/realtime-notifications.js')) ?>"></script>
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
        @keyframes toastProgress {
            from { transform: scaleX(1); }
            to { transform: scaleX(0); }
        }
        @keyframes bellRing {
            0%, 100% { transform: rotate(0deg); }
            15% { transform: rotate(16deg); }
            30% { transform: rotate(-14deg); }
            45% { transform: rotate(11deg); }
            60% { transform: rotate(-8deg); }
            75% { transform: rotate(5deg); }
        }
        .animate-bell-ring {
            animation: bellRing 0.85s ease-in-out;
            transform-origin: top center;
        }
        .toast-progress-bar {
            transform-origin: left center;
            animation-name: toastProgress;
            animation-timing-function: linear;
            animation-fill-mode: forwards;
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
                <div class="relative flex items-center gap-2 shrink-0">
                    <!-- Compact Notification Bell Dropdown -->
                    <div x-data="notificationBell(<?= (int) $initialUnreadNotifications ?>, <?= (int) (auth_id() ?? 0) ?>)" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click="toggle()"
                                type="button"
                                aria-haspopup="true"
                                :aria-expanded="open.toString()"
                                :aria-label="unreadCount > 0 ? 'Notifikasi (' + unreadCount + ' belum dibaca)' : 'Notifikasi'"
                                title="Notifikasi"
                                class="btn-press relative inline-flex items-center justify-center h-9 w-9 rounded-lg border border-gray-300 bg-white/90 hover:bg-white hover:border-gray-400 text-[#111827] transition-colors cursor-pointer">
                            <i x-show="unreadCount > 0"
                               <?= $initialUnreadNotifications > 0 ? '' : 'style="display: none;"' ?>
                               :class="{ 'animate-bell-ring': ringing }"
                               class="fa-solid fa-bell text-[#005BB5] text-sm"
                               aria-hidden="true"></i>
                            <i x-show="unreadCount === 0"
                               <?= $initialUnreadNotifications > 0 ? 'style="display: none;"' : '' ?>
                               class="fa-regular fa-bell text-sm"
                               aria-hidden="true"></i>
                            <span x-show="unreadCount > 0"
                                  <?= $initialUnreadNotifications > 0 ? '' : 'style="display: none;"' ?>
                                  class="absolute -top-1 -right-1 inline-flex items-center justify-center pointer-events-none">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-500 opacity-60"></span>
                                <span x-text="unreadCount > 99 ? '99+' : unreadCount"
                                      class="relative inline-flex items-center justify-center bg-red-600 text-white text-[10px] font-bold font-mono tabular-nums min-w-[18px] h-[18px] px-1 rounded-full ring-2 ring-white leading-none">
                                    <?= $initialUnreadNotifications > 99 ? '99+' : ($initialUnreadNotifications > 0 ? (int) $initialUnreadNotifications : '') ?>
                                </span>
                            </span>
                        </button>

                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="transform opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="transform opacity-0 scale-95 -translate-y-1"
                             role="region"
                             aria-label="Daftar notifikasi"
                             class="absolute right-0 top-full mt-2 w-[min(calc(100vw-2rem),23rem)] origin-top-right rounded-xl bg-white border border-gray-200 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.22)] z-50 overflow-hidden"
                             x-cloak>
                            <!-- Panel Header -->
                            <div class="px-3.5 py-2.5 border-b border-gray-100 bg-[#FAFAFA] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3 class="text-xs font-bold text-[#111827] tracking-tight">Notifikasi</h3>
                                    <span x-show="unreadCount > 0"
                                          x-text="unreadCount > 99 ? '99+' : unreadCount"
                                          class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200/80 text-[10px] font-bold font-mono tabular-nums leading-none"></span>
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" title="Realtime aktif"></span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button @click="toggleSound()"
                                            type="button"
                                            :title="soundEnabled ? 'Suara aktif' : 'Suara dibisukan'"
                                            :aria-label="soundEnabled ? 'Bisukan suara notifikasi' : 'Aktifkan suara notifikasi'"
                                            class="inline-flex items-center justify-center h-7 w-7 rounded-md border transition-colors cursor-pointer"
                                            :class="soundEnabled ? 'border-gray-200 bg-white text-[#005BB5]' : 'border-gray-200 bg-gray-100 text-[#6B7280]'">
                                        <i class="fa-solid text-[11px]" :class="soundEnabled ? 'fa-volume-high' : 'fa-volume-xmark'" aria-hidden="true"></i>
                                    </button>
                                    <button x-show="unreadCount > 0"
                                            @click="markAllRead()"
                                            :disabled="markingAll"
                                            type="button"
                                            class="text-[11px] font-semibold text-[#005BB5] hover:text-[#004891] disabled:opacity-50 transition-colors cursor-pointer">
                                        Tandai semua
                                    </button>
                                </div>
                            </div>

                            <!-- Scrollable List -->
                            <div class="max-h-[22rem] overflow-y-auto divide-y divide-gray-100">
                                <!-- Loading State -->
                                <div x-show="loading && !loaded" class="px-5 py-8 flex flex-col items-center justify-center text-center gap-2">
                                    <i class="fa-solid fa-circle-notch fa-spin text-base text-[#005BB5]" aria-hidden="true"></i>
                                    <p class="text-xs font-medium text-[#4B5563]">Memuat notifikasi...</p>
                                </div>

                                <!-- Empty State -->
                                <div x-show="loaded && items.length === 0" class="px-5 py-8 text-center">
                                    <div class="h-10 w-10 mx-auto rounded-xl bg-gray-100 text-[#6B7280] flex items-center justify-center mb-2.5">
                                        <i class="fa-regular fa-bell-slash text-sm" aria-hidden="true"></i>
                                    </div>
                                    <p class="text-xs font-bold text-[#111827]">Belum ada notifikasi</p>
                                    <p class="text-[11px] text-[#4B5563] mt-1 leading-relaxed">Penugasan &amp; pembaruan tahap produksi akan muncul secara realtime di sini.</p>
                                </div>

                                <!-- Notification Cards -->
                                <template x-for="item in items" :key="item.id">
                                    <div role="article"
                                         class="px-3.5 py-3 transition-colors flex items-start gap-2.5"
                                         :class="item.is_read ? 'bg-white hover:bg-[#FAFAFA]' : 'bg-red-50/30 hover:bg-red-50/55 border-l-2 border-l-red-500'">
                                        <div @click="openNotification(item)"
                                             class="h-8 w-8 rounded-lg border flex items-center justify-center shrink-0 mt-0.5 cursor-pointer"
                                             :class="iconWrapClass(item.type)"
                                             aria-hidden="true">
                                            <i class="fa-solid text-xs" :class="iconClass(item.type)"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div @click="openNotification(item)" class="cursor-pointer">
                                                <div class="flex items-start justify-between gap-2">
                                                    <p class="text-xs leading-snug text-[#111827] break-words"
                                                       :class="item.is_read ? 'font-semibold' : 'font-bold'"
                                                       x-text="item.title"></p>
                                                    <span x-show="!item.is_read"
                                                          class="relative flex h-2.5 w-2.5 shrink-0 mt-1"
                                                          title="Notifikasi baru / belum dibaca">
                                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-600"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-[#4B5563] leading-relaxed mt-0.5 line-clamp-3 break-words"
                                                   x-text="item.message"></p>
                                            </div>
                                            <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
                                                <span class="text-[10px] font-medium text-[#6B7280] font-mono tabular-nums"
                                                      x-text="item.time_ago"></span>
                                                <div class="flex items-center gap-2">
                                                    <button x-show="!item.is_read"
                                                            @click.stop="markSingleRead(item)"
                                                            :disabled="!!markingIds[item.id]"
                                                            type="button"
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-[#111827] border border-gray-300 hover:border-[#005BB5] hover:text-[#005BB5] disabled:opacity-50 transition-colors cursor-pointer">
                                                        <i class="fa-solid fa-check text-[9px]" aria-hidden="true"></i>
                                                        <span>Tandai sudah dibaca</span>
                                                    </button>
                                                    <button x-show="item.link"
                                                            @click.stop="openNotification(item)"
                                                            type="button"
                                                            class="text-[10px] font-semibold text-[#005BB5] inline-flex items-center gap-1 cursor-pointer">
                                                        Buka <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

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
            <?php
            $mobileToasts = [];
            if (session_get('success')) {
                $mobileToasts[] = ['type' => 'success', 'title' => 'Berhasil', 'message' => (string) session_get('success')];
            }
            if (session_get('error')) {
                $mobileToasts[] = ['type' => 'error', 'title' => 'Terjadi Kesalahan', 'message' => (string) session_get('error')];
            }
            ?>
            <!-- Live & Session Premium Toast Stack (Positioned right below topbar header) -->
            <div class="fixed top-[calc(56px+0.5rem+env(safe-area-inset-top))] right-4 left-4 sm:left-auto z-[200] flex flex-col gap-2.5 max-w-[380px] sm:w-full mx-auto sm:mx-0 pointer-events-none"
                 aria-live="polite" aria-atomic="false"
                 x-data="{
                    items: <?= e(json_encode(array_map(fn($t, $i) => array_merge($t, ['id' => 'init-' . ($i + 1), 'show' => true, 'paused' => false, 'duration' => 5000, 'remaining' => 5000, 'startedAt' => 0, 'link' => null, 'notificationId' => null, 'isRealtimeNotif' => false]), $mobileToasts, array_keys($mobileToasts)), JSON_UNESCAPED_UNICODE)) ?>,
                    timers: {},
                    init() {
                        this.items.forEach(t => {
                            t.startedAt = Date.now();
                            this.timers[t.id] = setTimeout(() => this.close(t.id), t.duration);
                        });
                    },
                    add(detail) {
                        if (!detail || !detail.message) return;
                        const id = 'rt-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7);
                        const type = ['success', 'error', 'warning', 'info'].includes(detail.type) ? detail.type : 'info';
                        const duration = Number(detail.duration) || 6500;
                        const toast = {
                            id,
                            type,
                            title: detail.title || 'Notifikasi Baru',
                            message: detail.message,
                            link: detail.link || null,
                            notificationId: detail.notificationId || null,
                            isRealtimeNotif: !!detail.isRealtimeNotif,
                            duration,
                            remaining: duration,
                            startedAt: Date.now(),
                            paused: false,
                            show: true
                        };
                        this.items.push(toast);
                        if (this.items.length > 4) {
                            this.close(this.items[0].id);
                        }
                        this.timers[id] = setTimeout(() => this.close(id), duration);
                    },
                    pause(id) {
                        const t = this.items.find(i => i.id === id);
                        if (!t || t.paused) return;
                        t.paused = true;
                        t.remaining = Math.max(200, t.remaining - (Date.now() - t.startedAt));
                        clearTimeout(this.timers[id]);
                    },
                    resume(id) {
                        const t = this.items.find(i => i.id === id);
                        if (!t || !t.paused) return;
                        t.paused = false;
                        t.startedAt = Date.now();
                        this.timers[id] = setTimeout(() => this.close(id), t.remaining);
                    },
                    close(id) {
                        clearTimeout(this.timers[id]);
                        const t = this.items.find(i => i.id === id);
                        if (t) {
                            t.show = false;
                            setTimeout(() => { this.items = this.items.filter(i => i.id !== id); }, 200);
                        }
                    },
                    openLink(toast) {
                        if (!toast || !toast.link) return;
                        this.close(toast.id);
                        if (window.EighteenNotif && typeof window.EighteenNotif.markReadAndGo === 'function') {
                            window.EighteenNotif.markReadAndGo(toast.notificationId, toast.link);
                        } else {
                            window.location.href = toast.link;
                        }
                    }
                 }"
                 @app:toast.window="add($event.detail)">
                <template x-for="toast in items" :key="toast.id">
                    <div x-show="toast.show"
                         @mouseenter="pause(toast.id)" @mouseleave="resume(toast.id)"
                         x-transition:enter="transition ease-out duration-250 transform"
                         x-transition:enter-start="-translate-y-2 opacity-0 scale-95"
                         x-transition:enter-end="translate-y-0 opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150 transform"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="pointer-events-auto relative overflow-hidden rounded-xl bg-white/95 backdrop-blur-md border border-gray-200 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.22)]"
                         role="alert">
                        <div class="flex items-start gap-3 p-3.5 pr-11">
                            <div class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
                                 :class="{
                                     'bg-emerald-50 text-emerald-700 border border-emerald-200/70': toast.type === 'success',
                                     'bg-red-50 text-red-700 border border-red-200/70': toast.type === 'error',
                                     'bg-amber-50 text-amber-700 border border-amber-200/70': toast.type === 'warning',
                                     'bg-blue-50 text-[#005BB5] border border-blue-200/70': toast.type === 'info'
                                 }"
                                 aria-hidden="true">
                                <i class="fa-solid text-sm"
                                   :class="{
                                       'fa-circle-check': toast.type === 'success',
                                       'fa-circle-xmark': toast.type === 'error',
                                       'fa-triangle-exclamation': toast.type === 'warning',
                                       'fa-bell': toast.type === 'info'
                                   }"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span x-show="toast.isRealtimeNotif"
                                          class="h-2 w-2 rounded-full bg-red-600 shrink-0"
                                          aria-hidden="true"></span>
                                    <p class="text-xs font-bold text-[#111827] leading-tight" x-text="toast.title"></p>
                                </div>
                                <p class="text-xs font-medium text-[#4B5563] leading-relaxed mt-0.5 break-words" x-text="toast.message"></p>
                                <button x-show="toast.link"
                                        @click="openLink(toast)"
                                        type="button"
                                        class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-[#005BB5] hover:text-[#004891] cursor-pointer">
                                    <span>Lihat Detail</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </button>
                            </div>
                            <button @click="close(toast.id)" type="button" aria-label="Tutup notifikasi"
                                    class="absolute right-2.5 top-2.5 h-7 w-7 rounded-lg flex items-center justify-center text-[#6B7280] hover:text-[#111827] hover:bg-gray-100 transition-colors">
                                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="h-1 w-full bg-gray-100 overflow-hidden" aria-hidden="true">
                            <div class="h-full w-full toast-progress-bar"
                                 :class="{
                                     'bg-emerald-600': toast.type === 'success',
                                     'bg-red-600': toast.type === 'error',
                                     'bg-amber-500': toast.type === 'warning',
                                     'bg-[#005BB5]': toast.type === 'info'
                                 }"
                                 :style="`animation-duration: ${toast.duration}ms; animation-play-state: ${toast.paused ? 'paused' : 'running'};`"></div>
                        </div>
                    </div>
                </template>
            </div>

            <?= \Core\View::yieldSection('content') ?>
        </main>

        <!-- PWA Bottom Navigation Bar -->
        <nav aria-label="Navigasi karyawan"
             class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-gray-200/90 shadow-[0_-8px_24px_-12px_rgba(15,23,42,0.12)] max-w-lg mx-auto sm:border-x">
            <?php if (count($mobileNavTabs) === 1): ?>
                <?php $onlyTab = $mobileNavTabs[0]; ?>
                <div class="flex items-center justify-center px-4 pt-2 pb-[max(0.65rem,env(safe-area-inset-bottom))]">
                    <a href="<?= e($onlyTab['href']) ?>"
                       id="<?= e($onlyTab['id']) ?>"
                       <?= $onlyTab['active'] ? 'aria-current="page"' : '' ?>
                       class="btn-press inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold transition-colors <?= $onlyTab['active'] ? 'bg-blue-50 text-[#005BB5] ring-1 ring-[#005BB5]/15' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100' ?>">
                        <i class="fa-solid <?= e($onlyTab['icon']) ?> text-base" aria-hidden="true"></i>
                        <span><?= e($onlyTab['label']) ?></span>
                    </a>
                </div>
            <?php else: ?>
                <?php
                    $gridColsClass = match (count($mobileNavTabs)) {
                        2 => 'grid-cols-2',
                        3 => 'grid-cols-3',
                        default => 'grid-cols-4',
                    };
                ?>
                <div class="grid <?= e($gridColsClass) ?> gap-1 px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                    <?php foreach ($mobileNavTabs as $tab): ?>
                        <a href="<?= e($tab['href']) ?>"
                           id="<?= e($tab['id']) ?>"
                           <?= $tab['active'] ? 'aria-current="page" data-pwa-nav-active="true"' : '' ?>
                           class="btn-press relative flex flex-col items-center justify-center gap-1 min-h-[50px] px-1.5 py-1.5 rounded-xl transition-colors <?= $tab['active'] ? 'text-[#005BB5] bg-blue-50/85 font-bold' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100/80 font-medium' ?>">
                            <?php if ($tab['active']): ?>
                                <span class="absolute top-0 left-1/2 -translate-x-1/2 h-0.5 w-8 rounded-full bg-[#005BB5]" aria-hidden="true"></span>
                            <?php endif; ?>
                            <i class="fa-solid <?= e($tab['icon']) ?> text-[15px] leading-none" aria-hidden="true"></i>
                            <span class="text-[11px] leading-tight tracking-tight truncate max-w-full"><?= e($tab['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </nav>

    </div>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= e(asset('sw.js')) ?>').catch(() => {});
            });
        }
    </script>
    <?= \Core\View::stack('scripts') ?>
</body>
</html>
