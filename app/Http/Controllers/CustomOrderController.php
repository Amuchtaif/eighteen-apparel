<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\OrderAttachment;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\PricingService;
use Core\Database;
use Core\Request;
use Core\Session;
use Exception;
use InvalidArgumentException;

class CustomOrderController extends Controller
{
    public function showForm(Request $request): void
    {
        $pricingCatalog = (new PricingService())->getPricingCatalog(true);

        $activeCodes = array_map(
            static fn (array $pkg): string => (string) ($pkg['code'] ?? ''),
            $pricingCatalog['packages'] ?? []
        );
        $rawPackage = strtolower(trim((string) $request->query('package', '')));
        $preselectedPackage = in_array($rawPackage, $activeCodes, true) ? $rawPackage : null;

        view('custom-order.form', compact('pricingCatalog', 'preselectedPackage'));
    }

    public function submitForm(Request $request): void
    {
        // Silent honeypot check for automated spam bots
        if (trim((string) $request->input('website', '')) !== '') {
            redirect_route('custom-order.form', [], ['error' => 'Permintaan tidak dapat diproses.']);
        }

        // Lightweight IP-based rate limit: max 5 submissions per 10 minutes
        $rateDir = BASE_PATH . '/storage/framework/cache/data';
        if (!is_dir($rateDir)) {
            @mkdir($rateDir, 0775, true);
        }
        $rateFile = $rateDir . '/custom_order_' . hash('sha256', $request->ip()) . '.json';
        $nowTs = time();
        $window = 600;
        $maxHits = 5;
        $rateData = ['hits' => 0, 'reset_at' => $nowTs + $window];
        if (is_file($rateFile)) {
            $parsed = @json_decode((string) @file_get_contents($rateFile), true);
            if (is_array($parsed) && $nowTs < (int) ($parsed['reset_at'] ?? 0)) {
                $rateData = $parsed;
            }
        }
        if ((int) ($rateData['hits'] ?? 0) >= $maxHits) {
            redirect_route('custom-order.form', [], ['error' => 'Terlalu banyak pengiriman formulir dalam waktu singkat. Silakan coba lagi beberapa menit lagi.']);
        }
        $rateData['hits'] = (int) ($rateData['hits'] ?? 0) + 1;
        @file_put_contents($rateFile, json_encode($rateData), LOCK_EX);

        $request->validate([
            'nama_pemesan'       => 'required|string|max:255',
            'instansi_komunitas' => 'nullable|string|max:255',
            'no_wa'              => 'required|string|max:50',
            'email'              => 'nullable|email|max:255',
            'kota_kabupaten'     => 'nullable|string|max:255',
            'nama_pesanan'       => 'required|string|max:255',
            'target_penggunaan'  => 'nullable|date|after_or_equal:today',
            'catatan_kebutuhan'  => 'nullable|string|max:5000',
            'items_json'         => 'required|string',
            'logo_files.*'       => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'design_files.*'     => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'color_files.*'      => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'supporting_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
        ]);

        $storedFiles = [];

        try {
            $sanitizedItems = $this->parseAndValidateItems((string) $request->input('items_json'));

            // Strictly validate and recalculate all item prices & totals from DB master catalog
            $pricingService = new PricingService();
            $pricing = $pricingService->calculateOrder($sanitizedItems, 0.0, 0.0);

            $namaPemesan = trim((string) $request->input('nama_pemesan'));
            $instansi = trim((string) ($request->input('instansi_komunitas') ?? ''));
            $noWa = trim((string) $request->input('no_wa'));
            $email = trim((string) ($request->input('email') ?? ''));
            $kota = trim((string) ($request->input('kota_kabupaten') ?? ''));
            $namaPesanan = trim((string) $request->input('nama_pesanan'));
            $target = trim((string) ($request->input('target_penggunaan') ?? ''));
            $target = $target !== '' ? date('Y-m-d', strtotime($target)) : null;
            $catatan = trim((string) ($request->input('catatan_kebutuhan') ?? ''));

            $order = Database::transaction(function () use (
                $request,
                $sanitizedItems,
                $namaPemesan,
                $instansi,
                $noWa,
                $email,
                $kota,
                $namaPesanan,
                $target,
                $catatan,
                &$storedFiles
            ) {
                $customer = $this->findOrCreateCustomer(
                    $namaPemesan,
                    $noWa,
                    $email !== '' ? $email : null,
                    $instansi !== '' ? $instansi : null,
                    $kota !== '' ? $kota : null
                );

                $today = now()->toDateString();
                $deadline = $target ?: now()->addDays(14)->toDateString();

                $orderService = new OrderService();
                $createdOrder = $orderService->createOrderWithItems(
                    [
                        'customer_id'     => (int) $customer->id,
                        'nama_team'       => $namaPesanan,
                        'jenis_apparel'   => 'Jersey Custom',
                        'tanggal_masuk'   => $today,
                        'deadline'        => $deadline,
                        'discount_amount' => 0.00,
                        'additional_fee'  => 0.00,
                        'catatan'         => $catatan !== '' ? $catatan : null,
                        'source'          => 'Landing Page',
                    ],
                    $sanitizedItems,
                    null,
                    null
                );

                if ($target !== null) {
                    $createdOrder->update(['target_penggunaan' => $target]);
                }

                $fileCategories = [
                    'logo_files'       => 'logo',
                    'design_files'     => 'design_reference',
                    'color_files'      => 'color_reference',
                    'supporting_files' => 'supporting_file',
                ];

                foreach ($fileCategories as $inputKey => $fileType) {
                    if ($request->hasFile($inputKey)) {
                        $files = $request->file($inputKey);
                        if (!is_array($files)) {
                            $files = [$files];
                        }
                        foreach ($files as $file) {
                            if ($file && $file->isValid()) {
                                $path = $file->store('attachments');
                                $storedFiles[] = $path;
                                OrderAttachment::create([
                                    'order_id'  => $createdOrder->id,
                                    'file_name' => $file->getClientOriginalName(),
                                    'file_path' => $path,
                                    'file_type' => $fileType,
                                    'file_size' => $file->getSize(),
                                ]);
                            }
                        }
                    }
                }

                return $createdOrder;
            });

            $itemsSummary = array_map(static function (array $item): array {
                return [
                    'package_name'  => (string) $item['package_name'],
                    'print_label'   => (string) $item['print_label'],
                    'material_name' => (string) $item['material_name'],
                    'material_type' => (string) $item['material_type'],
                    'quantity'      => (int) $item['quantity'],
                    'unit_price'    => (float) $item['unit_price'],
                    'subtotal'      => (float) $item['subtotal'],
                ];
            }, $pricing['items']);

            redirect_route('custom-order.success', [], [
                'success_order_code'    => (string) $order->kode_order,
                'success_nama_pemesan'  => $namaPemesan,
                'success_nama_pesanan'  => $namaPesanan,
                'success_total_qty'     => (int) $pricing['total_qty'],
                'success_total_tagihan' => (float) $pricing['total_tagihan'],
                'success_items_summary' => $itemsSummary,
            ]);
        } catch (Exception $e) {
            foreach ($storedFiles as $relPath) {
                $fullPath = BASE_PATH . '/storage/app/public/' . ltrim($relPath, '/');
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }

            $message = $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'Gagal memproses pesanan: ' . $e->getMessage();

            Session::flashInput($request->all());
            redirect_route('custom-order.form', [], ['error' => $message]);
        }
    }

