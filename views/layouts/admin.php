<?php
if (auth_check() && !auth_user()->canAccessAdminPanel()) {
    \Core\View::includePartial('layouts.employee-mobile');
    return;
}
$layoutUser = auth_user();
$layoutIsSuperAdmin = $layoutUser ? $layoutUser->isSuperAdmin() : false;
$layoutIsFullAccess = $layoutUser ? $layoutUser->isFullAccess() : false;
$layoutIsExecutive = $layoutIsSuperAdmin || $layoutIsFullAccess || ($layoutUser && $layoutUser->hasRole(['Owner']));

$initialUnreadNotifications = auth_check()
    ? \App\Services\NotificationService::getUnreadCount((int) auth_id())
    : 0;

$adminMobileNavTabs = [];
if (can('attendance.create') && $layoutUser && $layoutUser->employee()) {
    $adminMobileNavTabs[] = [
        'id' => 'dock-absensi',
        'label' => 'Absensi',
        'href' => route('employee.dashboard'),
        'icon' => 'fa-fingerprint',
        'active' => route_is('employee.dashboard'),
    ];
}
if (can('production.view')) {
    $adminMobileNavTabs[] = [
        'id' => 'dock-monitoring',
        'label' => 'Monitoring',
        'href' => route('production.monitoring'),
        'icon' => 'fa-industry',
        'active' => route_is('production.*'),
    ];
}
if (can('orders.view')) {
    $adminMobileNavTabs[] = [
        'id' => 'dock-orders',
        'label' => 'Pesanan',
        'href' => route('orders.index'),
        'icon' => 'fa-cart-shopping',
        'active' => route_is('orders.*'),
    ];
}
if ($layoutIsExecutive) {
    $adminMobileNavTabs[] = [
        'id' => 'dock-dashboard',
        'label' => 'Dasbor',
        'href' => route('dashboard'),
        'icon' => 'fa-chart-pie',
        'active' => route_is('dashboard'),
    ];
} elseif (count($adminMobileNavTabs) < 4) {
    $adminMobileNavTabs[] = [
        'id' => 'dock-settings',
        'label' => 'Akun',
        'href' => route('settings.edit'),
        'icon' => 'fa-gear',
        'active' => route_is('settings.edit'),
    ];
}
?>
<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA] lg:h-[100dvh] lg:overflow-hidden">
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
    <title><?= e(\Core\View::yieldSection('title', 'ERP Eighteen')) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset('assets/images/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(asset('assets/images/site.webmanifest')) ?>">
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

    <!-- CRUD, Realtime Notification & Premium Upload Helpers JS -->
    <script src="<?= e(asset('js/crud-helpers.js')) ?>"></script>
    <script src="<?= e(asset('js/realtime-notifications.js')) ?>"></script>
    <script src="<?= e(asset('js/premium-upload.js')) ?>"></script>

    <!-- AlpineJS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('adminLayout', () => ({
                sidebarOpen: false,
                deleteModalOpen: false,
                deleteActionUrl: '',
                docPreview: {
                    open: false,
                    url: '',
                    name: '',
                    ext: '',
                    sizeText: '',
                    isImage: false,
                    isPdf: false
                },
                openDocPreview(detail) {
                    if (!detail) return;
                    const name = detail.name || 'Pratinjau Dokumen';
                    const ext = (detail.ext || (name.split('.').pop() || 'FILE')).toUpperCase().slice(0, 5);
                    const url = detail.url || '';
                    const isPdf = typeof detail.isPdf === 'boolean' ? detail.isPdf : (ext === 'PDF' || /\.pdf(\?|$)/i.test(url));
                    const isImage = typeof detail.isImage === 'boolean' ? detail.isImage : (!isPdf && ['JPG', 'JPEG', 'PNG', 'WEBP', 'GIF'].includes(ext));
                    this.docPreview = {
                        open: true,
                        url,
                        name,
                        ext,
                        sizeText: detail.sizeText || '',
                        isImage,
                        isPdf
                    };
                },
                closeDocPreview() {
                    this.docPreview.open = false;
                },
                confirmDelete(url) {
                    this.deleteActionUrl = url;
                    this.deleteModalOpen = true;
                },
                toasts: [],
                toastTimers: {},
                addToast(message, type = 'success', duration = 5000, customTitle = null, link = null, notificationId = null, isRealtimeNotif = false) {
                    const id = Date.now() + Math.random().toString(36).slice(2, 9);
                    const normalizedType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'success';
                    const titleMap = {
                        success: 'Berhasil',
                        error: 'Terjadi Kesalahan',
                        warning: 'Perhatian',
                        info: 'Informasi'
                    };
                    const toast = {
                        id,
                        title: customTitle || titleMap[normalizedType],
                        message,
                        type: normalizedType,
                        link: link || null,
                        notificationId: notificationId || null,
                        isRealtimeNotif: !!isRealtimeNotif,
                        duration,
                        remaining: duration,
                        startedAt: Date.now(),
                        paused: false,
                        show: true
                    };
                    this.toasts.push(toast);
                    if (this.toasts.length > 5) {
                        const oldest = this.toasts[0];
                        if (oldest) this.removeToast(oldest.id);
                    }
                    this.startToastTimer(id, duration);
                },
                startToastTimer(id, ms) {
                    if (this.toastTimers[id]) clearTimeout(this.toastTimers[id]);
                    this.toastTimers[id] = setTimeout(() => {
                        this.removeToast(id);
                    }, Math.max(0, ms));
                },
                pauseToast(id) {
                    const t = this.toasts.find(item => item.id === id);
                    if (!t || t.paused) return;
                    t.paused = true;
                    t.remaining = Math.max(200, t.remaining - (Date.now() - t.startedAt));
                    if (this.toastTimers[id]) {
                        clearTimeout(this.toastTimers[id]);
                        delete this.toastTimers[id];
                    }
                },
                resumeToast(id) {
                    const t = this.toasts.find(item => item.id === id);
                    if (!t || !t.paused) return;
                    t.paused = false;
                    t.startedAt = Date.now();
                    this.startToastTimer(id, t.remaining);
                },
                removeToast(id) {
                    if (this.toastTimers[id]) {
                        clearTimeout(this.toastTimers[id]);
                        delete this.toastTimers[id];
                    }
                    const index = this.toasts.findIndex(t => t.id === id);
                    if (index !== -1) {
                        this.toasts[index].show = false;
                        setTimeout(() => {
                            this.toasts = this.toasts.filter(t => t.id !== id);
                        }, 200);
                    }
                },
                openToastLink(toast) {
                    if (!toast || !toast.link) return;
                    this.removeToast(toast.id);
                    if (window.EighteenNotif && typeof window.EighteenNotif.markReadAndGo === 'function') {
                        window.EighteenNotif.markReadAndGo(toast.notificationId, toast.link);
                    } else {
                        window.location.href = toast.link;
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
<body class="min-h-[100dvh] lg:h-[100dvh] lg:overflow-hidden text-[#111827] bg-[#FAFAFA] antialiased overflow-x-clip" x-data="adminLayout"
      @app:toast.window="addToast($event.detail.message, $event.detail.type || 'info', $event.detail.duration || 6500, $event.detail.title || null, $event.detail.link || null, $event.detail.notificationId || null, !!$event.detail.isRealtimeNotif)"
      @app:preview-file.window="openDocPreview($event.detail)"
      x-init="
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
    <div class="relative min-h-[100dvh] flex flex-col lg:flex-row lg:h-[100dvh] lg:overflow-hidden">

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

                <!-- Right Header Actions: Notification Bell & User Profile -->
                <div class="relative flex items-center gap-2 sm:gap-3">
                    <!-- Notification Bell Dropdown -->
                    <div class="sm:relative" x-data="notificationBell(<?= (int) $initialUnreadNotifications ?>, <?= (int) (auth_id() ?? 0) ?>)" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click="toggle()"
                                type="button"
                                aria-haspopup="true"
                                :aria-expanded="open.toString()"
                                :aria-label="unreadCount > 0 ? 'Notifikasi (' + unreadCount + ' belum dibaca)' : 'Notifikasi'"
                                title="Notifikasi"
                                class="relative inline-flex items-center justify-center h-10 w-10 rounded-lg border border-gray-200/80 bg-white/80 hover:bg-white hover:border-gray-300 text-[#111827] transition-colors cursor-pointer">
                            <i x-show="unreadCount > 0"
                               <?= $initialUnreadNotifications > 0 ? '' : 'style="display: none;"' ?>
                               :class="{ 'animate-bell-ring': ringing }"
                               class="fa-solid fa-bell text-[#005BB5] text-base"
                               aria-hidden="true"></i>
                            <i x-show="unreadCount === 0"
                               <?= $initialUnreadNotifications > 0 ? 'style="display: none;"' : '' ?>
                               class="fa-regular fa-bell text-base"
                               aria-hidden="true"></i>
                            <!-- Red Unread Counter Badge + Pulsing Dot -->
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
                             class="absolute right-0 top-full mt-2 w-[calc(100vw-2rem)] sm:w-[25rem] max-w-[25rem] origin-top-right rounded-xl bg-white border border-gray-200 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.22)] z-50 overflow-hidden"
                             x-cloak>
                            <!-- Panel Header -->
                            <div class="px-4 py-3 border-b border-gray-100 bg-[#FAFAFA] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3 class="text-xs font-bold text-[#111827] tracking-tight">Notifikasi</h3>
                                    <span x-show="unreadCount > 0"
                                          x-text="unreadCount > 99 ? '99+' : unreadCount"
                                          class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200/80 text-[10px] font-bold font-mono tabular-nums leading-none"></span>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700" title="Pembaruan realtime aktif">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        <span class="hidden sm:inline">Live</span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button @click="toggleSound()"
                                            type="button"
                                            :title="soundEnabled ? 'Suara notifikasi aktif (klik untuk bisukan)' : 'Suara notifikasi dibisukan (klik untuk aktifkan)'"
                                            :aria-label="soundEnabled ? 'Bisukan suara notifikasi' : 'Aktifkan suara notifikasi'"
                                            class="inline-flex items-center justify-center h-7 w-7 rounded-md border transition-colors cursor-pointer"
                                            :class="soundEnabled ? 'border-gray-200 bg-white text-[#005BB5] hover:bg-blue-50' : 'border-gray-200 bg-gray-100 text-[#6B7280] hover:text-[#111827]'">
                                        <i class="fa-solid text-[11px]" :class="soundEnabled ? 'fa-volume-high' : 'fa-volume-xmark'" aria-hidden="true"></i>
                                    </button>
                                    <button x-show="unreadCount > 0"
                                            @click="markAllRead()"
                                            :disabled="markingAll"
                                            type="button"
                                            class="text-[11px] font-semibold text-[#005BB5] hover:text-[#004891] disabled:opacity-50 transition-colors cursor-pointer">
                                        Tandai semua dibaca
                                    </button>
                                </div>
                            </div>

                            <!-- Scrollable List -->
                            <div class="max-h-[25rem] overflow-y-auto divide-y divide-gray-100">
                                <!-- Loading State -->
                                <div x-show="loading && !loaded" class="px-6 py-10 flex flex-col items-center justify-center text-center gap-2.5">
                                    <i class="fa-solid fa-circle-notch fa-spin text-lg text-[#005BB5]" aria-hidden="true"></i>
                                    <p class="text-xs font-medium text-[#4B5563]">Memuat notifikasi...</p>
                                </div>

                                <!-- Empty State -->
                                <div x-show="loaded && items.length === 0" class="px-6 py-10 text-center">
                                    <div class="h-11 w-11 mx-auto rounded-xl bg-gray-100 text-[#6B7280] flex items-center justify-center mb-3">
                                        <i class="fa-regular fa-bell-slash text-base" aria-hidden="true"></i>
                                    </div>
                                    <p class="text-xs font-bold text-[#111827]">Belum ada notifikasi</p>
                                    <p class="text-[11px] text-[#4B5563] mt-1 leading-relaxed">Penugasan &amp; pembaruan tahap produksi akan muncul secara realtime di sini.</p>
                                </div>

                                <!-- Notification Cards -->
                                <template x-for="item in items" :key="item.id">
                                    <div role="article"
                                         class="px-4 py-3 transition-colors flex items-start gap-3 group"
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
                                                    <!-- Red Unread Dot -->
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
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[10px] font-medium text-[#6B7280] font-mono tabular-nums"
                                                          x-text="item.time_ago"></span>
                                                    <span x-show="item.is_read"
                                                          class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700">
                                                        <i class="fa-solid fa-check-double text-[9px]" aria-hidden="true"></i>
                                                        Dibaca
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <button x-show="!item.is_read"
                                                            @click.stop="markSingleRead(item)"
                                                            :disabled="!!markingIds[item.id]"
                                                            type="button"
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-[#111827] border border-gray-300 hover:border-[#005BB5] hover:text-[#005BB5] hover:bg-blue-50/50 disabled:opacity-50 transition-colors cursor-pointer">
                                                        <i class="fa-solid fa-check text-[9px]" aria-hidden="true"></i>
                                                        <span>Tandai sudah dibaca</span>
                                                    </button>
                                                    <button x-show="item.link"
                                                            @click.stop="openNotification(item)"
                                                            type="button"
                                                            class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#005BB5] hover:text-[#004891] transition-colors cursor-pointer">
                                                        <span>Buka</span>
                                                        <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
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
                </div>
            </header>

            <!-- Dashboard Body -->
            <main class="relative flex-1 min-h-0 lg:overflow-y-auto overscroll-contain p-4 sm:p-6 lg:p-8 pb-[calc(5.25rem+env(safe-area-inset-bottom))] lg:pb-8 bg-[#FAFAFA]">
                <?= \Core\View::yieldSection('content') ?>
            </main>
        </div>
    </div>

    <?php if (!empty($adminMobileNavTabs)): ?>
        <?php
            $dockColsClass = match (count($adminMobileNavTabs)) {
                1 => 'grid-cols-1',
                2 => 'grid-cols-2',
                3 => 'grid-cols-3',
                default => 'grid-cols-4',
            };
        ?>
        <!-- Mobile PWA Bottom Navigation Dock (Visible on Mobile & Tablet < lg) -->
        <nav aria-label="Navigasi cepat PWA"
             class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-gray-200/90 shadow-[0_-8px_24px_-12px_rgba(15,23,42,0.12)]">
            <div class="grid <?= e($dockColsClass) ?> gap-1 max-w-2xl mx-auto px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                <?php foreach ($adminMobileNavTabs as $tab): ?>
                    <a href="<?= e($tab['href']) ?>"
                       id="<?= e($tab['id']) ?>"
                       <?= $tab['active'] ? 'aria-current="page" data-pwa-nav-active="true"' : '' ?>
                       class="relative flex flex-col items-center justify-center gap-1 min-h-[50px] px-1.5 py-1.5 rounded-xl transition-all active:scale-95 <?= $tab['active'] ? 'text-[#005BB5] bg-blue-50/85 font-bold' : 'text-[#4B5563] hover:text-[#111827] hover:bg-gray-100/80 font-medium' ?>">
                        <?php if ($tab['active']): ?>
                            <span class="absolute top-0 left-1/2 -translate-x-1/2 h-0.5 w-8 rounded-full bg-[#005BB5]" aria-hidden="true"></span>
                        <?php endif; ?>
                        <i class="fa-solid <?= e($tab['icon']) ?> text-[15px] leading-none" aria-hidden="true"></i>
                        <span class="text-[11px] leading-tight tracking-tight truncate max-w-full"><?= e($tab['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>

    <!-- Page-specific Modals -->
    <?= \Core\View::stack('modals') ?>

    <!-- Global Premium Document & Image Preview Modal -->
    <div x-show="docPreview.open"
         role="dialog" aria-modal="true" aria-labelledby="doc-preview-modal-title"
         @keydown.escape.window="closeDocPreview()"
         @click.self="closeDocPreview()"
         class="fixed inset-0 z-[180] flex items-center justify-center p-4 sm:p-6 bg-[#0B1220]/75 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak>
        <div class="relative w-full max-w-4xl max-h-[90dvh] bg-white rounded-2xl border border-gray-200 shadow-2xl overflow-hidden flex flex-col"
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
                         :class="docPreview.isPdf ? 'bg-red-50 border-red-200 text-red-600' : (docPreview.isImage ? 'bg-blue-50 border-blue-200 text-[#005BB5]' : 'bg-slate-100 border-slate-200 text-slate-600')"
                         aria-hidden="true">
                        <i class="fa-solid text-sm" :class="docPreview.isPdf ? 'fa-file-pdf' : (docPreview.isImage ? 'fa-image' : 'fa-file-lines')"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="doc-preview-modal-title" class="text-sm font-bold text-[#111827] truncate" x-text="docPreview.name">Pratinjau Dokumen</h3>
                        <div class="flex items-center gap-2 mt-0.5 text-[11px] text-[#4B5563]">
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded font-mono font-bold text-[10px] uppercase border"
                                  :class="docPreview.isPdf ? 'bg-red-50 text-red-700 border-red-200' : 'bg-blue-50 text-[#005BB5] border-blue-200'"
                                  x-text="docPreview.ext"></span>
                            <span x-show="docPreview.sizeText" class="font-mono tabular-nums" x-text="docPreview.sizeText"></span>
                            <span x-text="docPreview.isPdf ? 'Pratinjau Dokumen PDF' : (docPreview.isImage ? 'Pratinjau Gambar' : 'Informasi Berkas')"></span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a x-show="docPreview.url"
                       :href="docPreview.url"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-[#FAFAFA] text-xs font-semibold text-[#111827] transition-colors">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Tab Baru</span>
                    </a>
                    <button @click="closeDocPreview()" type="button" aria-label="Tutup pratinjau dokumen"
                            class="h-9 w-9 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="flex-1 bg-[#F3F4F6] p-4 sm:p-5 overflow-auto overscroll-contain flex items-center justify-center min-h-[280px]">
                <template x-if="docPreview.isImage && docPreview.url">
                    <img :src="docPreview.url" :alt="docPreview.name"
                         class="max-w-full max-h-[70dvh] object-contain rounded-lg shadow-sm bg-white border border-gray-200">
                </template>
                <template x-if="docPreview.isPdf && docPreview.url">
                    <iframe :src="docPreview.url"
                            title="Pratinjau Dokumen PDF"
                            class="w-full h-[70dvh] rounded-lg border border-gray-200 bg-white shadow-sm"></iframe>
                </template>
                <template x-if="!docPreview.isImage && !docPreview.isPdf">
                    <div class="bg-white border border-gray-200 rounded-xl p-8 max-w-md w-full text-center space-y-3 shadow-sm">
                        <div class="h-14 w-14 mx-auto rounded-2xl bg-blue-50 border border-blue-200 text-[#005BB5] flex items-center justify-center">
                            <i class="fa-regular fa-file-lines text-2xl" aria-hidden="true"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-[#111827] break-words" x-text="docPreview.name"></p>
                            <p class="text-xs text-[#4B5563] mt-1">
                                Format <strong class="font-mono uppercase" x-text="docPreview.ext"></strong>
                                <span x-show="docPreview.sizeText"> &middot; <span class="font-mono tabular-nums" x-text="docPreview.sizeText"></span></span>
                            </p>
                        </div>
                        <p class="text-xs text-[#4B5563] leading-relaxed bg-[#FAFAFA] border border-gray-200 rounded-lg p-3">
                            Berkas siap diunggah. Format vektor/dokumen ini tidak memiliki pratinjau langsung di browser, namun dapat diunduh setelah tersimpan.
                        </p>
                    </div>
                </template>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3 border-t border-gray-200 bg-[#FAFAFA] flex items-center justify-end shrink-0">
                <button @click="closeDocPreview()" type="button"
                        class="px-4 py-2 rounded-lg border border-gray-400 bg-white hover:bg-gray-100 text-xs font-semibold text-[#111827] transition-colors cursor-pointer">
                    Tutup Pratinjau
                </button>
            </div>
        </div>
    </div>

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

    <!-- Premium Auto-Hide Toast Stack with Progress Slider & Close Button (Positioned right below topbar header) -->
    <div class="fixed top-[calc(64px+0.5rem+env(safe-area-inset-top))] right-4 sm:right-6 z-[200] flex flex-col gap-3 w-[calc(100vw-2rem)] max-w-[390px] pointer-events-none"
         aria-live="polite" aria-atomic="false">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="toast.show"
                 @mouseenter="pauseToast(toast.id)"
                 @mouseleave="resumeToast(toast.id)"
                 x-transition:enter="transition ease-out duration-250 transform"
                 x-transition:enter-start="translate-x-6 opacity-0 scale-95"
                 x-transition:enter-end="translate-x-0 opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform"
                 x-transition:leave-start="translate-x-0 opacity-100 scale-100"
                 x-transition:leave-end="translate-x-4 opacity-0 scale-95"
                 class="pointer-events-auto relative overflow-hidden rounded-xl bg-white/95 backdrop-blur-md border border-gray-200/90 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.22)] ring-1 ring-black/[0.03]"
                 role="alert">

                <div class="flex items-start gap-3 p-3.5 pr-11">
                    <!-- Semantic Icon Badge -->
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
                               'fa-circle-info': toast.type === 'info'
                           }"></i>
                    </div>

                    <!-- Content -->
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span x-show="toast.isRealtimeNotif"
                                  class="h-2 w-2 rounded-full bg-red-600 shrink-0"
                                  aria-hidden="true"></span>
                            <p class="text-xs font-bold text-[#111827] leading-tight" x-text="toast.title"></p>
                        </div>
                        <p class="text-xs font-medium text-[#4B5563] leading-relaxed mt-0.5 break-words" x-text="toast.message"></p>
                        <button x-show="toast.link"
                                @click="openToastLink(toast)"
                                type="button"
                                class="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-[#005BB5] hover:text-[#004891] transition-colors cursor-pointer">
                            <span>Lihat Detail</span>
                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Close Button -->
                    <button @click="removeToast(toast.id)" type="button" aria-label="Tutup notifikasi" title="Tutup"
                            class="absolute right-2.5 top-2.5 h-7 w-7 rounded-lg flex items-center justify-center text-[#6B7280] hover:text-[#111827] hover:bg-gray-100 transition-colors">
                        <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Auto-Hide Countdown Slider -->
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
