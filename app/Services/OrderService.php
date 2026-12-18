<?php

namespace App\Services;

use App\Models\CustomerHistory;
use App\Models\DesignFile;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderPlayer;
use App\Models\Payment;
use App\Models\ProductionLog;
use App\Models\ProductionStage;
use Core\Database;

class OrderService
{
    public function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ym') . '-';
        $latest = Database::fetch(
            'SELECT kode_order FROM orders WHERE kode_order LIKE ? ORDER BY kode_order DESC LIMIT 1',
            [$prefix . '%']
        );
        $seq = 1;
        if ($latest && !empty($latest['kode_order'])) {
            $parts = explode('-', (string) $latest['kode_order']);
            $seq = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function createOrder(array $data): Order
    {
        return Database::transaction(function () use ($data) {
            $data['kode_order'] = $this->generateOrderNumber();
            $data['status_produksi'] = $data['status_produksi'] ?? 'Antrian';

            $order = Order::create($data);

            $this->syncInvoiceAndPayment($order);

            $creatorId = auth_id() ?? UserSeederHelper::getFirstAdminId();

            $antrianStage = ProductionStage::firstWhere('name', 'Antrian');
            if ($antrianStage) {
                ProductionLog::create([
                    'order_id' => $order->id,
                    'stage_id' => $antrianStage->id,
                    'updated_by' => $creatorId,
                    'notes' => 'Pesanan dimasukkan ke antrean produksi.',
                    'started_at' => now()->toDateTimeString(),
                ]);
            }

            CustomerHistory::create([
                'customer_id' => $order->customer_id,
                'user_id' => $creatorId,
                'activity' => 'Order Created Direct',
                'notes' => "Nomor pesanan: {$order->kode_order}",
            ]);

            return $order;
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
                'order_id' => $order->id,
                'file_name' => $fileName,
                'file_path' => $filePath,
                'version' => $nextVersion,
                'notes' => $notes,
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
                    'order_id' => $orderId,
                    'player_name' => $player['player_name'],
                    'player_number' => $player['player_number'] ?? null,
                    'size' => $player['size'],
                    'notes' => $player['notes'] ?? null,
                ]);
            }
        });
    }

    public function syncInvoiceAndPayment(Order $order): void
    {
        Database::transaction(function () use ($order) {
            $invRow = Database::fetch(
                "SELECT * FROM invoices WHERE order_id = ? AND status != 'cancelled' LIMIT 1",
                [$order->id]
            );
            if (!$invRow) {
                $invoice = (new PaymentService())->createInvoiceForOrder((int) $order->id);
            } else {
                $invoice = Invoice::hydrate($invRow);
                $invoice->update(['total_amount' => $order->total_tagihan]);
            }

            if ((float) $order->dp > 0) {
                $dpRow = Database::fetch(
                    "SELECT * FROM payments WHERE invoice_id = ? AND reference_number LIKE 'DP-%' LIMIT 1",
                    [$invoice->id]
                );
                if ($dpRow) {
                    Payment::hydrate($dpRow)->update(['amount' => $order->dp]);
                } else {
                    Payment::create([
                        'invoice_id' => $invoice->id,
                        'payment_date' => now()->toDateString(),
                        'amount' => $order->dp,
                        'payment_method' => 'bank_transfer',
                        'reference_number' => 'DP-' . $order->kode_order,
                        'notes' => 'Pembayaran Uang Muka (DP)',
                    ]);
                }
            } else {
                Database::query(
                    "DELETE FROM payments WHERE invoice_id = ? AND reference_number LIKE 'DP-%'",
                    [$invoice->id]
                );
            }

            $totalPaid = $invoice->totalPaid();
            $newStatus = 'unpaid';
            if ((float) $invoice->total_amount > 0 && $totalPaid >= (float) $invoice->total_amount) {
                $newStatus = 'paid';
            } elseif ($totalPaid > 0) {
                $newStatus = 'partially_paid';
            }
            $invoice->update(['status' => $newStatus]);
        });
    }
}