    public function success(): void
    {
        $orderCode = session_get('success_order_code');
        $namaPemesan = (string) session_get('success_nama_pemesan', '');
        $namaPesanan = (string) session_get('success_nama_pesanan', '');
        $totalQty = (int) session_get('success_total_qty', 0);
        $totalTagihan = (float) session_get('success_total_tagihan', 0.0);
        $itemsSummary = session_get('success_items_summary', []);
        if (!is_array($itemsSummary)) {
            $itemsSummary = [];
        }

        if (!$orderCode) {
            redirect_route('custom-order.form');
        }

        $waNumber = preg_replace('/[^0-9]/', '', (string) Setting::getValue('whatsapp_number', '6281234567890')) ?: '6281234567890';
        $formattedTotal = 'Rp ' . number_format(round($totalTagihan, 0), 0, ',', '.');

        $messageLines = [
            'Halo Admin EIGHTEEN,',
            '',
            'Saya telah mengirim formulir pemesanan custom apparel.',
            '',
            "Nomor Pesanan: {$orderCode}",
            "Nama Pemesan: {$namaPemesan}",
        ];
        if ($namaPesanan !== '') {
            $messageLines[] = "Nama Pesanan/Tim: {$namaPesanan}";
        }
        if ($totalQty > 0) {
            $messageLines[] = "Total Kuantitas: {$totalQty} pcs";
        }
        if ($totalTagihan > 0) {
            $messageLines[] = "Estimasi Total Tagihan: {$formattedTotal}";
        }
        $messageLines[] = '';
        $messageLines[] = 'Mohon informasi untuk tahap review desain dan pembayaran DP. Terima kasih.';

        $waUrl = 'https://wa.me/' . $waNumber . '?text=' . urlencode(implode("\n", $messageLines));

        view('custom-order.success', compact(
            'orderCode',
            'namaPemesan',
            'namaPesanan',
            'totalQty',
            'totalTagihan',
            'itemsSummary',
            'waUrl'
        ));
    }

