<?php
/**
 * Reusable Premium Attachment Upload Partial
 *
 * Params:
 * - id (string, required)
 * - name (string, required)
 * - label (string, optional)
 * - hint (string, optional)
 * - accept (string, default '.jpg,.jpeg,.png,.webp,.pdf')
 * - required (bool, default false)
 * - maxMb (int, default 10)
 * - compact (bool, default false)
 * - resetEvent (string, optional — window event name to clear selection)
 * - extraAttrs (string, optional — additional Alpine attributes on root div, e.g. '@file-changed="..."')
 */
$upId = (string) ($id ?? ('upload_' . bin2hex(random_bytes(3))));
$upName = (string) ($name ?? 'file');
$upLabel = (string) ($label ?? '');
$upHint = (string) ($hint ?? 'Format JPG, PNG, WEBP, PDF · Maksimal 10 MB');
$upAccept = (string) ($accept ?? '.jpg,.jpeg,.png,.webp,.pdf');
$upRequired = (bool) ($required ?? false);
$upMaxMb = (int) ($maxMb ?? 10);
$upCompact = (bool) ($compact ?? false);
$upResetEvent = (string) ($resetEvent ?? '');
$upExtraAttrs = (string) ($extraAttrs ?? '');

$upConfig = json_encode([
    'accept' => $upAccept,
    'maxMb' => $upMaxMb,
    'resetEvent' => $upResetEvent,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<div x-data='premiumFileUpload(<?= e($upConfig) ?>)'
     <?= $upExtraAttrs ?>
     class="relative space-y-1.5">
    <?php if ($upLabel !== ''): ?>
        <label for="<?= e($upId) ?>" class="block text-sm font-semibold text-[#111827]">
            <?= e($upLabel) ?>
            <?php if ($upRequired): ?>
                <span class="text-red-600">*</span>
            <?php endif; ?>
        </label>
    <?php endif; ?>

    <!-- Native File Input (Synced via click & drag-and-drop DataTransfer) -->
    <input type="file"
           x-ref="fileInput"
           id="<?= e($upId) ?>"
           name="<?= e($upName) ?>"
           accept="<?= e($upAccept) ?>"
           <?= $upRequired ? 'required' : '' ?>
           @change="onInputChange($event)"
           class="sr-only top-0 left-0">

    <!-- Empty Dropzone State -->
    <div x-show="!file"
         @click="triggerPicker()"
         @keydown.enter.prevent="triggerPicker()"
         @keydown.space.prevent="triggerPicker()"
         @dragover.prevent="dragging = true"
         @dragenter.prevent="dragging = true"
         @dragleave.prevent="dragging = false"
         @drop.prevent="onDrop($event)"
         role="button"
         tabindex="0"
         :aria-label="'Pilih berkas untuk ' + <?= e(json_encode($upLabel ?: 'lampiran', JSON_UNESCAPED_UNICODE)) ?>"
         :class="dragging
             ? 'border-[#005BB5] bg-blue-50/60 ring-2 ring-[#005BB5]/15'
             : 'border-gray-300 bg-[#FAFAFA] hover:border-[#005BB5] hover:bg-blue-50/25'"
         class="group relative rounded-xl border-2 border-dashed transition-all cursor-pointer <?= $upCompact ? 'p-3.5' : 'p-5' ?>">
        <div class="flex items-center <?= $upCompact ? 'gap-3' : 'flex-col text-center gap-2.5' ?>">
            <div class="<?= $upCompact ? 'h-10 w-10' : 'h-11 w-11' ?> rounded-xl bg-white border border-gray-200 shadow-xs flex items-center justify-center shrink-0 text-[#005BB5] group-hover:border-[#005BB5]/40 group-hover:bg-blue-50/50 transition-colors" aria-hidden="true">
                <i class="fa-solid fa-cloud-arrow-up <?= $upCompact ? 'text-sm' : 'text-base' ?>"></i>
            </div>
            <div class="min-w-0 <?= $upCompact ? 'flex-1 text-left' : '' ?>">
                <p class="text-xs font-bold text-[#111827] leading-snug">
                    <span class="text-[#005BB5] group-hover:underline">Pilih berkas</span>
                    <span class="font-medium text-[#4B5563]">atau seret ke area ini</span>
                </p>
                <p class="text-[11px] text-[#4B5563] mt-0.5 leading-snug"><?= e($upHint) ?></p>
            </div>
            <?php if ($upCompact): ?>
                <span class="hidden sm:inline-flex items-center px-2.5 py-1.5 rounded-lg bg-white border border-gray-300 text-[11px] font-semibold text-[#111827] group-hover:border-[#005BB5] group-hover:text-[#005BB5] transition-colors shrink-0">
                    Jelajah
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Selected File Premium Card with 56x56 Thumbnail & Document Preview -->
    <div x-show="file"
         x-cloak
         @dragover.prevent="dragging = true"
         @dragleave.prevent="dragging = false"
         @drop.prevent="onDrop($event)"
         :class="dragging ? 'border-[#005BB5] ring-2 ring-[#005BB5]/20 bg-blue-50/40' : 'border-[#005BB5]/40 bg-white'"
         class="rounded-xl border shadow-xs p-3 transition-all">
        <div class="flex items-center gap-3">
            <!-- Interactive 56x56 Thumbnail -->
            <button type="button"
                    @click="openPreview()"
                    :title="file ? ('Pratinjau: ' + file.name) : 'Pratinjau berkas'"
                    :aria-label="file ? ('Lihat pratinjau ' + file.name) : 'Lihat pratinjau'"
                    class="group/thumb relative h-14 w-14 rounded-lg border overflow-hidden shrink-0 flex items-center justify-center transition-all cursor-pointer focus-visible:ring-2 focus-visible:ring-[#005BB5]"
                    :class="file && file.isImage
                        ? 'border-gray-300 bg-gray-50 hover:border-[#005BB5]'
                        : (file && file.isPdf
                            ? 'border-red-200 bg-red-50/70 text-red-600 hover:border-red-400'
                            : 'border-blue-200 bg-blue-50/70 text-[#005BB5] hover:border-[#005BB5]')">
                <!-- Image Thumbnail -->
                <template x-if="file && file.isImage && file.url">
                    <img :src="file.url" :alt="file.name" class="h-full w-full object-cover transition-transform duration-200 group-hover/thumb:scale-105">
                </template>
                <!-- PDF Document Thumbnail -->
                <template x-if="file && !file.isImage && file.isPdf">
                    <div class="flex flex-col items-center justify-center leading-none">
                        <i class="fa-solid fa-file-pdf text-lg" aria-hidden="true"></i>
                        <span class="font-mono text-[9px] font-bold mt-1 tracking-wider">PDF</span>
                    </div>
                </template>
                <!-- Other Document Thumbnail -->
                <template x-if="file && !file.isImage && !file.isPdf">
                    <div class="flex flex-col items-center justify-center leading-none px-1">
                        <i class="fa-regular fa-file-lines text-base" aria-hidden="true"></i>
                        <span class="font-mono text-[9px] font-bold mt-1 tracking-wider truncate max-w-full" x-text="file.ext"></span>
                    </div>
                </template>
                <!-- Hover Preview Overlay -->
                <span class="absolute inset-0 bg-[#111827]/0 group-hover/thumb:bg-[#111827]/50 flex items-center justify-center transition-colors" aria-hidden="true">
                    <i class="fa-solid text-white text-xs opacity-0 group-hover/thumb:opacity-100 transition-opacity"
                       :class="file && file.isImage ? 'fa-magnifying-glass-plus' : 'fa-eye'"></i>
                </span>
            </button>

            <!-- File Metadata & Actions -->
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <p class="text-xs font-bold text-[#111827] truncate" x-text="file ? file.name : ''" :title="file ? file.name : ''"></p>
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-mono font-bold uppercase shrink-0 border"
                          :class="file && file.isPdf ? 'bg-red-50 text-red-700 border-red-200' : 'bg-blue-50 text-[#005BB5] border-blue-200'"
                          x-text="file ? file.ext : ''"></span>
                </div>
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 mt-1 text-[11px] text-[#4B5563]">
                    <span class="font-mono tabular-nums font-medium" x-text="file ? file.sizeText : ''"></span>
                    <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Siap diunggah
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <button type="button"
                            @click="openPreview()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-blue-50 text-[#005BB5] border border-blue-200/80 hover:bg-blue-100 transition-colors cursor-pointer">
                        <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                        <span>Pratinjau</span>
                    </button>
                    <button type="button"
                            @click="triggerPicker()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white text-[#111827] border border-gray-300 hover:bg-[#FAFAFA] transition-colors cursor-pointer">
                        <i class="fa-solid fa-arrow-rotate-right text-[10px]" aria-hidden="true"></i>
                        <span>Ganti</span>
                    </button>
                    <button type="button"
                            @click="clearFile(true)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white text-red-700 border border-red-200 hover:bg-red-50 transition-colors cursor-pointer">
                        <i class="fa-solid fa-trash-can text-[10px]" aria-hidden="true"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Validation Error Notice -->
    <p x-show="errorMsg" x-cloak class="text-xs font-medium text-red-600 flex items-center gap-1.5 mt-1">
        <i class="fa-solid fa-circle-exclamation text-[11px] shrink-0" aria-hidden="true"></i>
        <span x-text="errorMsg"></span>
    </p>
</div>
