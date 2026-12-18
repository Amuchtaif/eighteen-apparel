<?php
$currentRole = auth_user()->role->name ?? '';
$adminRoles = config('roles.admin_roles', ['Owner', 'Super Admin']);
$activeNav = 'bg-[#EFF6FF] text-[#005BB5] font-semibold border-l-2 border-[#005BB5]';
$inactiveNav = 'text-[#4B5563] hover:bg-gray-100 hover:text-[#111827] font-medium border-l-2 border-transparent';
?>
<!-- Sidebar -->
<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 h-[100dvh] flex-col bg-white text-[#111827] transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:h-[100dvh] lg:translate-x-0 lg:flex border-r border-gray-200 flex-shrink-0">
    <!-- Brand -->
    <div class="flex min-h-[64px] items-center justify-between px-5 pt-[env(safe-area-inset-top)] border-b border-gray-200 flex-shrink-0">
        <a href="<?= e(in_array($currentRole, $adminRoles, true) ? route('dashboard') : route('employee.dashboard')) ?>" class="flex items-center gap-2.5 min-w-0">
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

    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto overscroll-contain no-scrollbar py-5 space-y-6" aria-label="Navigasi Admin">
        <!-- General (Admin Only) -->
        <?php if (in_array($currentRole, $adminRoles, true)): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Ringkasan</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('dashboard')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('dashboard') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-chart-pie w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Dasbor
                </a>
                <a href="<?= e(route('reports.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('reports.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-chart-line w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Laporan &amp; Analisis
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Sales -->
        <?php if (in_array($currentRole, array_merge($adminRoles, ['Sales']), true)): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Penjualan</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('customers.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('customers.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-users w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Pelanggan
                </a>
                <a href="<?= e(route('orders.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('orders.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-cart-shopping w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Pesanan
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Master Data -->
        <?php if (in_array($currentRole, array_merge($adminRoles, ['Production']), true)): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Master Data</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('packages.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('packages.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-box w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Master Paket
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Human Resources -->
        <?php if (in_array($currentRole, array_merge($adminRoles, ['HRD']), true)): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">SDM &amp; Kehadiran</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('employees.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('employees.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-user-tie w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Karyawan
                </a>
                <a href="<?= e(route('offices.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('offices.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-building w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Lokasi Kantor
                </a>
                <a href="<?= e(route('work-shifts.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('work-shifts.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-clock w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Shift Kerja
                </a>
                <a href="<?= e(route('attendances.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('attendances.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-clipboard-user w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Absensi
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Finance -->
        <?php if (in_array($currentRole, array_merge($adminRoles, ['Finance']), true)): ?>
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Keuangan</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('invoices.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('invoices.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-file-invoice w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Faktur
                </a>
                <a href="<?= e(route('payments.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('payments.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-credit-card w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Pembayaran
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Settings -->
        <div>
            <div class="px-5 text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1.5">Pengaturan</div>
            <div class="space-y-0.5">
                <a href="<?= e(route('settings.edit')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('settings.edit') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-gear w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Pengaturan Akun
                </a>
                <?php if (in_array($currentRole, array_merge($adminRoles, ['HRD']), true)): ?>
                <a href="<?= e(route('settings.roles.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('settings.roles.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-user-shield w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Master Role
                </a>
                <a href="<?= e(route('settings.positions.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('settings.positions.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-briefcase w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Master Jabatan
                </a>
                <a href="<?= e(route('settings.departments.index')) ?>" class="flex items-center px-5 py-2.5 text-[13px] transition-colors <?= route_is('settings.departments.*') ? $activeNav : $inactiveNav ?>">
                    <i class="fa-solid fa-sitemap w-4 text-center mr-3 text-xs" aria-hidden="true"></i>
                    Master Departemen
                </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- User Footer -->
    <div class="p-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-gray-200 flex items-center justify-between gap-2 bg-[#FAFAFA] flex-shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="h-8 w-8 rounded-lg bg-[#111827] flex items-center justify-center font-mono font-semibold text-white text-xs uppercase flex-shrink-0">
                <?= e(substr(auth_user()->name ?? 'A', 0, 2)) ?>
            </div>
            <div class="min-w-0">
                <span class="text-xs font-semibold text-[#111827] block truncate leading-tight"><?= e(auth_user()->name ?? 'Admin') ?></span>
                <span class="text-[11px] text-[#4B5563] block truncate leading-tight mt-0.5"><?= e(auth_user()->role->name ?? 'Staf') ?></span>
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