    /**
     * Decode items_json, enforce standard sizes (S, M, L, XL, XXL only), and normalize fields.
     *
     * @return array<int, array<string, mixed>>
     * @throws InvalidArgumentException
     */
    private function parseAndValidateItems(string $itemsJson): array
    {
        $decoded = json_decode($itemsJson, true);
        if (!is_array($decoded) || count($decoded) < 1) {
            throw new InvalidArgumentException('Rincian item pesanan wajib diisi minimal 1 item.');
        }

        if (count($decoded) > 50) {
            throw new InvalidArgumentException('Maksimal 50 varian item dalam satu formulir pesanan.');
        }

        $allowedSizes = PricingService::DEFAULT_SIZES;
        $sanitized = [];

        foreach (array_values($decoded) as $idx => $rawItem) {
            $itemNum = $idx + 1;
            if (!is_array($rawItem)) {
                throw new InvalidArgumentException("Item #{$itemNum}: Format data item tidak valid.");
            }

            $rawSizes = $rawItem['sizes'] ?? null;
            if (!is_array($rawSizes) || count($rawSizes) < 1) {
                throw new InvalidArgumentException("Item #{$itemNum}: Rincian ukuran (S, M, L, XL, XXL) minimal 1 pcs wajib diisi.");
            }

            $aggregatedSizes = [];
            $itemQty = 0;

            foreach ($rawSizes as $sizeKey => $entry) {
                if (is_array($entry)) {
                    $label = strtoupper(trim((string) ($entry['size_label'] ?? $entry['size'] ?? '')));
                    $qtyRaw = $entry['quantity'] ?? 0;
                } else {
                    $label = strtoupper(trim((string) $sizeKey));
                    $qtyRaw = $entry;
                }

                if ($qtyRaw === '' || $qtyRaw === null) {
                    $qtyRaw = 0;
                }

                if (filter_var($qtyRaw, FILTER_VALIDATE_INT) === false) {
                    throw new InvalidArgumentException("Item #{$itemNum}: Jumlah untuk ukuran '{$label}' harus berupa bilangan bulat.");
                }

                $qty = (int) $qtyRaw;
                if ($qty < 0) {
                    throw new InvalidArgumentException("Item #{$itemNum}: Jumlah untuk ukuran '{$label}' tidak boleh negatif.");
                }
                if ($qty === 0) {
                    continue;
                }

                if (!in_array($label, $allowedSizes, true)) {
                    throw new InvalidArgumentException(
                        "Item #{$itemNum}: Ukuran '{$label}' tidak tersedia. Gunakan hanya ukuran standar (S, M, L, XL, XXL)."
                    );
                }

                $aggregatedSizes[$label] = ($aggregatedSizes[$label] ?? 0) + $qty;
                $itemQty += $qty;
            }

            if ($itemQty < 1) {
                throw new InvalidArgumentException("Item #{$itemNum}: Jumlah total item minimal 1 pcs pada ukuran S, M, L, XL, atau XXL.");
            }

            // Preserve canonical size order S, M, L, XL, XXL
            $normalizedSizes = [];
            foreach ($allowedSizes as $sz) {
                if (!empty($aggregatedSizes[$sz])) {
                    $normalizedSizes[] = [
                        'size_label' => $sz,
                        'quantity'   => (int) $aggregatedSizes[$sz],
                    ];
                }
            }

            $specNotes = isset($rawItem['spec_notes']) ? trim((string) $rawItem['spec_notes']) : '';
            if (mb_strlen($specNotes) > 1000) {
                $specNotes = mb_substr($specNotes, 0, 1000);
            }

            $sanitized[] = [
                'package_code'  => strtolower(trim((string) ($rawItem['package_code'] ?? ''))),
                'print_type'    => strtolower(trim((string) ($rawItem['print_type'] ?? ''))),
                'material_type' => trim((string) ($rawItem['material_type'] ?? '')),
                'material_name' => trim((string) ($rawItem['material_name'] ?? '')),
                'logo_type'     => strtolower(trim((string) ($rawItem['logo_type'] ?? 'none'))),
                'collar_type'   => strtolower(trim((string) ($rawItem['collar_type'] ?? 'none'))),
                'has_button'    => $rawItem['has_button'] ?? false,
                'quantity'      => $itemQty,
                'sizes'         => $normalizedSizes,
                'spec_notes'    => $specNotes !== '' ? $specNotes : null,
            ];
        }

        return $sanitized;
    }

