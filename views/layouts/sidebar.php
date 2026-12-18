<?php
$user = auth_user();
$isSuperAdmin = $user ? $user->isSuperAdmin() : false;
$isFullAccess = $user ? $user->isFullAccess() : false;

$navItem = function (bool $isActive): string {
    if ($isActive) {
        return 'group sidebar-active relative flex items-center justify-between mx-2.5 px-3.5 py-2.5 rounded-lg text-[13px] font-semibold bg-[#005BB5] text-white shadow-[0_6px_16px_-8px_rgba(0,91,181,0.75)] ring-2 ring-[#005BB5]/20 transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:ring-[#005BB5]';
    }
    return 'group relative flex items-center justify-between mx-2.5 px-3.5 py-2.5 rounded-lg text-[13px] font-medium text-[#4B5563] hover:bg-gray-100 hover:text-[#111827] transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#005BB5]';
};
$navIcon = fn(bool $isActive): string => $isActive
    ? 'w-4 text-center mr-3 text-xs text-white shrink-0'
    : 'w-4 text-center mr-3 text-xs text-[#6B7280] group-hover:text-[#005BB5] transition-colors shrink-0';
$navAttrs = fn(bool $isActive): string => $isActive ? 'aria-current="page" data-sidebar-active="true"' : '';
$activeDot = '<span class="h-1.5 w-1.5 rounded-full bg-white/90 shrink-0" aria-hidden="true"></span>';

$homeRoute = ($isSuperAdmin || $isFullAccess || ($user && $user->hasRole(['Owner'])))
    ? route('dashboard')
    : (can('production.view') ? route('production.monitoring') : (can('orders.view') ? route('orders.index') : route('employee.dashboard')));
