<?php
$size = $size ?? 'md';
$formId = $formId ?? null;
$maxWidthClass = match ($size) {
    'sm' => 'max-w-[400px]',
    'md' => 'max-w-[600px]',
    'lg' => 'max-w-[800px]',
    'xl' => 'max-w-[1000px]',
    default => 'max-w-[600px]',
};
?>
<!-- Modal Backdrop -->
<template x-teleport="body">
<div x-show="<?= e($id) ?>Open"
     x-cloak
     role="dialog" aria-modal="true" aria-labelledby="<?= e($id) ?>-modal-title"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @keydown.escape.window="<?= e($id) ?>Open = false">

    <!-- Modal Panel -->
    <div @click.outside="<?= e($id) ?>Open = false"
         class="bg-white rounded-xl shadow-lg w-[95%] <?= $maxWidthClass ?> overflow-hidden transform transition-all border border-gray-200 flex flex-col"
         style="max-height: 90dvh;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="scale-95 translate-y-2 opacity-0"
         x-transition:enter-end="scale-100 translate-y-0 opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="scale-100 translate-y-0 opacity-100"
         x-transition:leave-end="scale-95 translate-y-2 opacity-0">

        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
            <h3 id="<?= e($id) ?>-modal-title" class="text-base font-bold text-[#111827] tracking-tight" x-text="<?= e($id) ?>Title || <?= e(json_encode((string) $title, JSON_UNESCAPED_UNICODE)) ?>"><?= e($title) ?></h3>
            <button @click="<?= e($id) ?>Open = false" type="button" aria-label="Tutup modal"
                    class="flex items-center justify-center h-8 w-8 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-5 no-scrollbar">
            <!-- Loading Spinner -->
            <div x-show="<?= e($id) ?>Loading" class="flex flex-col items-center justify-center py-12">
                <div class="h-10 w-10 rounded-full border-4 border-gray-200 border-t-[#005BB5] animate-spin"></div>
                <p class="mt-4 text-sm text-gray-500 font-medium">Memuat data...</p>
            </div>

            <!-- Content Slot -->
            <div x-show="!<?= e($id) ?>Loading">
                <?= $slot ?>
            </div>
        </div>

        <!-- Modal Footer (optional submit button) -->
        <?php if ($formId): ?>
        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-200 bg-[#FAFAFA] flex-shrink-0">
            <button @click="<?= e($id) ?>Open = false" type="button"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-[#111827] bg-white border border-gray-500 rounded-lg hover:bg-gray-50 transition-colors">
                Batal
            </button>
            <button type="button"
                    @click="submitForm_<?= e($id) ?>()"
                    :disabled="<?= e($id) ?>Submitting"
                    class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                <i x-show="<?= e($id) ?>Submitting" class="fa-solid fa-spinner fa-spin mr-2 text-xs" aria-hidden="true"></i>
                <span x-text="<?= e($id) ?>Submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>
</template>
