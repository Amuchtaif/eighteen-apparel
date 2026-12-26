<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\AuditLogService;
use App\Services\PaymentService;
use App\Services\RbacService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class PaymentController extends Controller
{
    private function requirePermission(Request $request, string $permission): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::can($user, $permission)) {
            $msg = "Akses ditolak: Anda tidak memiliki izin ({$permission}).";
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function toCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    public function index(Request $request): void
    {
        $this->requirePermission($request, 'payments.view');

        $search = trim((string) $request->input('search', ''));
        $where = '1=1';
        $params = [];

        if ($search !== '') {
            $like = "%{$search}%";
            $where = '(p.reference_number LIKE ? OR i.invoice_number LIKE ? OR c.company_name LIKE ?)';
            $params = [$like, $like, $like];
        }

        $payments = Payment::paginateQuery(
            'SELECT p.*',
            'FROM payments p LEFT JOIN invoices i ON i.id = p.invoice_id LEFT JOIN orders o ON o.id = i.order_id LEFT JOIN customers c ON c.id = o.customer_id',
            $where,
            $params,
            'ORDER BY p.created_at DESC, p.id DESC',
            10
        );

        view('payments.index', compact('payments', 'search'));
    }

    public function create(Request $request): void
    {
        $this->requirePermission($request, 'payments.create');

        $invoices = Invoice::hydrateMany(Database::fetchAll(
            "SELECT * FROM invoices WHERE status IN ('unpaid', 'partially_paid') ORDER BY invoice_number DESC"
        ));
        foreach ($invoices as $inv) {
            $ord = $inv->order();
            if ($ord) {
                $ord->setRelation('customer', $ord->customer());
            }
            $inv->setRelation('order', $ord);
            $inv->setRelation('payments', $inv->payments());
        }

        $selectedInvoiceId = $request->input('invoice_id');
        $suggestedAmount = 0.0;

        if ($selectedInvoiceId) {
            $invoice = Invoice::find($selectedInvoiceId);
            if ($invoice) {
                $totalCents = $this->toCents((float) $invoice->total_amount);
                $paidCents = $this->toCents($invoice->totalPaid());
                $suggestedAmount = max(0.0, round(($totalCents - $paidCents) / 100, 2));
            }
        }

        if ($request->expectsJson()) {
            Response::json([
                'invoices' => $invoices,
                'selected_invoice_id' => $selectedInvoiceId,
                'suggested_amount' => $suggestedAmount,
            ]);
        }

        view('payments.create', compact('invoices', 'selectedInvoiceId', 'suggestedAmount'));
    }

    public function store(Request $request): void
    {
        $this->requirePermission($request, 'payments.create');

        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string|in:cash,bank_transfer,qris,e_wallet,ewallet',
            'reference_number' => 'nullable|string|max:255',
            'proof_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'notes' => 'nullable|string|max:1000',
        ]);

        $uploadedProofPath = null;

        try {
            // Strictly whitelist validated fields; ignore any client-supplied status/sisa_tagihan
            $amount = round((float) $validated['amount'], 2);
            if ($this->toCents($amount) <= 0) {
                throw new Exception('Jumlah pembayaran harus lebih besar dari 0.');
            }

            $method = (string) $validated['payment_method'];
            if ($method === 'ewallet') {
                $method = 'e_wallet';
            }

            $data = [
                'payment_date' => $validated['payment_date'],
                'amount' => $amount,
                'payment_method' => $method,
                'reference_number' => $validated['reference_number'] !== null ? trim((string) $validated['reference_number']) : null,
                'notes' => $validated['notes'] !== null ? trim((string) $validated['notes']) : null,
            ];

            if ($request->hasFile('proof_file')) {
                $file = $request->file('proof_file');
                if ($file && $file->isValid()) {
                    $uploadedProofPath = $file->store('payments');
                    $data['proof_file'] = $uploadedProofPath;
                }
            }

            $invoiceId = (int) $validated['invoice_id'];

            $result = Database::transaction(function () use ($invoiceId, $data, $amount) {
                $lockSql = Database::driver() === 'sqlite' ? '' : ' FOR UPDATE';
                $invoiceRow = Database::fetch("SELECT * FROM invoices WHERE id = ? LIMIT 1{$lockSql}", [$invoiceId]);
                if (!$invoiceRow) {
                    throw new Exception('Faktur tidak ditemukan.');
                }

                if (($invoiceRow['status'] ?? '') === 'cancelled') {
                    throw new Exception('Faktur yang dibatalkan tidak dapat menerima pembayaran.');
                }

                $invoiceTotal = round((float) $invoiceRow['total_amount'], 2);
                $invoiceTotalCents = $this->toCents($invoiceTotal);

                $paidBefore = round((float) Database::fetchColumn(
                    'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?',
                    [$invoiceId]
                ), 2);
                $paidBeforeCents = $this->toCents($paidBefore);
                $remainingBeforeCents = max(0, $invoiceTotalCents - $paidBeforeCents);

                if ($invoiceTotalCents > 0 && $remainingBeforeCents <= 0) {
                    throw new Exception('Faktur ini sudah lunas dan tidak memerlukan pembayaran tambahan.');
                }

                $amountCents = $this->toCents($amount);
                if ($invoiceTotalCents > 0 && $amountCents > $remainingBeforeCents) {
                    $sisaFmt = number_format($remainingBeforeCents / 100, 0, ',', '.');
                    throw new Exception("Jumlah pembayaran melebihi sisa tagihan faktur (maksimal Rp {$sisaFmt}).");
                }

                $orderId = !empty($invoiceRow['order_id']) ? (int) $invoiceRow['order_id'] : null;
                $orderBefore = null;
                if ($orderId !== null) {
                    $orderBefore = Database::fetch(
                        "SELECT id, kode_order, total_tagihan, sisa_tagihan, status_pembayaran FROM orders WHERE id = ? AND deleted_at IS NULL LIMIT 1{$lockSql}",
                        [$orderId]
                    );
                }

                $before = [
                    'invoice_id' => $invoiceId,
                    'invoice_number' => (string) ($invoiceRow['invoice_number'] ?? ''),
                    'invoice_status' => (string) ($invoiceRow['status'] ?? 'unpaid'),
                    'invoice_total_amount' => $invoiceTotal,
                    'invoice_total_paid' => $paidBefore,
                    'order_id' => $orderId,
                    'order_total_tagihan' => $orderBefore ? round((float) $orderBefore['total_tagihan'], 2) : null,
                    'order_sisa_tagihan' => $orderBefore ? round((float) $orderBefore['sisa_tagihan'], 2) : null,
                    'order_status_pembayaran' => $orderBefore ? (string) $orderBefore['status_pembayaran'] : null,
                ];

                // Persist payment record & standard activity/customer histories
                $payment = (new PaymentService())->recordPayment($invoiceId, $data);

                // Strictly recalculate invoice status from validated DB payment sums
                $invoicePaidAfter = round((float) Database::fetchColumn(
                    'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?',
                    [$invoiceId]
                ), 2);
                $invoicePaidAfterCents = $this->toCents($invoicePaidAfter);

                if ($invoiceTotalCents > 0 && $invoicePaidAfterCents >= $invoiceTotalCents) {
                    $recalcInvoiceStatus = 'paid';
                } elseif ($invoicePaidAfterCents > 0) {
                    $recalcInvoiceStatus = 'partially_paid';
                } else {
                    $recalcInvoiceStatus = 'unpaid';
                }

                $now = date('Y-m-d H:i:s');
                Database::query(
                    'UPDATE invoices SET status = ?, updated_at = ? WHERE id = ?',
                    [$recalcInvoiceStatus, $now, $invoiceId]
                );

                // Strictly recalculate order sisa_tagihan & status_pembayaran from all validated non-cancelled invoice payments
                $recalcOrderSisa = null;
                $recalcOrderPayStatus = null;
                $orderTotalPaid = null;

                if ($orderBefore !== null) {
                    $orderTotal = round((float) $orderBefore['total_tagihan'], 2);
                    $orderTotalCents = $this->toCents($orderTotal);

                    $orderTotalPaid = round((float) Database::fetchColumn(
                        "SELECT COALESCE(SUM(p.amount), 0)
                         FROM payments p
                         JOIN invoices i ON i.id = p.invoice_id
                         WHERE i.order_id = ? AND i.status != 'cancelled'",
                        [$orderId]
                    ), 2);
                    $orderPaidCents = $this->toCents($orderTotalPaid);

                    $recalcOrderSisa = max(0.00, round(($orderTotalCents - $orderPaidCents) / 100, 2));
                    if ($orderPaidCents <= 0) {
                        $recalcOrderPayStatus = 'Belum DP';
                    } elseif ($orderTotalCents > 0 && $orderPaidCents >= $orderTotalCents) {
                        $recalcOrderPayStatus = 'Lunas';
                    } else {
                        $recalcOrderPayStatus = 'DP';
                    }

                    Database::query(
                        'UPDATE orders SET dp = ?, sisa_tagihan = ?, status_pembayaran = ?, updated_at = ? WHERE id = ?',
                        [
                            number_format($orderTotalPaid, 2, '.', ''),
                            number_format($recalcOrderSisa, 2, '.', ''),
                            $recalcOrderPayStatus,
                            $now,
                            $orderId,
                        ]
                    );
                }

                $after = [
                    'payment_id' => (int) $payment->id,
                    'invoice_id' => $invoiceId,
                    'invoice_number' => (string) ($invoiceRow['invoice_number'] ?? ''),
                    'payment_amount' => $amount,
                    'payment_method' => $data['payment_method'],
                    'payment_date' => $data['payment_date'],
                    'reference_number' => $data['reference_number'],
                    'invoice_status' => $recalcInvoiceStatus,
                    'invoice_total_paid' => $invoicePaidAfter,
                    'order_id' => $orderId,
                    'order_total_paid' => $orderTotalPaid,
                    'order_sisa_tagihan' => $recalcOrderSisa,
                    'order_status_pembayaran' => $recalcOrderPayStatus,
                ];

                AuditLogService::record(
                    'payment.recorded',
                    'payment',
                    $payment->id,
                    $before,
                    $after,
                    $data['notes']
                );

                return [
                    'payment' => $payment,
                    'summary' => [
                        'invoice_status' => $recalcInvoiceStatus,
                        'invoice_total_paid' => $invoicePaidAfter,
                        'order_sisa_tagihan' => $recalcOrderSisa,
                        'order_status_pembayaran' => $recalcOrderPayStatus,
                    ],
                ];
            });

            if ($request->expectsJson()) {
                Response::json([
                    'success' => true,
                    'message' => 'Pembayaran berhasil dicatat.',
                    'data' => $result['payment'],
                    'financial_summary' => $result['summary'],
                ], 201);
            }

            redirect_route('payments.index', [], ['success' => 'Pembayaran berhasil dicatat.']);
        } catch (Exception $e) {
            if ($uploadedProofPath !== null) {
                $fullPath = BASE_PATH . '/storage/app/public/' . ltrim($uploadedProofPath, '/');
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }
}
