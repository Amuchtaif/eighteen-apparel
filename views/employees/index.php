<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Karyawan - Eighteen ERP'); ?>

<?php
$canCreateEmp = can('employees.create');
$canEditEmp = can('employees.edit');
$canDeleteEmp = can('employees.delete');
$canManageAdditionalRoles = can('roles.manage') || can('employees.edit') || can('employees.create');
$isCurrentSuperAdmin = auth_user()?->isSuperAdmin() ?? false;
$currentAuthId = auth_id();
$userRolesMap = $userRolesMap ?? [];
$userSuperAdminMap = $userSuperAdminMap ?? [];
?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6" x-data="employeeManager()">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Registri Karyawan</h1>
            <p class="text-sm text-[#4B5563] mt-1">Kelola profil karyawan, jabatan, departemen, peran RBAC, dan status Full Access.</p>
        </div>
        <?php if ($canCreateEmp): ?>
        <div>
            <button @click="openCreate()" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Karyawan
            </button>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter & Listing Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form action="<?= e(route('employees.index')) ?>" method="GET" class="w-full sm:max-w-md">
                <div class="relative">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari kode, nama, peran, jabatan, departemen..."
                           class="w-full px-4 py-2.5 pr-10 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                    <button type="submit" aria-label="Cari karyawan" class="absolute right-2.5 top-2.5 text-[#4B5563] hover:text-[#111827]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </div>
            </form>
            <div class="text-xs text-[#4B5563] font-medium tabular-nums">
                Total <?= e($employees->total()) ?> karyawan terdaftar
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-12 text-center">No</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Kode</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nama &amp; Akses</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Peran (Role)</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Jabatan &amp; Dept</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center">Status</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($employees as $employee): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <?php
                        $empUser = $employee->user;
                        $uid = (int) ($employee->user_id ?? 0);
                        $isEmpSuperAdmin = $uid > 0 && !empty($userSuperAdminMap[$uid]);
                        $isEmpFullAccess = (bool) ($empUser?->is_full_access ?? false);
                        $allRoleNames = $uid > 0 && isset($userRolesMap[$uid]) ? array_values($userRolesMap[$uid]) : [];
                        if (empty($allRoleNames) && $employee->role) {
                            $allRoleNames = [(string) $employee->role->name];
                        }
                        $primaryRoleName = $employee->role?->name ?? ($allRoleNames[0] ?? '-');
                        $extraRoleNames = array_values(array_filter($allRoleNames, fn($rn) => $rn !== $primaryRoleName));
                        $canTouchRow = !$isEmpSuperAdmin || $isCurrentSuperAdmin;
                        $isSelfRow = $uid > 0 && $currentAuthId !== null && $uid === (int) $currentAuthId;

                        $fullAccessPayloadJs = e(json_encode([
                            'id' => (int) $employee->id,
                            'name' => (string) ($empUser?->name ?? $employee->employee_code),
                            'code' => (string) $employee->employee_code,
                            'role' => (string) $primaryRoleName,
                            'is_full_access' => $isEmpFullAccess,
                        ], JSON_UNESCAPED_UNICODE));
                        ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-5 py-4 text-center text-sm font-medium text-[#4B5563] tabular-nums"><?= e(($employees->currentPage() - 1) * $employees->perPage() + $loop->iteration) ?></td>
                            <td class="px-5 py-4 font-mono text-xs text-[#4B5563] whitespace-nowrap"><?= e($employee->employee_code) ?></td>
                            <td class="px-5 py-4">
                                <div class="flex items-center flex-wrap gap-1.5">
                                    <span class="font-semibold text-[#111827]"><?= e($empUser?->name ?? '-') ?></span>
                                    <?php if ($isEmpSuperAdmin): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#111827] text-white">
                                            <i class="fa-solid fa-shield-halved text-[9px]" aria-hidden="true"></i>
                                            Super Admin
                                        </span>
                                    <?php elseif ($isEmpFullAccess): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                            <i class="fa-solid fa-bolt text-[9px]" aria-hidden="true"></i>
                                            Full Access
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-[#4B5563] mt-0.5"><?= e($empUser?->email ?? '-') ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-[#005BB5] border border-blue-100">
                                        <?= e($primaryRoleName) ?>
                                    </span>
                                    <?php foreach ($extraRoleNames as $extraRole): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-gray-100 text-[#4B5563] border border-gray-200">
                                            +<?= e($extraRole) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="text-[#111827] font-medium"><?= e($employee->position?->name ?? '-') ?></div>
                                <div class="text-xs text-[#4B5563] mt-0.5"><?= e($employee->department?->name ?? '-') ?></div>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <?php if ($employee->status === 'active'): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Aktif</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-[#4B5563]"><?= e(ucfirst($employee->status)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <?php if ($isCurrentSuperAdmin && $empUser && !$isEmpSuperAdmin): ?>
                                        <button type="button" @click="openFullAccessModal(<?= $fullAccessPayloadJs ?>)"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold border transition-colors <?= $isEmpFullAccess ? 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100' : 'bg-white border-gray-300 text-[#111827] hover:bg-blue-50 hover:border-blue-300 hover:text-[#005BB5]' ?>"
                                                title="<?= $isEmpFullAccess ? 'Cabut Full Access Operasional' : 'Berikan Full Access Operasional' ?>">
                                            <i class="fa-solid fa-bolt text-[11px]" aria-hidden="true"></i>
                                            <span><?= $isEmpFullAccess ? 'Full Access: ON' : 'Full Access' ?></span>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canEditEmp && $canTouchRow): ?>
                                        <button type="button" @click="openEdit(<?= e($employee->id) ?>)"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-blue-50 text-[#005BB5] hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                                title="Ubah Karyawan" aria-label="Ubah Karyawan">
                                            <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canDeleteEmp && $canTouchRow && !$isSelfRow): ?>
                                        <button type="button" @click="confirmDelete(<?= e($employee->id) ?>, <?= e(json_encode((string) ($empUser?->name ?? $employee->employee_code), JSON_UNESCAPED_UNICODE)) ?>)"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 transition-colors"
                                                title="Hapus Karyawan" aria-label="Hapus Karyawan">
                                            <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-user-tie text-2xl text-gray-300" aria-hidden="true"></i>
                                    <span>Karyawan tidak ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($employees->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200"><?= $employees->links() ?></div>
        <?php endif; ?>
    </div>

    <!-- Create/Edit Modal -->
    <template x-teleport="body">
    <div x-show="modalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-[820px] max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
                <h3 class="text-base font-bold text-[#111827]" x-text="modalTitle"></h3>
                <button @click="modalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5">
                <div x-show="loading" class="flex flex-col items-center justify-center py-12">
                    <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                    <p class="mt-4 text-sm text-[#4B5563] font-medium">Memuat data...</p>
                </div>
                <form x-show="!loading" @submit.prevent="submitForm()" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Name -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Karyawan <span class="text-red-500">*</span></label>
                            <input type="text" x-model="formData.name" placeholder="Nama Lengkap"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.name ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.name" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.name"></div>
                        </div>
                        <!-- Email -->
                        <div class="sm:col-span-1">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Email Akses <span class="text-red-500">*</span></label>
                            <input type="email" x-model="formData.email" placeholder="email@eighteen.com"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.email ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.email" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.email"></div>
                        </div>
                        <!-- Password -->
                        <div class="sm:col-span-1">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Password <span x-show="!editId" class="text-red-500">*</span>
                            </label>
                            <input type="password" x-model="formData.password" :placeholder="editId ? 'Biarkan kosong jika tidak diubah' : 'Minimal 8 karakter'"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.password ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.password" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.password"></div>
                        </div>
                        <!-- Primary Role -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Peran Utama (Primary Role) <span class="text-red-500">*</span></label>
                            <select x-model="formData.role_id" @change="onPrimaryRoleChange()"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.role_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Peran Sistem —</option>
                                <template x-for="r in rolesList" :key="r.id">
                                    <option :value="String(r.id)" x-text="r.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.role_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.role_id"></div>
                        </div>

                        <?php if ($canManageAdditionalRoles): ?>
                        <!-- Additional Multi-Role Selection -->
                        <div class="sm:col-span-2">
                            <div class="p-4 rounded-xl bg-[#FAFAFA] border border-gray-200">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <label class="block text-sm font-semibold text-[#111827]">
                                        Peran Tambahan <span class="text-xs font-normal text-[#4B5563]">(Opsional — Multi-Role)</span>
                                    </label>
                                    <span class="text-xs font-semibold text-[#005BB5] tabular-nums"
                                          x-show="formData.additional_role_ids.length > 0"
                                          x-text="formData.additional_role_ids.length + ' dipilih'"></span>
                                </div>
                                <p class="text-xs text-[#4B5563] mb-3">Permission pengguna digabungkan (union) dari Peran Utama dan seluruh Peran Tambahan yang aktif.</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                    <template x-for="r in additionalSelectableRoles()" :key="'add-role-' + r.id">
                                        <label class="flex items-center gap-2.5 px-3 py-2 rounded-lg border text-xs font-medium cursor-pointer transition-colors"
                                               :class="isAdditionalRoleSelected(r.id) ? 'bg-blue-50 border-[#005BB5]/40 text-[#005BB5]' : 'bg-white border-gray-200 text-[#111827] hover:bg-gray-50'">
                                            <input type="checkbox"
                                                   name="additional_role_ids[]"
                                                   :value="r.id"
                                                   :checked="isAdditionalRoleSelected(r.id)"
                                                   @change="toggleAdditionalRole(r.id)"
                                                   class="h-4 w-4 rounded border-gray-500 text-[#005BB5] focus:ring-[#005BB5]">
                                            <span class="truncate" x-text="r.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Kode Karyawan <span class="text-red-500">*</span></label>
                            <input type="text" x-model="formData.employee_code" readonly placeholder="Otomatis digenerate"
                                   class="w-full px-4 py-2.5 bg-gray-50 border rounded-lg text-base sm:text-sm text-gray-500 focus:outline-none transition-all font-mono cursor-not-allowed border-gray-400">
                            <div x-show="errors.employee_code" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.employee_code"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Jabatan <span class="text-red-500">*</span></label>
                            <select x-model="formData.position_id"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.position_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Jabatan —</option>
                                <template x-for="p in positionsList" :key="p.id">
                                    <option :value="String(p.id)" x-text="p.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.position_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.position_id"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Departemen <span class="text-red-500">*</span></label>
                            <select x-model="formData.department_id"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.department_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Departemen —</option>
                                <template x-for="d in departmentsList" :key="d.id">
                                    <option :value="String(d.id)" x-text="d.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.department_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.department_id"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Tanggal Bergabung <span class="text-red-500">*</span></label>
                            <input type="date" x-model="formData.join_date"
                                   class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                   :class="errors.join_date ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <div x-show="errors.join_date" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.join_date"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Status <span class="text-red-500">*</span></label>
                            <select x-model="formData.status"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.status ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Status —</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                                <option value="resigned">Mengundurkan Diri</option>
                            </select>
                            <div x-show="errors.status" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.status"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Penempatan Kantor <span class="text-red-500">*</span></label>
                            <select x-model="formData.office_id"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.office_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Lokasi Kantor —</option>
                                <template x-for="o in officesList" :key="o.id">
                                    <option :value="String(o.id)" x-text="o.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.office_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.office_id"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-[#111827] mb-1.5">Shift Kerja <span class="text-red-500">*</span></label>
                            <select x-model="formData.work_shift_id"
                                    class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                    :class="errors.work_shift_id ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                                <option value="">— Pilih Shift Kerja —</option>
                                <template x-for="s in workShiftsList" :key="s.id">
                                    <option :value="String(s.id)" x-text="s.name"></option>
                                </template>
                            </select>
                            <div x-show="errors.work_shift_id" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.work_shift_id"></div>
                        </div>
                    </div>
                </form>
            </div>

            <div x-show="!loading" class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-200 bg-[#FAFAFA] flex-shrink-0">
                <button @click="modalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button type="button" @click="submitForm()" :disabled="submitting"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <i x-show="submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                </button>
            </div>
        </div>
    </div>
    </template>

    <!-- Full Access Confirmation Modal (Super Admin Only) -->
    <?php if ($isCurrentSuperAdmin): ?>
    <template x-teleport="body">
    <div x-show="fullAccessModalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="fullAccessModalOpen = false">
        <div @click.outside="fullAccessModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-[95%] max-w-lg max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-lg flex items-center justify-center"
                         :class="fullAccessTarget.is_full_access ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-[#005BB5]'">
                        <i class="fa-solid fa-bolt text-sm" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-base font-bold text-[#111827]"
                        x-text="fullAccessTarget.is_full_access ? 'Cabut Full Access Karyawan' : 'Aktifkan Full Access Karyawan'"></h3>
                </div>
                <button @click="fullAccessModalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5 space-y-4">
                <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-gray-200 text-sm">
                    <div class="font-bold text-[#111827]" x-text="fullAccessTarget.name"></div>
                    <div class="text-xs text-[#4B5563] mt-0.5 font-mono">
                        <span x-text="fullAccessTarget.code"></span> &middot; Peran: <span class="font-sans font-semibold text-[#111827]" x-text="fullAccessTarget.role"></span>
                    </div>
                </div>

                <div x-show="!fullAccessTarget.is_full_access" class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-[#111827] leading-relaxed space-y-1">
                    <p class="font-semibold text-[#005BB5]">Batasan Keamanan Full Access Operasional:</p>
                    <p>Karyawan akan memperoleh akses ke seluruh modul operasional (pelanggan, pesanan, harga, produksi, pengiriman, laporan, audit log).</p>
                    <p class="text-[#4B5563]">Full Access <strong>tidak</strong> memberikan kewenangan mengelola Super Admin, mengatur peran/permission keamanan kritis, atau memberikan Full Access kepada pengguna lain.</p>
                </div>

                <div x-show="fullAccessTarget.is_full_access" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                    Pencabutan Full Access akan berlaku <strong>seketika pada request berikutnya</strong>. Karyawan akan kembali hanya menggunakan permission dari peran yang ditetapkan.
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#111827] mb-1.5">Alasan / Catatan Audit <span class="text-xs font-normal text-[#4B5563]">(Opsional)</span></label>
                    <textarea x-model="fullAccessReason" rows="3" maxlength="500"
                              placeholder="Contoh: Penunjukan PIC operasional sementara selama periode puncak..."
                              class="w-full px-4 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] transition-all"></textarea>
                    <p class="text-[11px] text-[#4B5563] mt-1">Aksi ini otomatis dicatat ke Audit Log beserta identitas Super Admin dan alasan.</p>
                </div>
            </div>

            <div class="bg-[#FAFAFA] border-t border-gray-200 px-6 py-4 flex items-center justify-end gap-3 flex-shrink-0">
                <button @click="fullAccessModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button @click="submitFullAccess()" :disabled="fullAccessSubmitting" type="button"
                        class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white rounded-lg transition-colors shadow-sm disabled:opacity-50"
                        :class="fullAccessTarget.is_full_access ? 'bg-amber-600 hover:bg-amber-700' : 'bg-[#005BB5] hover:bg-[#004891]'">
                    <i x-show="fullAccessSubmitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                    <span x-text="fullAccessSubmitting ? 'Memproses...' : (fullAccessTarget.is_full_access ? 'Ya, Cabut Full Access' : 'Ya, Aktifkan Full Access')"></span>
                </button>
            </div>
        </div>
    </div>
    </template>
    <?php endif; ?>

    <!-- Delete Modal -->
    <template x-teleport="body">
    <div x-show="deleteModalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="deleteModalOpen = false">
        <div @click.outside="deleteModalOpen = false"
             class="bg-white rounded-xl shadow-xl max-w-md w-full overflow-hidden transform transition-all border border-gray-200"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">
            <div class="p-6">
                <div class="flex items-center space-x-3 text-red-600 mb-4">
                    <div class="h-10 w-10 rounded-full bg-red-50 flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation text-lg"></i></div>
                    <h3 class="text-base font-bold text-[#111827]">Konfirmasi Hapus</h3>
                </div>
                <p class="text-sm text-[#4B5563] leading-relaxed">Apakah Anda yakin ingin menghapus karyawan <strong class="text-[#111827]" x-text="deleteName"></strong>?</p>
            </div>
            <div class="bg-[#FAFAFA] border-t border-gray-200 px-6 py-4 flex items-center justify-end space-x-3">
                <button @click="deleteModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button @click="executeDelete()" :disabled="submitting" type="button"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors shadow-sm disabled:opacity-50">
                    <i x-show="submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i> Ya, Hapus
                </button>
            </div>
        </div>
    </div>
    </template>
</div>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
function employeeManager() {
    return {
        modalOpen: false,
        deleteModalOpen: false,
        fullAccessModalOpen: false,

        modalTitle: '',
        editId: null,
        deleteName: '',
        deleteId: null,
        submitting: false,
        loading: false,

        fullAccessTarget: { id: null, name: '', code: '', role: '', is_full_access: false },
        fullAccessReason: '',
        fullAccessSubmitting: false,

        rolesList: [],
        positionsList: [],
        departmentsList: [],
        officesList: [],
        workShiftsList: [],
        formData: {
            name: '', email: '', password: '', role_id: '', additional_role_ids: [],
            employee_code: '', position_id: '', department_id: '', join_date: '',
            status: 'active', office_id: '', work_shift_id: ''
        },
        errors: {},

        emptyForm() {
            return {
                name: '', email: '', password: '', role_id: '', additional_role_ids: [],
                employee_code: '', position_id: '', department_id: '', join_date: '',
                status: 'active', office_id: '', work_shift_id: ''
            };
        },

        additionalSelectableRoles() {
            const primary = String(this.formData.role_id || '');
            return this.rolesList.filter(r => String(r.id) !== primary);
        },

        isAdditionalRoleSelected(id) {
            return this.formData.additional_role_ids.map(Number).includes(Number(id));
        },

        toggleAdditionalRole(id) {
            const numId = Number(id);
            const current = this.formData.additional_role_ids.map(Number);
            if (current.includes(numId)) {
                this.formData.additional_role_ids = current.filter(v => v !== numId);
            } else {
                this.formData.additional_role_ids = [...current, numId];
            }
        },

        onPrimaryRoleChange() {
            const primary = Number(this.formData.role_id || 0);
            if (primary > 0) {
                this.formData.additional_role_ids = this.formData.additional_role_ids
                    .map(Number)
                    .filter(v => v !== primary);
            }
        },

        async openCreate() {
            this.editId = null;
            this.modalTitle = 'Tambah Karyawan Baru';
            this.formData = this.emptyForm();
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData('/employees/create');
                this.rolesList = data.roles || [];
                this.positionsList = data.positions || [];
                this.departmentsList = data.departments || [];
                this.officesList = data.offices || [];
                this.workShiftsList = data.workShifts || [];
                this.formData.employee_code = data.employee_code || '';
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memuat form karyawan.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async openEdit(id) {
            this.editId = id;
            this.modalTitle = 'Ubah Karyawan';
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData(`/employees/${id}/edit`);
                const e = data.employee;
                this.rolesList = data.roles || [];
                this.positionsList = data.positions || [];
                this.departmentsList = data.departments || [];
                this.officesList = data.offices || [];
                this.workShiftsList = data.workShifts || [];
                this.$nextTick(() => {
                    this.formData = {
                        name: e.user?.name || '',
                        email: e.user?.email || '',
                        password: '',
                        role_id: e.user?.role_id ? String(e.user.role_id) : (e.role_id ? String(e.role_id) : ''),
                        additional_role_ids: (data.additional_role_ids || []).map(Number),
                        employee_code: e.employee_code || '',
                        position_id: e.position_id ? String(e.position_id) : '',
                        department_id: e.department_id ? String(e.department_id) : '',
                        join_date: e.join_date ? String(e.join_date).split('T')[0] : '',
                        status: e.status || 'active',
                        office_id: e.office_id ? String(e.office_id) : '',
                        work_shift_id: e.work_shift_id ? String(e.work_shift_id) : '',
                    };
                });
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memuat data karyawan.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;
            this.errors = {};
            try {
                const url = this.editId ? `/employees/${this.editId}` : '/employees';
                const method = this.editId ? 'PUT' : 'POST';
                const result = await CrudHelpers.submitJson(url, method, this.formData);
                CrudHelpers.showToast(result.message || 'Operasi berhasil.', 'success');
                this.modalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                if (err.status === 422 && err.errors) {
                    Object.keys(err.errors).forEach(key => { this.errors[key] = err.errors[key][0]; });
                } else {
                    CrudHelpers.showToast(err.data?.message || 'Terjadi kesalahan.', 'error');
                }
            } finally {
                this.submitting = false;
            }
        },

        openFullAccessModal(target) {
            this.fullAccessTarget = target;
            this.fullAccessReason = '';
            this.fullAccessModalOpen = true;
        },

        async submitFullAccess() {
            if (!this.fullAccessTarget.id) return;
            this.fullAccessSubmitting = true;
            try {
                const nextEnabled = !this.fullAccessTarget.is_full_access;
                const result = await CrudHelpers.submitJson(
                    `/employees/${this.fullAccessTarget.id}/full-access`,
                    'POST',
                    {
                        enabled: nextEnabled,
                        reason: this.fullAccessReason.trim() || null
                    }
                );
                CrudHelpers.showToast(result.message || 'Status Full Access diperbarui.', 'success');
                this.fullAccessModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memperbarui status Full Access.', 'error');
            } finally {
                this.fullAccessSubmitting = false;
            }
        },

        confirmDelete(id, name) {
            this.deleteId = id;
            this.deleteName = name;
            this.deleteModalOpen = true;
        },

        async executeDelete() {
            this.submitting = true;
            try {
                const result = await CrudHelpers.deleteResource(`/employees/${this.deleteId}`);
                CrudHelpers.showToast(result.message || 'Karyawan berhasil dihapus.', 'success');
                this.deleteModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal menghapus karyawan.', 'error');
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
