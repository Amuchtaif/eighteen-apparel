<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;

/**
 * Pure Native PHP 8.2 PDF 1.4 Generator for Invoices (zero external library dependencies).
 * Produces a standards-compliant A4 (595.28 x 841.89 pt) printable PDF binary.
 */
class InvoicePdfService
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN_X = 42.0;

    public function generate(Invoice $invoice): string
    {
        $order = $invoice->order();
        $customer = $order ? $order->customer() : null;
        $payments = $invoice->payments();
        $items = $order ? $order->items() : [];

        $totalPaid = $invoice->totalPaid();
        $remaining = max(0.0, (float) $invoice->total_amount - $totalPaid);

        $snapshot = null;
        if ($order && !empty($order->customer_snapshot)) {
            $snapshot = is_array($order->customer_snapshot)
                ? $order->customer_snapshot
                : json_decode((string) $order->customer_snapshot, true);
        }

        $clientCompany = $customer->company_name ?? ($snapshot['company_name'] ?? '-');
        $clientContact = $customer->contact_person ?? ($snapshot['contact_person'] ?? '-');
        $clientPhone   = $customer->phone ?? ($snapshot['phone'] ?? '-');
        $clientAddress = trim(($customer->address ?? ($snapshot['address'] ?? '')) . ', ' . ($customer->city ?? ($snapshot['city'] ?? '')), ', ');
        if ($clientAddress === '') {
            $clientAddress = '-';
        }

        $statusLabel = match ($invoice->status) {
            'paid' => 'LUNAS',
            'partially_paid' => 'DIBAYAR SEBAGIAN',
            'cancelled' => 'DIBATALKAN',
            default => 'BELUM LUNAS',
        };
        $statusColor = match ($invoice->status) {
            'paid' => [0.08, 0.50, 0.24],
            'partially_paid' => [0.71, 0.33, 0.04],
            'cancelled' => [0.42, 0.45, 0.50],
            default => [0.73, 0.11, 0.11],
        };

        $stream = '';
        $contentWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);

        // --- TOP DARK EDITORIAL HEADER BAND ---
        $headerH = 96.0;
        $headerBg = [0.06, 0.09, 0.16];
        $stream .= $this->drawRect(0, self::PAGE_HEIGHT - $headerH, self::PAGE_WIDTH, $headerH, $headerBg);
        // Accent bar underneath header
        $stream .= $this->drawRect(0, self::PAGE_HEIGHT - $headerH - 3.5, self::PAGE_WIDTH, 3.5, [0.0, 0.36, 0.71]);

        // Brand Logo (embedded JPEG XObject composited over header background)
        $logoObj = $this->loadLogoJpeg(BASE_PATH . '/assets/images/android-chrome-192x192.png', [15, 23, 42]);
        $brandTextX = self::MARGIN_X;
        if ($logoObj !== null) {
            $logoSize = 50.0;
            $logoY = self::PAGE_HEIGHT - $headerH + (($headerH - $logoSize) / 2);
            // Subtle white framed backing rounded-feel card behind logo for crisp readability
            $stream .= $this->drawRect(self::MARGIN_X - 2, $logoY - 2, $logoSize + 4, $logoSize + 4, [1, 1, 1]);
            $stream .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $logoSize, $logoSize, self::MARGIN_X, $logoY);
            $brandTextX = self::MARGIN_X + $logoSize + 14;
        }

        $stream .= $this->drawText($brandTextX, self::PAGE_HEIGHT - 38, 'EIGHTEEN CUSTOM APPAREL', 16.5, true, [1, 1, 1]);
        $stream .= $this->drawText($brandTextX, self::PAGE_HEIGHT - 55, 'Studio Produksi Custom Apparel & Jersey Full Printing', 8.5, false, [0.78, 0.84, 0.91]);
        $stream .= $this->drawText($brandTextX, self::PAGE_HEIGHT - 69, 'Bandung, Jawa Barat  |  ERP Invoice System', 8, false, [0.60, 0.67, 0.76]);

        // Right side of header: INVOICE title + number
        $rightEdge = self::PAGE_WIDTH - self::MARGIN_X;
        $stream .= $this->drawTextRight($rightEdge, self::PAGE_HEIGHT - 36, 'FAKTUR PENAGIHAN', 13.5, true, [1, 1, 1]);
        $stream .= $this->drawTextRight($rightEdge, self::PAGE_HEIGHT - 54, (string) $invoice->invoice_number, 10.5, true, [0.58, 0.78, 0.99]);
        $stream .= $this->drawTextRight($rightEdge, self::PAGE_HEIGHT - 70, 'Status: ' . $statusLabel, 8.5, true, [1, 1, 1]);

        $y = self::PAGE_HEIGHT - $headerH - 28;

        // --- META & CLIENT TWO-COLUMN BLOCK ---
        $colLeftX = self::MARGIN_X;
        $colRightX = self::MARGIN_X + 275;

        // Client Box
        $stream .= $this->drawText($colLeftX, $y, 'DITAGIHKAN KEPADA', 8, true, [0.0, 0.36, 0.71]);
        $stream .= $this->drawText($colLeftX, $y - 16, $this->truncate($clientCompany, 44), 11.5, true, [0.07, 0.09, 0.15]);
        $stream .= $this->drawText($colLeftX, $y - 31, 'Narahubung : ' . $this->truncate($clientContact, 36), 9, false, [0.29, 0.33, 0.39]);
        $stream .= $this->drawText($colLeftX, $y - 44, 'Telepon    : ' . $this->truncate($clientPhone, 36), 9, false, [0.29, 0.33, 0.39]);
        $addrLines = $this->wrapText($clientAddress, 44, 2);
        $addrY = $y - 57;
        foreach ($addrLines as $al) {
            $stream .= $this->drawText($colLeftX, $addrY, $al, 8.5, false, [0.29, 0.33, 0.39]);
            $addrY -= 12;
        }

        // Invoice Details Box
        $stream .= $this->drawText($colRightX, $y, 'INFORMASI FAKTUR', 8, true, [0.0, 0.36, 0.71]);
        $metaRows = [
            ['Tanggal Faktur', $invoice->invoice_date ? $invoice->invoice_date->format('d M Y') : '-'],
            ['Jatuh Tempo',    $invoice->due_date ? $invoice->due_date->format('d M Y') : '-'],
            ['Nomor Pesanan',  $order ? (string) $order->kode_order : '-'],
            ['Nama Tim',       $order ? $this->truncate((string) ($order->nama_team ?: '-'), 28) : '-'],
        ];
        $my = $y - 16;
        foreach ($metaRows as [$k, $v]) {
            $stream .= $this->drawText($colRightX, $my, $k, 9, false, [0.29, 0.33, 0.39]);
            $stream .= $this->drawTextRight($rightEdge, $my, $v, 9, true, [0.07, 0.09, 0.15]);
            $my -= 14;
        }

        // Status pill bar
        $stream .= $this->drawRect($colRightX, $my - 6, $rightEdge - $colRightX, 18, $statusColor);
        $stream .= $this->drawText($colRightX + 8, $my - 0.5, 'STATUS PENAGIHAN: ' . $statusLabel, 8, true, [1, 1, 1]);

        $y -= 98;
        $stream .= $this->drawLine(self::MARGIN_X, $y, $rightEdge, $y, [0.88, 0.90, 0.93], 0.8);
        $y -= 20;

        // --- ORDER ITEMS TABLE ---
        $stream .= $this->drawText(self::MARGIN_X, $y, 'RINCIAN PESANAN', 9.5, true, [0.07, 0.09, 0.15]);
        $y -= 10;

        // Table Header
        $rowH = 22.0;
        $stream .= $this->drawRect(self::MARGIN_X, $y - $rowH, $contentWidth, $rowH, [0.95, 0.96, 0.98]);
        $stream .= $this->drawLine(self::MARGIN_X, $y - $rowH, $rightEdge, $y - $rowH, [0.80, 0.83, 0.87], 0.7);

        $cNo    = self::MARGIN_X + 6;
        $cDesc  = self::MARGIN_X + 28;
        $cQty   = self::MARGIN_X + 315;
        $cUnit  = self::MARGIN_X + 410;
        $cSub   = $rightEdge - 6;

        $headY = $y - 14.5;
        $stream .= $this->drawText($cNo, $headY, 'NO', 8, true, [0.29, 0.33, 0.39]);
        $stream .= $this->drawText($cDesc, $headY, 'DESKRIPSI PAKET & SPESIFIKASI', 8, true, [0.29, 0.33, 0.39]);
        $stream .= $this->drawTextRight($cQty, $headY, 'QTY', 8, true, [0.29, 0.33, 0.39]);
        $stream .= $this->drawTextRight($cUnit, $headY, 'HARGA / PCS', 8, true, [0.29, 0.33, 0.39]);
        $stream .= $this->drawTextRight($cSub, $headY, 'SUBTOTAL', 8, true, [0.29, 0.33, 0.39]);

        $y -= $rowH;

        if (!empty($items)) {
            $idx = 1;
            foreach ($items as $item) {
                if ($y < 230) {
                    break;
                }
                $printLbl = ($item->print_type === 'full_print') ? 'Full Print' : 'Half Print';
                $titleLine = $item->package_name . ' - ' . $printLbl . ' (' . $item->material_name . ')';
                $extras = [];
                if (!empty($item->logo_type) && $item->logo_type !== 'none') {
                    $extras[] = 'Logo ' . ucfirst((string) $item->logo_type);
                }
                if (!empty($item->collar_type) && $item->collar_type !== 'none') {
                    $extras[] = 'Kerah ' . ucwords(str_replace('_', ' ', (string) $item->collar_type));
                }
                if (!empty($item->has_button)) {
                    $extras[] = 'Kancing';
                }
                $sizeRows = $item->sizes();
                if (!empty($sizeRows)) {
                    $szStr = implode(', ', array_map(fn($s) => $s['size_label'] . ':' . $s['quantity'], $sizeRows));
                    $extras[] = 'Ukuran [' . $szStr . ']';
                }
                $subLine = !empty($extras) ? implode(' | ', $extras) : ('Bahan Tipe ' . $item->material_type);

                $itemH = 32.0;
                $stream .= $this->drawText($cNo, $y - 13, (string) $idx, 8.5, false, [0.29, 0.33, 0.39]);
                $stream .= $this->drawText($cDesc, $y - 13, $this->truncate($titleLine, 52), 9, true, [0.07, 0.09, 0.15]);
                $stream .= $this->drawText($cDesc, $y - 24, $this->truncate($subLine, 60), 7.5, false, [0.38, 0.42, 0.48]);
                $stream .= $this->drawTextRight($cQty, $y - 13, number_format((int) $item->quantity) . ' pcs', 8.5, true, [0.07, 0.09, 0.15]);
                $stream .= $this->drawTextRight($cUnit, $y - 13, $this->rp((float) $item->unit_price), 8.5, false, [0.29, 0.33, 0.39]);
                $stream .= $this->drawTextRight($cSub, $y - 13, $this->rp((float) $item->subtotal), 8.5, true, [0.07, 0.09, 0.15]);

                $y -= $itemH;
                $stream .= $this->drawLine(self::MARGIN_X, $y, $rightEdge, $y, [0.91, 0.93, 0.95], 0.5);
                $idx++;
            }
        } else {
            // Legacy order summary single row
            $pkgName = $order && $order->package ? $order->package->name : 'Custom Apparel';
            $qty = $order ? max(1, (int) $order->qty_esti) : 1;
            $unitEst = $qty > 0 ? ((float) $invoice->total_amount / $qty) : (float) $invoice->total_amount;
            $descTitle = $pkgName . ($order && $order->nama_team ? ' - ' . $order->nama_team : '');
            $descSub = 'Bahan: ' . ($order && $order->bahan ? $order->bahan : '-') . ' | Jenis: ' . ($order && $order->jenis_apparel ? $order->jenis_apparel : 'Custom Apparel');

            $itemH = 32.0;
            $stream .= $this->drawText($cNo, $y - 13, '1', 8.5, false, [0.29, 0.33, 0.39]);
            $stream .= $this->drawText($cDesc, $y - 13, $this->truncate($descTitle, 52), 9, true, [0.07, 0.09, 0.15]);
            $stream .= $this->drawText($cDesc, $y - 24, $this->truncate($descSub, 60), 7.5, false, [0.38, 0.42, 0.48]);
            $stream .= $this->drawTextRight($cQty, $y - 13, number_format($qty) . ' pcs', 8.5, true, [0.07, 0.09, 0.15]);
            $stream .= $this->drawTextRight($cUnit, $y - 13, $this->rp($unitEst), 8.5, false, [0.29, 0.33, 0.39]);
            $stream .= $this->drawTextRight($cSub, $y - 13, $this->rp((float) $invoice->total_amount), 8.5, true, [0.07, 0.09, 0.15]);
            $y -= $itemH;
            $stream .= $this->drawLine(self::MARGIN_X, $y, $rightEdge, $y, [0.91, 0.93, 0.95], 0.5);
        }

        // --- FINANCIAL SUMMARY BOX (Right Aligned) ---
        $y -= 16;
        $sumX = self::MARGIN_X + 275;
        $sumW = $rightEdge - $sumX;

        $summaryRows = [];
        if ($order && (float) ($order->subtotal_items ?? 0) > 0) {
            $summaryRows[] = ['Subtotal Item', $this->rp((float) $order->subtotal_items), false, [0.29, 0.33, 0.39]];
        }
        if ($order && (float) ($order->discount_amount ?? 0) > 0) {
            $summaryRows[] = ['Diskon', '- ' . $this->rp((float) $order->discount_amount), false, [0.08, 0.50, 0.24]];
        }
        if ($order && (float) ($order->additional_fee ?? 0) > 0) {
            $summaryRows[] = ['Biaya Tambahan', '+ ' . $this->rp((float) $order->additional_fee), false, [0.29, 0.33, 0.39]];
        }
        $summaryRows[] = ['Total Faktur',   $this->rp((float) $invoice->total_amount), true, [0.07, 0.09, 0.15]];
        $summaryRows[] = ['Total Diterima', $this->rp($totalPaid), true, [0.08, 0.50, 0.24]];

        foreach ($summaryRows as [$lbl, $val, $bold, $rgb]) {
            $stream .= $this->drawText($sumX, $y, $lbl, 9, $bold, [0.29, 0.33, 0.39]);
            $stream .= $this->drawTextRight($rightEdge, $y, $val, 9.5, $bold, $rgb);
            $y -= 15;
        }

        // Highlighted Remaining Balance Box
        $y -= 4;
        $remBg = $remaining > 0 ? [0.99, 0.95, 0.95] : [0.93, 0.99, 0.95];
        $remColor = $remaining > 0 ? [0.73, 0.11, 0.11] : [0.08, 0.50, 0.24];
        $stream .= $this->drawRect($sumX - 6, $y - 16, $sumW + 6, 24, $remBg);
        $stream .= $this->drawText($sumX, $y - 7, 'SISA TAGIHAN', 9.5, true, $remColor);
        $stream .= $this->drawTextRight($rightEdge - 4, $y - 7, $this->rp($remaining), 11, true, $remColor);

        $y -= 36;

        // --- PAYMENT HISTORY TABLE ---
        if ($y > 140) {
            $stream .= $this->drawText(self::MARGIN_X, $y, 'RIWAYAT PEMBAYARAN TERVERIFIKASI', 9.5, true, [0.07, 0.09, 0.15]);
            $y -= 10;

            $stream .= $this->drawRect(self::MARGIN_X, $y - 20, $contentWidth, 20, [0.95, 0.96, 0.98]);
            $stream .= $this->drawLine(self::MARGIN_X, $y - 20, $rightEdge, $y - 20, [0.80, 0.83, 0.87], 0.7);
            $pyH = $y - 13;
            $stream .= $this->drawText(self::MARGIN_X + 6, $pyH, 'TANGGAL', 7.5, true, [0.29, 0.33, 0.39]);
            $stream .= $this->drawText(self::MARGIN_X + 86, $pyH, 'REFERENSI', 7.5, true, [0.29, 0.33, 0.39]);
            $stream .= $this->drawText(self::MARGIN_X + 210, $pyH, 'METODE', 7.5, true, [0.29, 0.33, 0.39]);
            $stream .= $this->drawText(self::MARGIN_X + 300, $pyH, 'CATATAN', 7.5, true, [0.29, 0.33, 0.39]);
            $stream .= $this->drawTextRight($rightEdge - 6, $pyH, 'JUMLAH', 7.5, true, [0.29, 0.33, 0.39]);
            $y -= 20;

            if (!empty($payments)) {
                foreach ($payments as $pay) {
                    if ($y < 95) {
                        break;
                    }
                    $methodLabel = match ($pay->payment_method) {
                        'cash' => 'Tunai',
                        'bank_transfer' => 'Transfer Bank',
                        'qris' => 'QRIS',
                        'ewallet', 'e_wallet' => 'Dompet Digital',
                        default => ucwords(str_replace('_', ' ', (string) $pay->payment_method)),
                    };
                    $stream .= $this->drawText(self::MARGIN_X + 6, $y - 13, $pay->payment_date ? $pay->payment_date->format('d M Y') : '-', 8, false, [0.29, 0.33, 0.39]);
                    $stream .= $this->drawText(self::MARGIN_X + 86, $y - 13, $this->truncate((string) ($pay->reference_number ?: '-'), 20), 8, true, [0.0, 0.36, 0.71]);
                    $stream .= $this->drawText(self::MARGIN_X + 210, $y - 13, $this->truncate($methodLabel, 16), 8, false, [0.07, 0.09, 0.15]);
                    $stream .= $this->drawText(self::MARGIN_X + 300, $y - 13, $this->truncate((string) ($pay->notes ?: '-'), 26), 8, false, [0.38, 0.42, 0.48]);
                    $stream .= $this->drawTextRight($rightEdge - 6, $y - 13, $this->rp((float) $pay->amount), 8.5, true, [0.08, 0.50, 0.24]);
                    $y -= 20;
                    $stream .= $this->drawLine(self::MARGIN_X, $y, $rightEdge, $y, [0.92, 0.93, 0.95], 0.5);
                }
            } else {
                $stream .= $this->drawText(self::MARGIN_X + 6, $y - 14, 'Belum ada pembayaran yang tercatat untuk faktur ini.', 8.5, false, [0.45, 0.49, 0.55]);
            }
        }

        // --- FOOTER ---
        $footY = 52.0;
        $stream .= $this->drawLine(self::MARGIN_X, $footY + 14, $rightEdge, $footY + 14, [0.86, 0.88, 0.91], 0.7);
        $stream .= $this->drawText(self::MARGIN_X, $footY, 'Dokumen faktur resmi ini diterbitkan oleh sistem ERP EIGHTEEN Custom Apparel.', 8, false, [0.42, 0.45, 0.50]);
        $stream .= $this->drawTextRight($rightEdge, $footY, 'Dicetak: ' . date('d M Y H:i') . ' WIB', 8, false, [0.42, 0.45, 0.50]);

        return $this->buildPdfDocument($stream, $logoObj);
    }

    private function loadLogoJpeg(string $path, array $bgRgb = [255, 255, 255]): ?array
    {
        if (!is_file($path) || !extension_loaded('gd') || !function_exists('imagecreatefrompng')) {
            return null;
        }
        $src = @imagecreatefrompng($path);
        if (!$src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return null;
        }

        // Composite transparent PNG onto crisp white canvas (so logo pops cleanly on dark header frame)
        $canvas = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $bg);
        imagealphablending($canvas, true);
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 92);
        $jpegData = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        if ($jpegData === '') {
            return null;
        }
        return ['width' => $w, 'height' => $h, 'data' => $jpegData];
    }

    private function rp(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function sanitizePdfText(string $text): string
    {
        // Convert UTF-8 to Latin-1 safe ASCII for standard Type1 Helvetica
        $text = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '', $text) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function truncate(string $text, int $maxChars): string
    {
        $text = trim($text);
        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }
        return mb_substr($text, 0, max(1, $maxChars - 3)) . '...';
    }

    private function wrapText(string $text, int $maxChars, int $maxLines = 2): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $cur = '';
        foreach ($words as $w) {
            if ($cur === '') {
                $cur = $w;
            } elseif (mb_strlen($cur . ' ' . $w) <= $maxChars) {
                $cur .= ' ' . $w;
            } else {
                $lines[] = $cur;
                $cur = $w;
                if (count($lines) >= $maxLines) {
                    break;
                }
            }
        }
        if ($cur !== '' && count($lines) < $maxLines) {
            $lines[] = $cur;
        }
        return $lines ?: ['-'];
    }

    private function estimateWidth(string $text, float $fontSize, bool $bold): float
    {
        // Helvetica average glyph width approximation
        $factor = $bold ? 0.545 : 0.515;
        $narrow = substr_count($text, 'i') + substr_count($text, 'l') + substr_count($text, '.') + substr_count($text, ' ') + substr_count($text, ':') + substr_count($text, ',');
        $wide   = substr_count($text, 'M') + substr_count($text, 'W') + substr_count($text, 'm') + substr_count($text, 'w');
        $len = strlen($text);
        $effective = ($len - $narrow - $wide) + ($narrow * 0.52) + ($wide * 1.35);
        return $effective * $fontSize * $factor;
    }

    private function drawText(float $x, float $y, string $text, float $size, bool $bold = false, array $rgb = [0, 0, 0]): string
    {
        $font = $bold ? '/F2' : '/F1';
        $safe = $this->sanitizePdfText($text);
        return sprintf(
            "BT %.3F %.3F %.3F rg %s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $y, $safe
        );
    }

    private function drawTextRight(float $rightX, float $y, string $text, float $size, bool $bold = false, array $rgb = [0, 0, 0]): string
    {
        $clean = trim($text);
        $w = $this->estimateWidth($clean, $size, $bold);
        return $this->drawText(max(self::MARGIN_X, $rightX - $w), $y, $clean, $size, $bold, $rgb);
    }

    private function drawRect(float $x, float $y, float $w, float $h, array $rgb): string
    {
        return sprintf(
            "%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n",
            $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h
        );
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, array $rgb, float $width = 0.75): string
    {
        return sprintf(
            "%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n",
            $rgb[0], $rgb[1], $rgb[2], $width, $x1, $y1, $x2, $y2
        );
    }

    private function buildPdfDocument(string $contentStream, ?array $logoObj = null): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $xObjRes = $logoObj !== null ? ' /XObject << /Im1 7 0 R >>' : '';
        $objects[3] = sprintf(
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>%s >> /Contents 6 0 R >>",
            self::PAGE_WIDTH,
            self::PAGE_HEIGHT,
            $xObjRes
        );
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
        $objects[6] = "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream";

        if ($logoObj !== null) {
            $objects[7] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $logoObj['width'],
                $logoObj['height'],
                strlen($logoObj['data']),
                $logoObj['data']
            );
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