    private function findOrCreateCustomer(
        string $namaPemesan,
        string $noWa,
        ?string $email,
        ?string $instansi,
        ?string $kota
    ): Customer {
        $conditions = [];
        $params = [];

        $phoneCandidates = $this->normalizePhoneCandidates($noWa);
        if (!empty($phoneCandidates)) {
            $placeholders = implode(', ', array_fill(0, count($phoneCandidates), '?'));
            $conditions[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', ''), '.', ''), '(', ''), ')', '') IN ({$placeholders})";
            foreach ($phoneCandidates as $candidate) {
                $params[] = $candidate;
            }
        }

        $conditions[] = 'TRIM(COALESCE(phone, \'\')) = ?';
        $params[] = $noWa;

        if ($email !== null && $email !== '') {
            $conditions[] = 'LOWER(TRIM(COALESCE(email, \'\'))) = ?';
            $params[] = strtolower($email);
        }

        $whereSql = implode(' OR ', $conditions);
        $custRow = Database::fetch(
            "SELECT * FROM customers WHERE deleted_at IS NULL AND ({$whereSql}) ORDER BY id ASC LIMIT 1",
            $params
        );

        if ($custRow) {
            return Customer::hydrate($custRow);
        }

        return Customer::create([
            'company_name'   => $instansi ?: ('Personal - ' . $namaPemesan),
            'contact_person' => $namaPemesan,
            'phone'          => $noWa,
            'email'          => $email,
            'city'           => $kota,
            'address'        => '-',
        ]);
    }

    /**
     * Build canonical digit-only Indonesian phone variants (08xx <-> 628xx) for duplicate matching.
     *
     * @return array<int, string>
     */
    private function normalizePhoneCandidates(string $rawPhone): array
    {
        $digits = preg_replace('/[^0-9]/', '', trim($rawPhone)) ?? '';
        if ($digits === '') {
            return [];
        }

        $candidates = [$digits];
        if (str_starts_with($digits, '0') && strlen($digits) >= 8) {
            $candidates[] = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '62') && strlen($digits) >= 9) {
            $candidates[] = '0' . substr($digits, 2);
        }

        return array_values(array_unique($candidates));
    }
}
