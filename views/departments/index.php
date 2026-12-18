<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Master Departemen - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-8" x-data="departmentManager()">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Master Departemen (Department)</h1>
            <p class="text-sm text-[#4B5563] mt-1">Kelola departemen perusahaan, deskripsi divisi, dan status keaktifan departemen.</p>
        </div>
        <div>
            <button @click="openCreate()" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Departemen
            </button>
        </div>
    </div>

    <!-- Filter & Listing Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <form action="<?= e(route('settings.departments.index')) ?>" method="GET" class="max-w-md">
                <div class="relative">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama departemen, deskripsi..." 
                        class="w-full px-4 py-2.5 bg-white border border-gray-500 rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                    <button type="submit" class="absolute right-2.5 top-2.5 text-[#4B5563] hover:text-[#111827]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-12 text-center">No</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Nama Departemen</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Deskripsi</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-center w-32">Status</th>
                        <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($departments as $department): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-6 py-4 text-center text-sm font-medium text-[#4B5563]"><?= e(($departments->currentPage() - 1) * $departments->perPage() + $loop->iteration) ?></td>
                            <td class="px-6 py-4 font-semibold text-[#111827]"><?= e($department->name) ?></td>
                            <td class="px-6 py-4 text-[#4B5563]"><?= e($department->description ?? '-') ?></td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($department->is_active): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Aktif</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <button type="button" @click="openEdit(<?= e($department->id) ?>)"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-blue-50 text-[#005BB5] hover:bg-blue-100 hover:text-blue-700 transition-colors" title="Ubah Departemen">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </button>
                                <button type="button" @click="confirmDelete(<?= e($department->id) ?>, '<?= e(addslashes($department->name)) ?>')"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 transition-colors" title="Hapus Departemen">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-sitemap text-2xl text-gray-300"></i>
                                    <span>Departemen tidak ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($departments->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200"><?= $departments->links() ?></div>
        <?php endif; ?>
    </div>

    <!-- Create/Edit Modal -->
    <template x-teleport="body">
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-[500px] overflow-hidden transform transition-all border border-gray-100 flex flex-col"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-white flex-shrink-0">
                <h3 class="text-base font-bold text-[#111827]" x-text="modalTitle"></h3>
                <button @click="modalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all" aria-label="Tutup modal"><i class="fa-solid fa-xmark text-sm"></i></button>
            </div>

            <div class="flex-1 px-6 py-5 overflow-y-auto overscroll-contain">
                <div x-show="loading" class="flex flex-col items-center justify-center py-12">
                    <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                    <p class="mt-4 text-sm text-gray-500 font-medium">Memuat data...</p>
                </div>
                <form x-show="!loading" @submit.prevent="submitForm()" class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Nama Departemen <span class="text-red-500">*</span></label>
                        <input type="text" x-model="formData.name" placeholder="Contoh: Produksi"
                               class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                               :class="errors.name ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                        <div x-show="errors.name" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.name"></div>
                    </div>
                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Deskripsi</label>
                        <textarea x-model="formData.description" placeholder="Penjelasan singkat mengenai departemen ini" rows="3"
                                  class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 transition-all"
                                  :class="errors.description ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'"></textarea>
                        <div x-show="errors.description" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.description"></div>
                    </div>
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-semibold text-[#111827] mb-1.5">Status <span class="text-red-500">*</span></label>
                        <select x-model="formData.is_active"
                                class="w-full px-4 py-2.5 bg-white border rounded-lg text-sm text-[#111827] focus:outline-none focus:ring-2 transition-all"
                                :class="errors.is_active ? 'border-red-400 focus:ring-red-400' : 'border-gray-500 focus:ring-[#005BB5]'">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <div x-show="errors.is_active" class="text-xs text-red-600 mt-1 font-medium" x-text="errors.is_active"></div>
                    </div>
                </form>
            </div>

            <div x-show="!loading" class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/80 flex-shrink-0">
                <button @click="modalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
                <button type="button" @click="submitForm()" :disabled="submitting"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <i x-show="submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs"></i>
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                </button>
            </div>
        </div>
    </div>
    </template>

    <!-- Delete Modal -->
    <template x-teleport="body">
    <div x-show="deleteModalOpen" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="deleteModalOpen = false"
             class="bg-white rounded-xl shadow-xl max-w-md w-full overflow-hidden transform transition-all border border-gray-100"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">
            <div class="p-6">
                <div class="flex items-center space-x-3 text-red-600 mb-4">
                    <div class="h-10 w-10 rounded-full bg-red-50 flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation text-lg"></i></div>
                    <h3 class="text-base font-bold text-[#111827]">Konfirmasi Hapus</h3>
                </div>
                <p class="text-sm text-[#4B5563] leading-relaxed">Apakah Anda yakin ingin menghapus departemen <strong class="text-[#111827]" x-text="deleteName"></strong>?</p>
            </div>
            <div class="bg-gray-50 px-6 py-4 flex items-center justify-end space-x-3">
                <button @click="deleteModalOpen = false" type="button" class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">Batal</button>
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
function departmentManager() {
    return {
        modalOpen: false, deleteModalOpen: false,
        modalTitle: '', editId: null, deleteName: '', deleteId: null,
        submitting: false, loading: false,
        formData: { name: '', description: '', is_active: '1' },
        errors: {},

        emptyForm() {
            return { name: '', description: '', is_active: '1' };
        },

        openCreate() {
            this.editId = null;
            this.modalTitle = 'Tambah Departemen Baru';
            this.formData = this.emptyForm();
            this.errors = {};
            this.modalOpen = true;
        },

        async openEdit(id) {
            this.editId = id;
            this.modalTitle = 'Ubah Departemen';
            this.errors = {};
            this.loading = true;
            this.modalOpen = true;
            try {
                const data = await CrudHelpers.fetchData(`/settings/departments/${id}/edit`);
                this.formData = {
                    name: data.name,
                    description: data.description || '',
                    is_active: data.is_active ? '1' : '0'
                };
            } catch (err) {
                CrudHelpers.showToast('Gagal memuat data departemen.', 'error');
                this.modalOpen = false;
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;
            this.errors = {};
            try {
                const url = this.editId ? `/settings/departments/${this.editId}` : '/settings/departments';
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

        confirmDelete(id, name) { this.deleteId = id; this.deleteName = name; this.deleteModalOpen = true; },

        async executeDelete() {
            this.submitting = true;
            try {
                const result = await CrudHelpers.deleteResource(`/settings/departments/${this.deleteId}`);
                CrudHelpers.showToast(result.message || 'Departemen berhasil dihapus.', 'success');
                this.deleteModalOpen = false;
                CrudHelpers.refreshTable();
            } catch (err) {
                CrudHelpers.showToast(err.data?.message || 'Gagal menghapus departemen.', 'error');
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
