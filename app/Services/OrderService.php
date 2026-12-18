<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerHistory;
use App\Models\DesignFile;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPlayer;
use App\Models\OrderProductionStage;
use App\Models\Payment;
use App\Models\ProductionLog;
use App\Models\ProductionStage;
use Core\Database;
use InvalidArgumentException;

class OrderService
{
    public const VALID_PAYMENT_METHODS = ['bank_transfer', 'cash', 'qris', 'e_wallet'];

    public function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ym') . '-';
        $lock = Database::driver() === 'sqlite' ? '' : ' FOR UPDATE';
        $latest = Database::fetch(
            "SELECT kode_order FROM orders WHERE kode_order LIKE ? ORDER BY kode_order DESC LIMIT 1{$lock}",
            [$prefix . '%']
        );
        $seq = 1;
        if ($latest && !empty($latest['kode_order'])) {
            $parts = explode('-', (string) $latest['kode_order']);
            $seq = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Build immutable customer snapshot array from Customer model.
     */
    public function buildCustomerSnapshot(Customer $customer): array
    {
        return [
            'id'             => (int) $customer->id,
            'company_name'   => (string) ($customer->company_name ?? ''),
            'contact_person' => (string) ($customer->contact_person ?? ''),
            'phone'          => (string) ($customer->phone ?? ''),
            'email'          => (string) ($customer->email ?? ''),
            'address'        => (string) ($customer->address ?? ''),
            'city'           => (string) ($customer->city ?? ''),
        ];
    }

    /**
     * Create manual admin order with validated multi-item Silver/Gold pricing snapshots,
     * sizes breakdown, customer snapshot, initial DP payment, and 9-stage production workflow.
     */
    public function createOrderWithItems(
        array $orderData,
        array $itemsInput,
        ?array $initialPayment = null,
        ?int $actorId = null
    ): Order {
        return Database::transaction(function () use ($orderData, $itemsInput, $initialPayment, $actorId) {
            $actorId = $actorId ?? auth_id() ?? UserSeederHelper::getFirstAdminId();

            // 1. Verify customer & capture snapshot
            $customerId = (int) ($orderData['customer_id'] ?? 0);
            $customer = Customer::find($customerId);
            if (!$customer) {
                throw new InvalidArgumentException('Pelanggan tidak ditemukan.');
            }
            $customerSnapshot = $this->buildCustomerSnapshot($customer);

            // 2. Backend recalculation via DB-driven PricingService (NEVER trust frontend totals!)
            $discountAmount = round((float) ($orderData['discount_amount'] ?? 0), 2);
            $additionalFee  = round((float) ($orderData['additional_fee'] ?? 0), 2);

            $pricingService = new PricingService();
            $pricing = $pricingService->calculateOrder($itemsInput, $discountAmount, $additionalFee);

            // 3. Validate initial payment (if provided)
            $dpAmount      = 0.00;
            $paymentMethod = 'bank_transfer';
            $paymentDate   = now()->toDateString();
            $paymentNotes  = null;

            if ($initialPayment !== null && isset($initialPayment['amount']) && (float) $initialPayment['amount'] != 0.0) {
                $dpAmount = round((float) $initialPayment['amount'], 2);
                if (!is_finite($dpAmount) || $dpAmount < 0) {
                    throw new InvalidArgumentException('Nominal DP / pembayaran awal tidak boleh negatif.');
                }
                if ($dpAmount > $pricing['total_tagihan']) {
                    throw new InvalidArgumentException(
                        'Nominal DP / pembayaran awal tidak boleh melebihi total tagihan pesanan.'
                    );
                }

                $rawMethod = trim((string) ($initialPayment['payment_method'] ?? 'bank_transfer'));
                if ($rawMethod === '') {
                    $rawMethod = 'bank_transfer';
                }
                if (!in_array($rawMethod, self::VALID_PAYMENT_METHODS, true)) {
                    throw new InvalidArgumentException("Metode pembayaran '{$rawMethod}' tidak valid.");
                }
                $paymentMethod = $rawMethod;

                $rawDate = trim((string) ($initialPayment['payment_date'] ?? ''));
                if ($rawDate !== '') {
                    if (strtotime($rawDate) === false) {
                        throw new InvalidArgumentException('Tanggal pembayaran tidak valid.');
                    }
                    $paymentDate = date('Y-m-d', strtotime($rawDate));
                }

                $rawNotes = trim((string) ($initialPayment['notes'] ?? ''));
                $paymentNotes = $rawNotes !== '' ? $rawNotes : 'Pembayaran Uang Muka (DP)';
            }

            // 4. Resolve legacy compatibility fields (package_id, bahan summary, jenis_apparel)
            $firstItem = $pricing['items'][0];
            $legacyPackageId = $this->resolveLegacyPackageId((string) $firstItem['package_name'], (string) $firstItem['package_code']);
            $materialSummary = $this->buildMaterialSummary($pricing['items']);

            $jenisApparel = trim((string) ($orderData['jenis_apparel'] ?? ''));
            if ($jenisApparel === '') {
                $uniquePkgNames = array_values(array_unique(array_map(fn($i) => $i['package_name'], $pricing['items'])));
                $jenisApparel = 'Custom Apparel (' . implode(' + ', $uniquePkgNames) . ')';
            }

            $tanggalMasuk = !empty($orderData['tanggal_masuk'])
                ? date('Y-m-d', strtotime((string) $orderData['tanggal_masuk']))
                : now()->toDateString();
            $deadline = !empty($orderData['deadline'])
                ? date('Y-m-d', strtotime((string) $orderData['deadline']))
                : now()->addDays(14)->toDateString();

            if (strtotime($deadline) < strtotime($tanggalMasuk)) {
                throw new InvalidArgumentException('Tanggal deadline harus sama atau setelah tanggal masuk.');
            }

            // 5. Create order header (financial payment status starts neutral and is computed from validated payments)
            $order = Order::create([
                'kode_order'        => $this->generateOrderNumber(),
                'customer_id'       => $customer->id,
                'customer_snapshot' => $customerSnapshot,
                'nama_team'         => isset($orderData['nama_team']) && trim((string) $orderData['nama_team']) !== ''
                    ? trim((string) $orderData['nama_team'])
                    : null,
                'bahan'             => $materialSummary,
                'jenis_apparel'     => mb_substr($jenisApparel, 0, 255),
                'tanggal_masuk'     => $tanggalMasuk,
                'deadline'          => $deadline,
                'package_id'        => $legacyPackageId,
                'qty_esti'          => (int) $pricing['total_qty'],
                'qty_tink'          => 0,
                'subtotal_items'    => $pricing['subtotal_items'],
                'discount_amount'   => $pricing['discount_amount'],
                'additional_fee'    => $pricing['additional_fee'],
                'total_tagihan'     => $pricing['total_tagihan'],
                'dp'                => 0.00,
                'sisa_tagihan'      => $pricing['total_tagihan'],
                'status_pembayaran' => 'Belum DP',
                'status_produksi'   => 'Desain',
                'catatan'           => isset($orderData['catatan']) && trim((string) $orderData['catatan']) !== ''
                    ? trim((string) $orderData['catatan'])
                    : null,
                'source'            => $orderData['source'] ?? 'Backoffice',
                'created_by'        => $actorId,
                'updated_by'        => $actorId,
            ]);

            // 6. Persist immutable order_items & order_item_sizes snapshots
            $now = date('Y-m-d H:i:s');
            foreach ($pricing['items'] as $item) {
                $orderItem = OrderItem::create([
                    'order_id'           => $order->id,
                    'product_package_id' => $item['product_package_id'],
                    'package_code'       => $item['package_code'],
                    'package_name'       => $item['package_name'],
                    'print_type'         => $item['print_type'],
                    'material_type'      => $item['material_type'],
                    'material_name'      => $item['material_name'],
                    'logo_type'          => $item['logo_type'],
                    'collar_type'        => $item['collar_type'],
                    'has_button'         => $item['has_button'],
                    'quantity'           => (int) $item['quantity'],
                    'base_price'         => $item['base_price'],
                    'material_fee'       => $item['material_fee'],
                    'logo_fee'           => $item['logo_fee'],
                    'collar_fee'         => $item['collar_fee'],
                    'button_fee'         => $item['button_fee'],
                    'unit_price'         => $item['unit_price'],
                    'subtotal'           => $item['subtotal'],
                    'spec_notes'         => $item['spec_notes'],
                ]);

                foreach ($item['sizes'] as $sizeRow) {
                    Database::query(
                        'INSERT INTO order_item_sizes (order_item_id, size_label, quantity, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?)',
                        [$orderItem->id, $sizeRow['size_label'], (int) $sizeRow['quantity'], $now, $now]
                    );
                }
            }

            // 7. Create invoice & record validated initial payment (if dp > 0), then compute payment status strictly from DB payments
            $invoice = (new PaymentService())->createInvoiceForOrder((int) $order->id);
            $invoice->update(['total_amount' => $pricing['total_tagihan']]);

            if ($dpAmount > 0) {
                Payment::create([
                    'invoice_id'       => $invoice->id,
                    'payment_date'     => $paymentDate,
                    'amount'           => $dpAmount,
                    'payment_method'   => $paymentMethod,
                    'reference_number' => 'DP-' . $order->kode_order,
                    'notes'            => $paymentNotes,
                ]);
            }

            $this->recalculatePaymentStatus($order);

            // 8. Initialize 9-stage production workflow (stage 1 disetujui, stage 2 desain unlocked/menunggu, 3..9 menunggu)
            $this->initializeProductionStages($order, $actorId);

            // 9. Customer timeline & immutable audit log
            CustomerHistory::create([
                'customer_id' => $order->customer_id,
                'user_id'     => $actorId,
                'activity'    => 'Order Created Manual',
                'notes'       => "Nomor pesanan: {$order->kode_order} ({$pricing['total_qty']} pcs, total Rp "
                    . number_format($pricing['total_tagihan'], 0, ',', '.') . ')',
            ]);

            AuditLogService::record(
                'order.created',
                'order',
                $order->id,
                null,
                [
                    'kode_order'        => $order->kode_order,
                    'customer_id'       => (int) $order->customer_id,
                    'customer_snapshot' => $customerSnapshot,
                    'total_qty'         => (int) $pricing['total_qty'],
                    'subtotal_items'    => $pricing['subtotal_items'],
                    'discount_amount'   => $pricing['discount_amount'],
                    'additional_fee'    => $pricing['additional_fee'],
                    'total_tagihan'     => $pricing['total_tagihan'],
                    'initial_payment'   => $dpAmount,
                    'payment_method'    => $dpAmount > 0 ? $paymentMethod : null,
                    'sisa_tagihan'      => (float) $order->sisa_tagihan,
                    'status_pembayaran' => (string) $order->status_pembayaran,
                    'items_count'       => count($pricing['items']),
                    'items'             => $pricing['items'],
                ],
                null,
                $actorId
            );

            return Order::find((int) $order->id) ?? $order;
        });
    }

    /**
     * Legacy single-order creation (retained for backward compatibility & CustomOrderController).
     */
    public function createOrder(array $data): Order
    {
        return Database::transaction(function () use ($data) {
            $creatorId = isset($data['created_by']) ? (int) $data['created_by'] : (auth_id() ?? UserSeederHelper::getFirstAdminId());

            $data['kode_order'] = $this->generateOrderNumber();
            $data['status_produksi'] = $data['status_produksi'] ?? 'Desain';
            $data['created_by'] = $creatorId;
            $data['updated_by'] = $data['updated_by'] ?? $creatorId;

            if (empty($data['customer_snapshot']) && !empty($data['customer_id'])) {
                $customer = Customer::find((int) $data['customer_id']);
                if ($customer) {
                    $data['customer_snapshot'] = $this->buildCustomerSnapshot($customer);
                }
            }

            if (!isset($data['subtotal_items']) && isset($data['total_tagihan'])) {
                $data['subtotal_items'] = round((float) $data['total_tagihan'], 2);
            }

            $order = Order::create($data);

            $this->syncInvoiceAndPayment($order);

            $this->initializeProductionStages($order, $creatorId);

            CustomerHistory::create([
                'customer_id' => $order->customer_id,
                'user_id'     => $creatorId,
                'activity'    => 'Order Created Direct',
                'notes'       => "Nomor pesanan: {$order->kode_order}",
            ]);

            AuditLogService::record(
                'order.created',
                'order',
                $order->id,
                null,
                [
                    'kode_order'        => $order->kode_order,
                    'customer_id'       => (int) $order->customer_id,
                    'qty_esti'          => (int) $order->qty_esti,
                    'total_tagihan'     => (float) $order->total_tagihan,
                    'dp'                => (float) $order->dp,
                    'sisa_tagihan'      => (float) $order->sisa_tagihan,
                    'status_pembayaran' => (string) $order->status_pembayaran,
                    'source'            => (string) ($order->source ?? 'Backoffice'),
                ],
                null,
                $creatorId
            );

            return Order::find((int) $order->id) ?? $order;
        });
    }

    /**
     * Initialize all 9 active production workflow stages for an order.
     * Stage 1 (input_pesanan) is immediately approved & logged in production_stage_histories;
     * Stage 2 (desain) is unlocked (menunggu); Stages 3..9 are queued (menunggu).
     */
    public function initializeProductionStages(Order $order, ?int $actorId = null): void
    {
        $existingCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM order_production_stages WHERE order_id = ?',
            [$order->id]
        );
        if ($existingCount > 0) {
            return;
        }

        $actorId = $actorId ?? auth_id() ?? UserSeederHelper::getFirstAdminId();
        $now = date('Y-m-d H:i:s');

        $stages = Database::fetchAll(
            'SELECT * FROM production_stages WHERE is_active = 1 ORDER BY sequence ASC, id ASC'
        );

        foreach ($stages as $stage) {
            $seq = (int) $stage['sequence'];
            $isFirst = $seq === 1 || (string) ($stage['code'] ?? '') === 'input_pesanan';

            $ops = OrderProductionStage::create([
                'order_id'     => $order->id,
                'stage_id'     => (int) $stage['id'],
                'stage_code'   => (string) ($stage['code'] ?? ('stage_' . $seq)),
                'stage_name'   => (string) $stage['name'],
                'sequence'     => $seq,
                'status'       => $isFirst ? 'disetujui' : 'menunggu',
                'assigned_to'  => $isFirst ? $actorId : null,
                'executed_by'  => $isFirst ? $actorId : null,
                'verified_by'  => $isFirst ? $actorId : null,
                'work_notes'   => $isFirst ? 'Pesanan diinput dan disetujui masuk tahap Desain.' : null,
                'started_at'   => $isFirst ? $now : null,
                'submitted_at' => $isFirst ? $now : null,
                'verified_at'  => $isFirst ? $now : null,
                'version'      => 1,
            ]);

            if ($isFirst) {
                Database::query(
                    'INSERT INTO production_stage_histories
                        (order_id, order_production_stage_id, stage_id, actor_user_id, action, from_status, to_status, notes, evidence_file, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $order->id,
                        $ops->id,
                        (int) $stage['id'],
                        $actorId,
                        'approved',
                        'menunggu',
                        'disetujui',
                        'Input pesanan selesai. Tahap Desain dibuka untuk penugasan.',
                        null,
                        $now,
                    ]
                );

                // Maintain legacy production_logs compatibility for public tracking
                ProductionLog::create([
                    'order_id'     => $order->id,
                    'stage_id'     => (int) $stage['id'],
                    'updated_by'   => $actorId,
                    'notes'        => 'Pesanan dibuat dan dimasukkan ke alur produksi.',
                    'started_at'   => $now,
                    'completed_at' => $now,
                ]);
            }
        }
    }

