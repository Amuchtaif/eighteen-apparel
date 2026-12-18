<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Konfirmasi pesanan custom apparel EIGHTEEN berhasil dikirim.">
    <title>Pesanan Berhasil Dikirim — EIGHTEEN</title>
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
<body class="bg-surface text-ink font-sans antialiased min-h-screen flex items-center justify-center p-4"
      x-data="{
          copied: false,
          copyToClipboard() {
              const code = <?= e(json_encode((string) $orderCode, JSON_UNESCAPED_UNICODE)) ?>;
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

    <main class="max-w-md w-full bg-white border border-gray-200 rounded-xl p-8 text-center space-y-6">
        <!-- Success Icon (Static, no infinite bounce) -->
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 mx-auto">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl font-extrabold text-ink tracking-tight">Pesanan Diterima</h1>
            <p class="text-sm text-muted leading-relaxed">
                Formulir pemesanan custom apparel Anda telah kami terima dan sedang menunggu review oleh tim admin.
            </p>
        </div>

        <!-- Order Code Box -->
        <div class="bg-surface border border-gray-200 rounded-lg p-5 space-y-3">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Nomor Pesanan Anda</span>
            <div class="flex items-center justify-center gap-2">
                <span class="text-xl font-bold text-accent font-mono tabular-nums tracking-wide" id="order-code"><?= e($orderCode) ?></span>
                <button @click="copyToClipboard()" type="button"
                        aria-label="Salin nomor pesanan"
                        class="inline-flex items-center justify-center min-h-[40px] min-w-[40px] rounded-lg border border-gray-400 bg-white text-ink hover:bg-gray-50 transition-colors">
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

        <!-- Action Buttons (High-contrast WhatsApp green >= 5:1) -->
        <div class="space-y-3 pt-1">
            <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer"
               class="w-full min-h-[46px] inline-flex items-center justify-center gap-2 bg-[#15803D] hover:bg-[#166534] text-white font-semibold py-3 px-6 rounded-lg text-sm transition-colors">
                <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i>
                <span>Hubungi Admin WhatsApp</span>
            </a>

            <a href="<?= e(url('/')) ?>"
               class="w-full min-h-[46px] inline-flex items-center justify-center bg-white hover:bg-gray-50 border border-gray-500 text-ink font-semibold py-3 px-6 rounded-lg text-sm transition-colors">
                Kembali ke Beranda
            </a>
        </div>
    </main>

</body>
</html>
