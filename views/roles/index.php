<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Master Peran & Hak Akses - Eighteen ERP'); ?>

<?php
$canManageRoles = can('roles.manage');
$canManagePermissions = can('permissions.manage');
$isCurrentSuperAdmin = auth_user()?->isSuperAdmin() ?? false;
$permissionCounts = $permissionCounts ?? [];
$userCounts = $userCounts ?? [];
$totalPermissions = (int) ($totalPermissions ?? 0);
?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6" x-data="roleManager()">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Master Peran &amp; Hak Akses</h1>
            <p class="text-sm text-[#4B5563] mt-1">Kelola peran sistem, status keaktifan, dan matriks permission granular per modul.</p>
        </div>
        <?php if ($canManageRoles): ?>
        <div>
            <button @click="openCreate()" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Peran
            </button>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter & Listing Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form action="<?= e(route('settings.roles.index')) ?>" method="GET" class="w-full sm:max-w-md">
                <div class="relative">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama peran, deskripsi..."
                           class="w-full px-4 py-2.5 pr-10 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                    <button type="submit" aria-label="Cari peran" class="absolute right-2.5 top-2.5 text-[#4B5563] hover:text-[#111827]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </div>
            </form>
            <div class="text-xs text-[#4B5563] font-medium tabular-nums">
                Total <?= e($roles->total()) ?> peran &middot; <?= e($totalPermissions) ?> permission terdaftar
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-12 text-center">No</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nama Peran</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Deskripsi</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center whitespace-nowrap">Permission</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center w-28">Status</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($roles as $role): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <?php
                        $isRoleSuperAdmin = ($role->name === 'Super Admin');
                        $permCount = $isRoleSuperAdmin ? $totalPermissions : (int) ($permissionCounts[(int) $role->id] ?? 0);
                        $uCount = (int) ($userCounts[(int) $role->id] ?? 0);
                        $canTouchThisRole = !$isRoleSuperAdmin || $isCurrentSuperAdmin;
                        $rolePayloadJs = e(json_encode([
                            'id' => (int) $role->id,
                            'name' => (string) $role->name,
                            'description' => (string) ($role->description ?? ''),
                            'is_active' => (bool) $role->is_active,
                        ], JSON_UNESCAPED_UNICODE));
                        ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-6 py-4 text-center text-sm font-medium text-[#4B5563] tabular-nums"><?= e(($roles->currentPage() - 1) * $roles->perPage() + $loop->iteration) ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center flex-wrap gap-2">
                                    <span class="font-semibold text-[#111827]"><?= e($role->name) ?></span>
                                    <?php if ($isRoleSuperAdmin): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#111827] text-white">
                                            <i class="fa-solid fa-shield-halved text-[10px]" aria-hidden="true"></i>
                                            Keamanan Tertinggi
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-[#4B5563] mt-0.5 tabular-nums"><?= e($uCount) ?> pengguna aktif</div>
                            </td>
                            <td class="px-6 py-4 text-[#4B5563] max-w-md"><?= e($role->description ?: '-') ?></td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <?php if ($isRoleSuperAdmin): ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#005BB5] border border-blue-200 tabular-nums">
                                        <i class="fa-solid fa-key text-[10px]" aria-hidden="true"></i>
                                        Semua (<?= e($totalPermissions) ?>)
                                    </span>
                                <?php elseif ($permCount > 0): ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#005BB5] border border-blue-100 tabular-nums">
                                        <i class="fa-solid fa-key text-[10px]" aria-hidden="true"></i>
                                        <?= e($permCount) ?> / <?= e($totalPermissions) ?> Izin
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-[#4B5563] tabular-nums">
                                        0 Izin
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <?php if ($role->is_active): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Aktif</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <?php if ($canManagePermissions && $canTouchThisRole): ?>
                                        <button type="button" @click="openPermissions(<?= e($role->id) ?>)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#EFF6FF] text-[#005BB5] border border-blue-200 hover:bg-[#005BB5] hover:text-white transition-colors"
                                                title="Atur Matriks Permission">
                                            <i class="fa-solid fa-sliders text-[11px]" aria-hidden="true"></i>
                                            <span>Atur Permission</span>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canManageRoles && !$isRoleSuperAdmin): ?>
                                        <button type="button" @click="toggleActive(<?= $rolePayloadJs ?>)"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg border transition-colors <?= $role->is_active ? 'bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' ?>"
                                                title="<?= $role->is_active ? 'Nonaktifkan Peran' : 'Aktifkan Peran' ?>"
                                                aria-label="<?= $role->is_active ? 'Nonaktifkan Peran' : 'Aktifkan Peran' ?>">
                                            <i class="fa-solid <?= $role->is_active ? 'fa-ban' : 'fa-circle-check' ?> text-xs" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canManageRoles && $canTouchThisRole): ?>
                                        <button type="button" @click="openEdit(<?= e($role->id) ?>)"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-blue-50 text-[#005BB5] hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                                title="Ubah Peran" aria-label="Ubah Peran">
                                            <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canManageRoles && !$isRoleSuperAdmin): ?>
                                        <button type="button" @click="confirmDelete(<?= e($role->id) ?>, <?= e(json_encode((string) $role->name, JSON_UNESCAPED_UNICODE)) ?>)"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 transition-colors"
                                                title="Hapus Peran" aria-label="Hapus Peran">
                                            <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-user-shield text-2xl text-gray-300" aria-hidden="true"></i>
                                    <span>Peran tidak ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($roles->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200"><?= $roles->links() ?></div>
        <?php endif; ?>
    </div>

    <!-- Create/Edit Role Modal -->
    <template x-teleport="body">
    <div x-show="modalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-[520px] max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
                <h3 class="text-base font-bold text-[#111827]" x-text="modalTitle"></h3>
                <button @click="modalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 px-6 py-5 overflow-y-auto overscroll-contain">
                <div x-show="loading" class="flex flex-col items-center justify-center py-12">
                    <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                    <p class="mt-4 text-sm text-[#4B5563] font-medium">Memuat data...</p>
                </div>
                <form x-show="!loading" @submit.prevent="submitForm()" class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Peran <span class="text-red-500">*</span></label>
                        <input type="text" x-model="formData.name" :readonly="formData.name === 'Super Admin' && editId !== null" placeholder="Contoh: Admin Produksi"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                               :class="errors.name ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="errors.name" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.name"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Deskripsi</label>
                        <textarea x-model="formData.description" placeholder="Penjelasan singkat mengenai peran ini" rows="3"
                                  class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                                  :class="errors.description ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'"></textarea>
                        <div x-show="errors.description" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.description"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Status <span class="text-red-500">*</span></label>
                        <select x-model="formData.is_active" :disabled="formData.name === 'Super Admin' && editId !== null"
                                class="w-full px-4 py-2.5 bg-white border rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                :class="errors.is_active ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <div x-show="errors.is_active" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.is_active"></div>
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

    <!-- Permission Matrix Modal -->
    <template x-teleport="body">
    <div x-show="permModalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="permModalOpen = false">
        <div @click.outside="permModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-[940px] max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">

            <!-- Header -->
            <div class="flex items-start sm:items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center flex-wrap gap-2">
                        <h3 class="text-base font-bold text-[#111827] truncate">
                            Matriks Permission: <span class="text-[#005BB5]" x-text="permRole.name || '-'"></span>
                        </h3>
                        <span x-show="!permLoading" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#005BB5] tabular-nums"
                              x-text="selectedPermissionIds.length + ' / ' + permTotalCount + ' Izin Aktif'"></span>
                    </div>
                    <p class="text-xs text-[#4B5563] mt-0.5">Aktifkan atau cabut hak akses granular per modul. Perubahan langsung dicatat di Audit Log.</p>
                </div>
                <button @click="permModalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all shrink-0" aria-label="Tutup modal">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Modal Toolbar -->
            <div x-show="!permLoading" class="px-5 sm:px-6 py-3 border-b border-gray-200 bg-[#FAFAFA] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 flex-shrink-0">
                <div class="relative w-full sm:max-w-xs">
                    <input type="text" x-model="permSearch" placeholder="Filter permission atau modul..."
                           class="w-full pl-9 pr-3 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#4B5563]" aria-hidden="true"></i>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" @click="selectAllGlobal()"
                            class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-[#005BB5] bg-white border border-blue-200 rounded-lg hover:bg-blue-50 transition-colors">
                        <i class="fa-solid fa-check-double mr-1.5 text-[11px]" aria-hidden="true"></i>
                        Pilih Semua
                    </button>
                    <button type="button" @click="clearAllGlobal()"
                            class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">
                        <i class="fa-solid fa-eraser mr-1.5 text-[11px]" aria-hidden="true"></i>
                        Kosongkan Semua
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto overscroll-contain px-5 sm:px-6 py-5 space-y-4">
                <div x-show="permLoading" class="flex flex-col items-center justify-center py-16">
                    <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                    <p class="mt-4 text-sm text-[#4B5563] font-medium">Memuat matriks permission...</p>
                </div>

                <template x-if="!permLoading">
                    <div class="space-y-4">
                        <div x-show="permRole.is_super_admin" class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-[#111827] flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-info text-[#005BB5] mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Peran <strong>Super Admin</strong> secara bawaan selalu memiliki seluruh hak akses sistem tertinggi.</span>
                        </div>

                        <div x-show="!canManageSecurityCritical" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
                            <i class="fa-solid fa-lock text-amber-700 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Permission bertanda <strong>Keamanan Kritis</strong> dikunci dan hanya dapat diatur oleh Super Admin.</span>
                        </div>

                        <template x-for="group in filteredPermGroups()" :key="group.key">
                            <div class="bg-[#FAFAFA] border border-gray-200 rounded-xl overflow-hidden">
                                <!-- Module Group Header -->
                                <div class="px-4 py-3 bg-white border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="font-bold text-sm text-[#111827] truncate" x-text="group.label"></span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                              :class="countSelectedInGroup(group) > 0 ? 'bg-blue-50 text-[#005BB5]' : 'bg-gray-100 text-[#4B5563]'"
                                              x-text="countSelectedInGroup(group) + '/' + group.permissions.length"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" @click="selectAllInGroup(group)"
                                                class="px-2.5 py-1 text-xs font-semibold text-[#005BB5] bg-blue-50 hover:bg-blue-100 rounded-md transition-colors">
                                            Pilih Semua
                                        </button>
                                        <button type="button" @click="clearGroup(group)"
                                                class="px-2.5 py-1 text-xs font-semibold text-[#4B5563] bg-gray-100 hover:bg-gray-200 rounded-md transition-colors">
                                            Bersihkan
                                        </button>
                                    </div>
                                </div>

                                <!-- Permissions Grid -->
                                <div class="p-3.5 grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                    <template x-for="perm in group.permissions" :key="perm.id">
                                        <label class="flex items-start gap-3 p-3 rounded-lg border transition-all"
                                               :class="[
                                                   isPermissionChecked(perm.id) ? 'bg-white border-[#005BB5]/40 shadow-xs' : 'bg-white/70 border-gray-200 hover:border-gray-300',
                                                   isPermissionLocked(perm) ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'
                                               ]">
                                            <input type="checkbox"
                                                   :checked="isPermissionChecked(perm.id)"
                                                   :disabled="isPermissionLocked(perm)"
                                                   @change="togglePermission(perm)"
                                                   class="mt-0.5 h-4 w-4 rounded border-gray-500 text-[#005BB5] focus:ring-[#005BB5]">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center flex-wrap gap-1.5">
                                                    <span class="text-xs font-semibold text-[#111827] leading-snug" x-text="perm.description"></span>
                                                    <span x-show="perm.is_security_critical"
                                                          class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                        <i class="fa-solid fa-lock text-[9px]" aria-hidden="true"></i>
                                                        Kritis
                                                    </span>
                                                </div>
                                                <div class="font-mono text-[11px] text-[#4B5563] mt-0.5 truncate" x-text="perm.code"></div>
                                            </div>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredPermGroups().length === 0" class="py-10 text-center text-sm text-[#4B5563]">
                            Tidak ada permission yang cocok dengan kata kunci pencarian.
                        </div>
                    </div>
                </template>
            </div>

            <!-- Footer -->
            <div x-show="!permLoading" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 sm:px-6 py-4 border-t border-gray-200 bg-[#FAFAFA] flex-shrink-0">
                <div class="text-xs text-[#4B5563] font-medium tabular-nums">
                    Dipilih: <strong class="text-[#111827]" x-text="selectedPermissionIds.length"></strong> dari <span x-text="permTotalCount"></span> permission
                </div>
                <div class="flex items-center justify-end gap-2.5">
                    <button @click="permModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                    <button type="button" @click="savePermissions()" :disabled="permSaving || !permCanManage"
                            class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                        <i x-show="permSaving" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                        <span x-text="permSaving ? 'Menyimpan...' : 'Simpan Permission'">Simpan Permission</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    </template>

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
                <p class="text-sm text-[#4B5563] leading-relaxed">Apakah Anda yakin ingin menghapus peran <strong class="text-[#111827]" x-text="deleteName"></strong>?</p>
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
function roleManager() {
    return {
        modalOpen: false,
        deleteModalOpen: false,
        permModalOpen: false,

        modalTitle: '',
        editId: null,
        deleteName: '',
        deleteId: null,
        submitting: false,
        loading: false,
        formData: { name: '', description: '', is_active: '1' },
        errors: {},

        // Permission matrix state
        permLoading: false,
        permSaving: false,
        permSearch: '',
        permRole: {},
        permGroups: [],
        permTotalCount: 0,
        permCanManage: false,
        canManageSecurityCritical: false,
        selectedPermissionIds: [],

        emptyForm() {
            return { name: '', description: '', is_active: '1' };
        },

        openCreate() {
            this.editId = null;
            this.modalTitle = 'Tambah Peran Baru';
            this.formData = this.emptyForm();
            this.errors = {};
            this.loading = false;
            this.modalOpen = true;
        },

        async openEdit(id) {
            this.editId = id;
            this.modalTitle = 'Ubah Peran';
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData(`/settings/roles/${id}/edit`);
                this.formData = {
                    name: data.name || '',
                    description: data.description || '',
                    is_active: data.is_active ? '1' : '0'
                };
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memuat data peran.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;
            this.errors = {};
            try {
                const url = this.editId ? `/settings/roles/${this.editId}` : '/settings/roles';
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

        async toggleActive(role) {
            const nextActive = role.is_active ? '0' : '1';
            try {
                const result = await CrudHelpers.submitJson(`/settings/roles/${role.id}`, 'PUT', {
                    name: role.name,
                    description: role.description || '',
                    is_active: nextActive
                });
                CrudHelpers.showToast(result.message || 'Status peran diperbarui.', 'success');
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal mengubah status peran.', 'error');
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
                const result = await CrudHelpers.deleteResource(`/settings/roles/${this.deleteId}`);
                CrudHelpers.showToast(result.message || 'Peran berhasil dihapus.', 'success');
                this.deleteModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal menghapus peran.', 'error');
            } finally {
                this.submitting = false;
            }
        },

        // Permission Matrix methods
        async openPermissions(roleId) {
            this.permModalOpen = true;
            this.permLoading = true;
            this.permSearch = '';
            this.permRole = {};
            this.permGroups = [];
            this.selectedPermissionIds = [];
            try {
                const res = await CrudHelpers.fetchData(`/settings/roles/${roleId}/permissions`);
                this.permRole = res.role || {};
                this.permGroups = res.groups || [];
                this.permTotalCount = res.total_permissions || 0;
                this.permCanManage = Boolean(res.can_manage);
                this.canManageSecurityCritical = Boolean(res.can_manage_security_critical);
                this.selectedPermissionIds = (res.assigned_permission_ids || []).map(Number);
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal memuat matriks permission.', 'error');
                this.permModalOpen = false;
            } finally {
                this.permLoading = false;
            }
        },

        filteredPermGroups() {
            const q = this.permSearch.trim().toLowerCase();
            if (!q) return this.permGroups;
            return this.permGroups
                .map(group => {
                    const groupMatch = group.label.toLowerCase().includes(q) || group.key.toLowerCase().includes(q);
                    if (groupMatch) return group;
                    const matched = group.permissions.filter(p =>
                        p.code.toLowerCase().includes(q) ||
                        p.description.toLowerCase().includes(q) ||
                        p.module.toLowerCase().includes(q)
                    );
                    return matched.length ? { ...group, permissions: matched } : null;
                })
                .filter(Boolean);
        },

        isPermissionChecked(id) {
            return this.selectedPermissionIds.includes(Number(id));
        },

        isPermissionLocked(perm) {
            if (!this.permCanManage) return true;
            if (perm.is_security_critical && !this.canManageSecurityCritical) return true;
            return false;
        },

        togglePermission(perm) {
            if (this.isPermissionLocked(perm)) return;
            const id = Number(perm.id);
            if (this.selectedPermissionIds.includes(id)) {
                this.selectedPermissionIds = this.selectedPermissionIds.filter(v => v !== id);
            } else {
                this.selectedPermissionIds = [...this.selectedPermissionIds, id];
            }
        },

        countSelectedInGroup(group) {
            return group.permissions.filter(p => this.selectedPermissionIds.includes(Number(p.id))).length;
        },

        selectAllInGroup(group) {
            const set = new Set(this.selectedPermissionIds);
            group.permissions.forEach(p => {
                if (!this.isPermissionLocked(p)) {
                    set.add(Number(p.id));
                }
            });
            this.selectedPermissionIds = Array.from(set);
        },

        clearGroup(group) {
            const toRemove = new Set(
                group.permissions
                    .filter(p => !this.isPermissionLocked(p))
                    .map(p => Number(p.id))
            );
            this.selectedPermissionIds = this.selectedPermissionIds.filter(id => !toRemove.has(id));
        },

        selectAllGlobal() {
            const set = new Set(this.selectedPermissionIds);
            this.permGroups.forEach(g => {
                g.permissions.forEach(p => {
                    if (!this.isPermissionLocked(p)) {
                        set.add(Number(p.id));
                    }
                });
            });
            this.selectedPermissionIds = Array.from(set);
        },

        clearAllGlobal() {
            const lockedIds = new Set();
            this.permGroups.forEach(g => {
                g.permissions.forEach(p => {
                    if (this.isPermissionLocked(p) && this.isPermissionChecked(p.id)) {
                        lockedIds.add(Number(p.id));
                    }
                });
            });
            this.selectedPermissionIds = Array.from(lockedIds);
        },

        async savePermissions() {
            if (!this.permRole.id || !this.permCanManage) return;
            this.permSaving = true;
            try {
                const res = await CrudHelpers.submitJson(
                    `/settings/roles/${this.permRole.id}/permissions`,
                    'POST',
                    { permission_ids: this.selectedPermissionIds }
                );
                CrudHelpers.showToast(res.message || 'Permission berhasil diperbarui.', 'success');
                this.permModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal menyimpan permission.', 'error');
            } finally {
                this.permSaving = false;
            }
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