    /**
     * Recompute order paid total, remaining balance, payment status, and all non-cancelled invoice statuses
     * strictly from validated payment records in the database.
     */
    public function recalculatePaymentStatus(Order $order): void
    {
        Database::transaction(function () use ($order) {
            $freshOrderRow = Database::fetch(
                'SELECT id, total_tagihan FROM orders WHERE id = ? LIMIT 1',
                [$order->id]
            );
            if (!$freshOrderRow) {
                return;
            }

            $totalTagihan = round((float) $freshOrderRow['total_tagihan'], 2);

            $invoiceRows = Database::fetchAll(
                "SELECT * FROM invoices WHERE order_id = ? AND status != 'cancelled' ORDER BY id ASC",
                [$order->id]
            );

            foreach ($invoiceRows as $invRow) {
                $invoice = Invoice::hydrate($invRow);
                $invPaid = round($invoice->totalPaid(), 2);
                $invTotal = round((float) $invoice->total_amount, 2);

                $invStatus = 'unpaid';
                if ($invTotal > 0 && $invPaid >= $invTotal) {
                    $invStatus = 'paid';
                } elseif ($invPaid > 0) {
                    $invStatus = 'partially_paid';
                }

                if ($invoice->status !== $invStatus) {
                    $invoice->update(['status' => $invStatus]);
                }
            }

            $totalPaidRaw = Database::fetchColumn(
                "SELECT COALESCE(SUM(p.amount), 0)
                 FROM payments p
                 INNER JOIN invoices i ON i.id = p.invoice_id
                 WHERE i.order_id = ? AND i.status != 'cancelled'",
                [$order->id]
            );
            $totalPaid = round((float) $totalPaidRaw, 2);
            $sisa = max(0.00, round($totalTagihan - $totalPaid, 2));

            if ($totalPaid <= 0) {
                $statusPembayaran = 'Belum DP';
            } elseif ($totalTagihan > 0 && $sisa <= 0) {
                $statusPembayaran = 'Lunas';
            } else {
                $statusPembayaran = 'DP';
            }

            $order->update([
                'dp'                => $totalPaid,
                'sisa_tagihan'      => $sisa,
                'status_pembayaran' => $statusPembayaran,
            ]);
        });
    }

