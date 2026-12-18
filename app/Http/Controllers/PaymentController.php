<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class PaymentController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = '1=1';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where = '(p.reference_number LIKE ? OR i.invoice_number LIKE ? OR c.company_name LIKE ?)';
            $params = [$like, $like, $like];
        }

        $payments = Payment::paginateQuery(
            'SELECT p.*',
            'FROM payments p LEFT JOIN invoices i ON i.id = p.invoice_id LEFT JOIN orders o ON o.id = i.order_id LEFT JOIN customers c ON c.id = o.customer_id',
            $where,
            $params,
            'ORDER BY p.created_at DESC',
            10
        );

        view('payments.index', compact('payments', 'search'));
    }

    public function create(Request $request): void
    {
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
        $suggestedAmount = 0;

        if ($selectedInvoiceId) {
            $invoice = Invoice::find($selectedInvoiceId);
            if ($invoice) {
                $suggestedAmount = max(0, (float) $invoice->total_amount - $invoice->totalPaid());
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
        $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string|in:cash,bank_transfer,ewallet',
            'reference_number' => 'nullable|string|max:255',
            'proof_file' => 'nullable|file|image|max:2048',
            'notes' => 'nullable|string',
        ]);

        try {
            $data = $request->only(['payment_date', 'amount', 'payment_method', 'reference_number', 'notes']);

            if ($request->hasFile('proof_file')) {
                $file = $request->file('proof_file');
                if ($file && $file->isValid()) {
                    $data['proof_file'] = $file->store('payments');
                }
            }

            $payment = (new PaymentService())->recordPayment((int) $request->input('invoice_id'), $data);

            if ($request->expectsJson()) {
                Response::json([
                    'success' => true,
                    'message' => 'Pembayaran berhasil dicatat.',
                    'data' => $payment,
                ], 201);
            }

            redirect_route('payments.index', [], ['success' => 'Pembayaran berhasil dicatat.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }
}
