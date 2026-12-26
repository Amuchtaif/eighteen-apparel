<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CustomerHistory;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Core\Database;

class PaymentService
{
    public function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ym') . '-';
        $lock = Database::driver() === 'sqlite' ? '' : ' FOR UPDATE';
        $latest = Database::fetch(
            "SELECT invoice_number FROM invoices WHERE invoice_number LIKE ? ORDER BY invoice_number DESC LIMIT 1{$lock}",
            [$prefix . '%']
        );
        $seq = 1;
        if ($latest && !empty($latest['invoice_number'])) {
            $parts = explode('-', (string) $latest['invoice_number']);
            $seq = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public function createInvoiceForOrder(int $orderId): Invoice
    {
        return Database::transaction(function () use ($orderId) {
            $order = Order::findOrFail($orderId);

            $existing = Database::fetch(
                "SELECT * FROM invoices WHERE order_id = ? AND status != 'cancelled' LIMIT 1",
                [$orderId]
            );
            if ($existing) {
                return Invoice::hydrate($existing);
            }

            $invoice = Invoice::create([
                'order_id' => $orderId,
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'total_amount' => $order->grand_total,
                'status' => 'unpaid',
            ]);

            ActivityLog::create([
                'user_id' => auth_id() ?? UserSeederHelper::getFirstAdminId(),
                'module' => 'Finance',
                'action' => 'Invoice Created',
                'description' => "Invoice {$invoice->invoice_number} created for order {$order->kode_order}.",
                'ip_address' => request()->ip(),
            ]);

            return $invoice;
        });
    }

    public function recordPayment(int $invoiceId, array $data): Payment
    {
        return Database::transaction(function () use ($invoiceId, $data) {
            $invoice = Invoice::findOrFail($invoiceId);
            $order = $invoice->order;

            $payment = Payment::create([
                'invoice_id' => $invoiceId,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'proof_file' => $data['proof_file'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $totalPaid = $invoice->totalPaid();
            $newStatus = 'unpaid';
            if ((float) $invoice->total_amount > 0 && $totalPaid >= (float) $invoice->total_amount) {
                $newStatus = 'paid';
            } elseif ($totalPaid > 0) {
                $newStatus = 'partially_paid';
            }

            $invoice->update(['status' => $newStatus]);

            if ($order) {
                $sisa = max(0.00, (float) $order->total_tagihan - $totalPaid);
                $orderPayStatus = $totalPaid <= 0
                    ? 'Belum DP'
                    : (((float) $order->total_tagihan > 0 && $sisa <= 0) ? 'Lunas' : 'DP');
                $order->update([
                    'sisa_tagihan' => $sisa,
                    'status_pembayaran' => $orderPayStatus,
                ]);
            }

            $userId = auth_id() ?? UserSeederHelper::getFirstAdminId();

            if ($order) {
                CustomerHistory::create([
                    'customer_id' => $order->customer_id,
                    'user_id' => $userId,
                    'activity' => 'Payment Recorded',
                    'notes' => "Payment amount: {$payment->amount} for Invoice {$invoice->invoice_number}. Status is now: {$newStatus}",
                ]);
            }

            ActivityLog::create([
                'user_id' => $userId,
                'module' => 'Finance',
                'action' => 'Payment Recorded',
                'description' => "Payment recorded for Invoice {$invoice->invoice_number}, amount {$payment->amount}",
                'ip_address' => request()->ip(),
            ]);

            return $payment;
        });
    }
}
