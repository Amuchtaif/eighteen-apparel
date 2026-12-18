<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', "Faktur {$invoice->invoice_number} - Eighteen ERP"); ?>

<?php \Core\View::section('content'); ?>
<div class="max-w-4xl mx-auto space-y-8" x-data="{ pdfPreviewOpen: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-3">
            <a href="<?= e(route('invoices.index')) ?>" class="text-[#4B5563] hover:text-[#111827] transition-colors">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="Logo EIGHTEEN" class="h-10 w-10 rounded-lg border border-gray-200 bg-white p-1 object-contain shrink-0">
            <div>
                <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Detail Faktur</h1>
                <p class="text-sm text-[#4B5563] mt-0.5">Nomor faktur: <span class="font-mono font-bold text-[#005BB5]"><?= e($invoice->invoice_number) ?></span></p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="pdfPreviewOpen = true"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-[#005BB5] rounded-lg shadow-sm hover:bg-[#004891] transition-colors">
                <i class="fa-solid fa-file-pdf text-xs" aria-hidden="true"></i>
                <span>Preview &amp; Download PDF</span>
            </button>
            <?php if ($invoice->status !== 'paid'): ?>
                <a href="<?= e(route('payments.index', ['invoice_id' => $invoice->id])) ?>" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold text-white bg-emerald-600 rounded-lg shadow-sm hover:bg-emerald-700 transition-colors">
                    Catat Pembayaran
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- PDF Preview Modal (Preview dulu, lalu tombol Download) -->
    <template x-teleport="body">
        <div x-show="pdfPreviewOpen" x-cloak
             role="dialog" aria-modal="true" aria-labelledby="show-pdf-preview-title"
             @keydown.escape.window="pdfPreviewOpen = false"
             class="fixed inset-0 z-[110] flex items-center justify-center p-3 sm:p-5 bg-slate-900/65 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @click.self="pdfPreviewOpen = false">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-5xl h-[90dvh] flex flex-col overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-200 bg-white flex-shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="<?= e(asset('assets/images/android-chrome-192x192.png')) ?>" alt="Logo EIGHTEEN" class="h-8 w-8 rounded-lg border border-gray-200 object-contain shrink-0 bg-white p-0.5">
                        <div class="min-w-0">
                            <h3 id="show-pdf-preview-title" class="text-sm sm:text-base font-bold text-[#111827] truncate">
                                Pratinjau Faktur <span class="font-mono text-[#005BB5]"><?= e($invoice->invoice_number) ?></span>
                            </h3>
                            <p class="text-[11px] text-[#4B5563]">Periksa dokumen faktur sebelum mengunduh berkas PDF.</p>
                        </div>
                    </div>
                    <button @click="pdfPreviewOpen = false" type="button" aria-label="Tutup pratinjau PDF"
                            class="h-9 w-9 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 flex items-center justify-center shrink-0 transition-colors">
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="flex-1 min-h-0 bg-slate-100">
                    <template x-if="pdfPreviewOpen">
                        <iframe src="<?= e(route('invoices.pdf', $invoice->id)) ?>" title="Pratinjau Dokumen Faktur PDF" class="w-full h-full border-0"></iframe>
                    </template>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 border-t border-gray-200 bg-[#FAFAFA] flex-shrink-0">
                    <a href="<?= e(route('invoices.pdf', $invoice->id)) ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#4B5563] hover:text-[#005BB5] transition-colors">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i>
                        <span>Buka di Tab Baru</span>
                    </a>
                    <div class="flex items-center gap-2.5">
                        <button @click="pdfPreviewOpen = false" type="button"
                                class="px-4 py-2 text-sm font-semibold text-[#111827] bg-white border border-gray-500 rounded-lg hover:bg-gray-50 transition-colors">
                            Tutup
                        </button>
                        <a href="<?= e(route('invoices.pdf', ['id' => $invoice->id, 'download' => 1])) ?>"
                           class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white bg-[#005BB5] hover:bg-[#004891] rounded-lg transition-colors shadow-sm">
                            <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                            <span>Download PDF</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Details Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Billing Details -->
        <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
            <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Faktur Penagihan</h2>
            
            <div class="grid grid-cols-2 gap-6 text-sm">
                <div>
                    <span class="text-[#4B5563] block">Tanggal Faktur</span>
                    <span class="font-semibold text-slate-800"><?= e($invoice->invoice_date?->format('d M Y') ?? '-') ?></span>
                </div>
                <div>
                    <span class="text-[#4B5563] block">Tenggat Waktu</span>
                    <span class="font-semibold text-slate-800"><?= e($invoice->due_date?->format('d M Y') ?? '-') ?></span>
                </div>
                <div>
                    <span class="text-[#4B5563] block">Pesanan Terkait</span>
                    <?php if ($invoice->order): ?>
                        <a href="<?= e(route('orders.show', $invoice->order_id)) ?>" class="font-mono font-bold text-[#005BB5] hover:underline"><?= e($invoice->order->order_number) ?></a>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </div>
                <div>
                    <span class="text-[#4B5563] block">Status Penagihan</span>
                    <?php
                        $statusColor = match ($invoice->status) {
                            'unpaid' => 'bg-red-50 text-red-800 border-red-200',
                            'partially_paid' => 'bg-amber-50 text-amber-800 border-amber-200',
                            'paid' => 'bg-green-50 text-green-800 border-green-200',
                            default => 'bg-gray-100 text-gray-800 border-gray-200'
                        };
                    ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border mt-1 <?= e($statusColor) ?>">
                        <?= e($invoice->status === 'paid' ? 'Lunas' : ($invoice->status === 'unpaid' ? 'Belum Lunas' : ($invoice->status === 'partially_paid' ? 'Dibayar Sebagian' : 'Dibatalkan'))) ?>
                    </span>
                </div>
            </div>

            <!-- Ledger Breakdown -->
            <div class="bg-slate-50 p-4 rounded-lg border border-slate-100 grid grid-cols-3 gap-4 text-xs pt-4">
                <div>
                    <span class="text-[#4B5563] block font-semibold uppercase tracking-wider">Total Jumlah</span>
                    <span class="font-bold text-slate-800 text-sm">Rp <?= e(number_format($invoice->total_amount, 0, ',', '.')) ?></span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold uppercase tracking-wider">Total Diterima</span>
                    <span class="font-bold text-emerald-600 text-sm">Rp <?= e(number_format($totalPaid, 0, ',', '.')) ?></span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold uppercase tracking-wider">Sisa Tagihan</span>
                    <span class="font-bold text-rose-600 text-sm">Rp <?= e(number_format($remainingBalance, 0, ',', '.')) ?></span>
                </div>
            </div>
        </div>

        <!-- Client Profile -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
            <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Profil Klien</h2>
            <?php if ($invoice->order && $invoice->order->customer): ?>
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Perusahaan</span>
                        <span class="font-bold text-[#111827]"><?= e($invoice->order->customer->company_name) ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Narahubung</span>
                        <span class="font-medium text-slate-800"><?= e($invoice->order->customer->contact_person) ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Telepon</span>
                        <span class="font-medium text-slate-800"><?= e($invoice->order->customer->phone) ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Alamat</span>
                        <span class="font-medium text-slate-800 leading-snug"><?= e($invoice->order->customer->address) ?>, <?= e($invoice->order->customer->city) ?></span>
                    </div>
                </div>
            <?php else: ?>
                <span class="text-slate-400">Detail pelanggan tidak tersedia.</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Payments List -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
        <h2 class="text-base font-bold text-[#111827] border-b border-gray-200 pb-3">Buku Besar Pembayaran</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-6 py-3 font-semibold text-[#4B5563]">Tanggal</th>
                        <th class="px-6 py-3 font-semibold text-[#4B5563]">Nomor Referensi</th>
                        <th class="px-6 py-3 font-semibold text-[#4B5563]">Metode Pembayaran</th>
                        <th class="px-6 py-3 font-semibold text-[#4B5563]">Catatan</th>
                        <th class="px-6 py-3 font-semibold text-[#4B5563]">Bukti Pembayaran</th>
                        <th class="px-6 py-3 font-semibold text-[#4B5563] text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($invoice->payments as $payment): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-6 py-4 text-slate-600"><?= e($payment->payment_date?->format('d M Y') ?? '-') ?></td>
                            <td class="px-6 py-4 font-mono font-semibold text-[#005BB5]"><?= e($payment->reference_number ?: 'N/A') ?></td>
                            <td class="px-6 py-4 text-slate-700 capitalize">
                                <?= e($payment->payment_method === 'cash' ? 'Tunai' : ($payment->payment_method === 'bank_transfer' ? 'Transfer Bank' : ($payment->payment_method === 'ewallet' ? 'Dompet Digital' : str_replace('_', ' ', $payment->payment_method)))) ?>
                            </td>
                            <td class="px-6 py-4 text-slate-500 max-w-xs truncate" title="<?= e($payment->notes) ?>"><?= e($payment->notes ?: '-') ?></td>
                            <td class="px-6 py-4">
                                <?php if ($payment->proof_file): ?>
                                    <a href="<?= e(asset('storage/' . $payment->proof_file)) ?>" target="_blank" class="inline-flex items-center text-xs font-semibold text-[#005BB5] hover:underline">
                                        Lihat Bukti
                                    </a>
                                <?php else: ?>
                                    <span class="text-slate-400 italic">Tidak Ada Berkas</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">Rp <?= e(number_format($payment->amount, 0, ',', '.')) ?></td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                Belum ada pembayaran yang tercatat untuk faktur ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php \Core\View::endSection(); ?>