    public function uploadDesignFile(Order $order, string $filePath, string $fileName, ?string $notes = null): DesignFile
    {
        return Database::transaction(function () use ($order, $filePath, $fileName, $notes) {
            $uploaderId = auth_id() ?? UserSeederHelper::getFirstAdminId();

            $latestRow = Database::fetch(
                'SELECT * FROM design_files WHERE order_id = ? ORDER BY created_at DESC, id DESC LIMIT 1',
                [$order->id]
            );
            $nextVersion = 'v1';
            if ($latestRow) {
                $versionNum = (int) str_replace('v', '', (string) $latestRow['version']);
                $nextVersion = 'v' . ($versionNum + 1);
            }

            return DesignFile::create([
                'order_id'    => $order->id,
                'file_name'   => $fileName,
                'file_path'   => $filePath,
                'version'     => $nextVersion,
                'notes'       => $notes,
                'uploaded_by' => $uploaderId,
            ]);
        });
    }

    public function updatePlayerList(int $orderId, array $players): void
    {
        Database::transaction(function () use ($orderId, $players) {
            Order::findOrFail($orderId);
            Database::query('DELETE FROM order_players WHERE order_id = ?', [$orderId]);

            foreach ($players as $player) {
                OrderPlayer::create([
                    'order_id'      => $orderId,
                    'player_name'   => $player['player_name'],
                    'player_number' => $player['player_number'] ?? null,
                    'size'          => $player['size'],
                    'notes'         => $player['notes'] ?? null,
                ]);
            }
        });
    }