?>
<!-- Sidebar -->
<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       x-init="$nextTick(() => { const el = $el.querySelector('[data-sidebar-active=true]'); if (el) el.scrollIntoView({ block: 'nearest' }); })"
       class="fixed inset-y-0 left-0 z-50 flex w-64 h-[100dvh] flex-col bg-white text-[#111827] transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:h-[100dvh] lg:translate-x-0 lg:flex border-r border-gray-200 flex-shrink-0">
    <!-- Brand -->
    <div class="flex min-h-[64px] items-center justify-between px-5 pt-[env(safe-area-inset-top)] border-b border-gray-200 flex-shrink-0">
        <a href="<?= e($homeRoute) ?>" class="flex items-center gap-2.5 min-w-0">
            <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="Logo EIGHTEEN" class="h-7 w-7 object-contain shrink-0">
            <div class="min-w-0">
                <span class="text-sm font-extrabold tracking-[0.12em] text-[#111827] block leading-none truncate">EIGHTEEN</span>
                <span class="font-mono text-[10px] uppercase tracking-wider text-[#4B5563] block mt-1 leading-none">ERP Panel</span>
            </div>
        </a>
        <button @click="sidebarOpen = false" type="button" aria-label="Tutup menu" class="lg:hidden h-9 w-9 rounded-lg flex items-center justify-center text-gray-500 hover:text-gray-900 hover:bg-gray-100 shrink-0">
            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
        </button>
    </div>

    <!-- Navigation Links (Permission-Gated with Active Focus Highlight) -->
    <nav class="flex-1 overflow-y-auto overscroll-contain no-scrollbar py-5 space-y-5" aria-label="Navigasi Admin">
        <!-- Ringkasan & Monitoring -->
        <?php if ($isSuperAdmin || $isFullAccess || ($user && $user->hasRole(['Owner'])) || can_any(['production.view', 'reports.view'])): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Ringkasan</div>
            <div class="space-y-1">
                <?php if ($isSuperAdmin || $isFullAccess || ($user && $user->hasRole(['Owner']))): ?>
                <?php $act = route_is('dashboard'); ?>
                <a href="<?= e(route('dashboard')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-chart-pie <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Dasbor</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('production.view')): ?>
                <?php $act = route_is('production.*'); ?>
                <a href="<?= e(route('production.monitoring')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-industry <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Monitoring Produksi</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('reports.view')): ?>
                <?php $act = route_is('reports.*'); ?>
                <a href="<?= e(route('reports.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-chart-line <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Laporan &amp; Analisis</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Penjualan & Pesanan -->
        <?php if (can_any(['customers.view', 'orders.view', 'orders.create'])): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Penjualan</div>
            <div class="space-y-1">
                <?php if (can('customers.view')): ?>
                <?php $act = route_is('customers.*'); ?>
                <a href="<?= e(route('customers.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-users <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Pelanggan</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('orders.view')): ?>
                <?php $act = route_is('orders.index', 'orders.show', 'orders.edit'); ?>
                <a href="<?= e(route('orders.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-cart-shopping <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Pesanan</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('orders.create')): ?>
                <?php $act = route_is('orders.create'); ?>
                <a href="<?= e(route('orders.create')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-file-circle-plus <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Buat Pesanan Baru</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Master Harga & Paket -->
        <?php if (can_any(['pricing.view', 'pricing.manage'])): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Master Data</div>
            <div class="space-y-1">
                <?php $act = route_is('pricing.*'); ?>
                <a href="<?= e(route('pricing.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-tags <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Master Harga Silver/Gold</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php $act = route_is('packages.*'); ?>
                <a href="<?= e(route('packages.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-box <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Master Paket</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- SDM & Kehadiran -->
        <?php if (can_any(['employees.view', 'attendance.view', 'attendance.manage', 'attendance.create'])): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">SDM &amp; Kehadiran</div>
            <div class="space-y-1">
                <?php if (can('attendance.create') && $user && $user->employee()): ?>
                <?php $act = route_is('employee.dashboard'); ?>
                <a href="<?= e(route('employee.dashboard')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-location-dot <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Absensi GPS Saya</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('employees.view')): ?>
                <?php $act = route_is('employees.index', 'employees.show'); ?>
                <a href="<?= e(route('employees.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-user-tie <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Karyawan</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can_any(['attendance.view', 'attendance.manage'])): ?>
                <?php $act = route_is('offices.*'); ?>
                <a href="<?= e(route('offices.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-building <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Lokasi Kantor</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php $act = route_is('work-shifts.*'); ?>
                <a href="<?= e(route('work-shifts.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-clock <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Shift Kerja</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php $act = route_is('attendances.*'); ?>
                <a href="<?= e(route('attendances.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-clipboard-user <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Log Absensi</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Keuangan -->
        <?php if (can_any(['payments.view', 'payments.create', 'payments.manage'])): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Keuangan</div>
            <div class="space-y-1">
                <?php $act = route_is('invoices.*'); ?>
                <a href="<?= e(route('invoices.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-file-invoice <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Faktur</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php $act = route_is('payments.*'); ?>
                <a href="<?= e(route('payments.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-credit-card <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Pembayaran</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pengaturan & Keamanan -->
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Pengaturan &amp; Audit</div>
            <div class="space-y-1">
                <?php $act = route_is('settings.edit'); ?>
                <a href="<?= e(route('settings.edit')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-gear <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Pengaturan Akun</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php if (can_any(['roles.view', 'roles.manage', 'permissions.manage'])): ?>
                <?php $act = route_is('settings.roles.*'); ?>
                <a href="<?= e(route('settings.roles.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-user-shield <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Role &amp; Permission</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can_any(['employees.view', 'employees.edit', 'roles.manage'])): ?>
                <?php $act = route_is('settings.positions.*'); ?>
                <a href="<?= e(route('settings.positions.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-briefcase <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Master Jabatan</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php $act = route_is('settings.departments.*'); ?>
                <a href="<?= e(route('settings.departments.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-sitemap <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Master Departemen</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
                <?php if (can('audit_logs.view')): ?>
                <?php $act = route_is('audit-logs.*'); ?>
                <a href="<?= e(route('audit-logs.index')) ?>" <?= $navAttrs($act) ?> class="<?= $navItem($act) ?>">
                    <span class="flex items-center min-w-0"><i class="fa-solid fa-shield-halved <?= $navIcon($act) ?>" aria-hidden="true"></i><span class="truncate">Audit Log</span></span>
                    <?= $act ? $activeDot : '' ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- User Footer -->
    <div class="p-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-gray-200 flex items-center justify-between gap-2 bg-[#FAFAFA] flex-shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="h-8 w-8 rounded-lg bg-[#111827] flex items-center justify-center font-mono font-semibold text-white text-xs uppercase flex-shrink-0">
                <?= e(substr($user->name ?? 'A', 0, 2)) ?>
            </div>
            <div class="min-w-0">
                <span class="text-xs font-semibold text-[#111827] block truncate leading-tight"><?= e($user->name ?? 'Admin') ?></span>
                <div class="flex items-center gap-1 mt-0.5">
                    <span class="text-[11px] text-[#4B5563] truncate leading-tight"><?= e($user->role->name ?? 'Staf') ?></span>
                    <?php if ($isFullAccess && !$isSuperAdmin): ?>
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-50 text-[#005BB5] border border-blue-200 shrink-0">Full</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <form action="<?= e(route('logout')) ?>" method="POST" class="flex-shrink-0">
            <?= csrf_field() ?>
            <button type="submit" aria-label="Keluar Panel" title="Keluar Panel"
                    class="flex items-center justify-center h-8 w-8 rounded-lg text-[#4B5563] hover:text-red-700 hover:bg-red-50 transition-colors">
                <i class="fa-solid fa-right-from-bracket text-xs" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</aside>
