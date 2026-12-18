<?php
$orderCode = (string) ($orderCode ?? '');
$namaPemesan = (string) ($namaPemesan ?? '');
$namaPesanan = (string) ($namaPesanan ?? '');
$totalQty = (int) ($totalQty ?? 0);
$totalTagihan = (float) ($totalTagihan ?? 0.0);
$itemsSummary = is_array($itemsSummary ?? null) ? $itemsSummary : [];
$waUrl = (string) ($waUrl ?? url('/'));
?>
<!DOCTYPE html>
<html lang="id" class="bg-[#FAFAFA]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Konfirmasi pesanan custom apparel EIGHTEEN berhasil dikirim.">
    <title>Pesanan Berhasil Dikirim &mdash; EIGHTEEN</title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" type="image/x-icon">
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
                        accentHover: '#004891',
                        surface: '#FAFAFA',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        a, button { -webkit-tap-highlight-color: transparent; }
        a:focus-visible, button:focus-visible { outline: 2px solid #005BB5; outline-offset: 2px; }
    </style>
</head>
<body class="bg-[#FAFAFA] text-[#111827] font-sans antialiased min-h-[100dvh] flex items-center justify-center p-4 sm:p-6"
      x-data="{
          copied: false,
          copyToClipboard() {
              const code = <?= e(json_encode($orderCode, JSON_UNESCAPED_UNICODE)) ?>;
              if (navigator.clipboard && window.isSecureContext) {
                  navigator.clipboard.writeText(code).then(() => {
                      this.copied = true;
                      setTimeout(() => this.copied = false, 2500);
                  });
              } else {
                  const ta = document.createElement('textarea');
                  ta.value = code;
                  ta.style.position = 'fixed';
                  ta.style.opacity = '0';
                  document.body.appendChild(ta);
                  ta.select();
                  document.execCommand('copy');
                  document.body.removeChild(ta);
                  this.copied = true;
                  setTimeout(() => this.copied = false, 2500);
              }
          }
      }">

    <main class="max-w-lg w-full bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 text-center space-y-6">
        <!-- Success Icon -->
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 mx-auto">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Pesanan Diterima</h1>
            <p class="text-sm text-[#4B5563] leading-relaxed">
                Formulir pemesanan custom apparel Anda telah kami terima dan masuk ke antrean review tim admin EIGHTEEN.
            </p>
        </div>

        <!-- Order Code Box -->
        <div class="bg-[#FAFAFA] border border-gray-200 rounded-xl p-5 space-y-3">
            <span class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider block">Nomor Pesanan Anda</span>
            <div class="flex items-center justify-center gap-2">
                <span class="text-xl font-bold text-[#005BB5] font-mono tabular-nums tracking-wide" id="order-code"><?= e($orderCode) ?></span>
                <button @click="copyToClipboard()" type="button"
                        aria-label="Salin nomor pesanan"
                        class="inline-flex items-center justify-center min-h-[40px] min-w-[40px] rounded-lg border border-gray-400 bg-white text-[#111827] hover:bg-gray-50 transition-colors">
                    <i class="fa-regular fa-copy text-sm" x-show="!copied" aria-hidden="true"></i>
                    <i class="fa-solid fa-check text-sm text-emerald-700" x-show="copied" x-cloak aria-hidden="true"></i>
                </button>
            </div>
            <div role="status" aria-live="polite" class="min-h-[16px]">
                <span x-show="copied" x-cloak class="text-xs font-semibold text-emerald-700 block">Nomor pesanan berhasil disalin.</span>
            </div>

            <p class="text-xs text-amber-900 font-medium bg-amber-50 border border-amber-200 rounded-lg p-3 leading-relaxed text-left">
                Simpan atau catat nomor pesanan ini untuk melacak progres produksi secara real-time di halaman utama.
            </p>
        </div>

        <!-- Order Financial & Quantity Summary -->
        <?php if ($totalQty > 0 || $totalTagihan > 0 || !empty($itemsSummary)): ?>
            <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 text-left space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-gray-200">
                    <div>
                        <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#4B5563] block">Ringkasan Pesanan</span>
                        <?php if ($namaPesanan !== ''): ?>
                            <span class="text-sm font-bold text-[#111827] block mt-0.5"><?= e($namaPesanan) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($totalQty > 0): ?>
                        <span class="font-mono text-xs font-bold text-[#005BB5] bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-md tabular-nums shrink-0">
                            <?= e((string) $totalQty) ?> pcs
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($itemsSummary)): ?>
                    <ul class="space-y-2 text-xs">
                        <?php foreach ($itemsSummary as $idx => $itemRow): ?>
                            <li class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="font-semibold text-[#111827] block truncate">
                                        #<?= e((string) ($idx + 1)) ?>
                                        <?= e((string) ($itemRow['package_name'] ?? 'Paket')) ?>
                                        &middot; <?= e((string) ($itemRow['print_label'] ?? '')) ?>
                                    </span>
                                    <span class="text-[11px] text-[#4B5563] tabular-nums block">
                                        <?= e((string) ($itemRow['material_name'] ?? '')) ?>
                                        &middot; <?= e((string) ((int) ($itemRow['quantity'] ?? 0))) ?> pcs
                                        &times; Rp <?= e(number_format(round((float) ($itemRow['unit_price'] ?? 0), 0), 0, ',', '.')) ?>
                                    </span>
                                </div>
                                <span class="font-mono font-bold text-[#111827] tabular-nums shrink-0">
                                    Rp <?= e(number_format(round((float) ($itemRow['subtotal'] ?? 0), 0), 0, ',', '.')) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="pt-3 border-t border-gray-200 flex items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-semibold text-[#4B5563] block">Total Tagihan</span>
                        <span class="text-[11px] text-[#4B5563]">Status Pembayaran: <strong class="text-[#111827]">Belum DP</strong></span>
                    </div>
                    <span class="text-lg font-extrabold font-mono text-[#111827] tabular-nums">
                        Rp <?= e(number_format(round($totalTagihan, 0), 0, ',', '.')) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Action Buttons (High-contrast WhatsApp green >= 5:1) -->
        <div class="space-y-3 pt-1">
            <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer"
               class="w-full min-h-[46px] inline-flex items-center justify-center gap-2 bg-[#15803D] hover:bg-[#166534] text-white font-semibold py-3 px-6 rounded-xl text-sm transition-colors">
                <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i>
                <span>Hubungi Admin WhatsApp</span>
            </a>

            <a href="<?= e(url('/')) ?>"
               class="w-full min-h-[46px] inline-flex items-center justify-center bg-white hover:bg-gray-50 border border-gray-500 text-[#111827] font-semibold py-3 px-6 rounded-xl text-sm transition-colors">
                Kembali ke Beranda
            </a>
        </div>
    </main>

</body>
</html>