    public function syncInvoiceAndPayment(Order $order, ?array $paymentMeta = null): void
    {
        Database::transaction(function () use ($order, $paymentMeta) {
            $invRow = Database::fetch(
                "SELECT * FROM invoices WHERE order_id = ? AND status != 'cancelled' LIMIT 1",
                [$order->id]
            );
            if (!$invRow) {
                $invoice = (new PaymentService())->createInvoiceForOrder((int) $order->id);
            } else {
                $invoice = Invoice::hydrate($invRow);
                $invoice->update(['total_amount' => round((float) $order->total_tagihan, 2)]);
            }

            $dpAmount = round((float) $order->dp, 2);
            if ($dpAmount > 0) {
                $dpRow = Database::fetch(
                    "SELECT * FROM payments WHERE invoice_id = ? AND reference_number LIKE 'DP-%' LIMIT 1",
                    [$invoice->id]
                );
                $method = $paymentMeta['payment_method'] ?? ($dpRow['payment_method'] ?? 'bank_transfer');
                if (!in_array($method, self::VALID_PAYMENT_METHODS, true)) {
                    $method = 'bank_transfer';
                }
                $payDate = $paymentMeta['payment_date'] ?? ($dpRow['payment_date'] ?? now()->toDateString());
                $notes   = $paymentMeta['notes'] ?? ($dpRow['notes'] ?? 'Pembayaran Uang Muka (DP)');

                if ($dpRow) {
                    // Only adjust DP row amount if no other non-DP payments exist; otherwise avoid overwriting multi-payment total
                    $otherPaymentsTotal = (float) Database::fetchColumn(
                        "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ? AND id != ?",
                        [$invoice->id, $dpRow['id']]
                    );
                    if ($otherPaymentsTotal <= 0) {
                        Payment::hydrate($dpRow)->update([
                            'amount'         => $dpAmount,
                            'payment_method' => $method,
                            'payment_date'   => $payDate,
                            'notes'          => $notes,
                        ]);
                    }
                } else {
                    Payment::create([
                        'invoice_id'       => $invoice->id,
                        'payment_date'     => $payDate,
                        'amount'           => $dpAmount,
                        'payment_method'   => $method,
                        'reference_number' => 'DP-' . $order->kode_order,
                        'notes'            => $notes,
                    ]);
                }
            } else {
                $otherPaymentsCount = (int) Database::fetchColumn(
                    "SELECT COUNT(*) FROM payments WHERE invoice_id = ? AND (reference_number IS NULL OR reference_number NOT LIKE 'DP-%')",
                    [$invoice->id]
                );
                if ($otherPaymentsCount === 0) {
                    Database::query(
                        "DELETE FROM payments WHERE invoice_id = ? AND reference_number LIKE 'DP-%'",
                        [$invoice->id]
                    );
                }
            }

            $this->recalculatePaymentStatus($order);
        });
    }

    private function resolveLegacyPackageId(string $packageName, string $packageCode): ?int
    {
        $row = Database::fetch('SELECT id FROM packages WHERE name = ? LIMIT 1', [$packageName]);
        if ($row) {
            return (int) $row['id'];
        }
        $row = Database::fetch('SELECT id FROM packages WHERE LOWER(name) LIKE ? LIMIT 1', ['%' . strtolower($packageCode) . '%']);
        if ($row) {
            return (int) $row['id'];
        }
        $row = Database::fetch('SELECT id FROM packages WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        return $row ? (int) $row['id'] : null;
    }

    private function buildMaterialSummary(array $calculatedItems): string
    {
        $parts = [];
        foreach ($calculatedItems as $item) {
            $label = $item['material_name'] . ' (Tipe ' . $item['material_type'] . ')';
            if (!in_array($label, $parts, true)) {
                $parts[] = $label;
            }
        }
        $summary = implode(', ', $parts);
        return mb_strlen($summary) > 255 ? mb_substr($summary, 0, 252) . '...' : $summary;
    }
}
