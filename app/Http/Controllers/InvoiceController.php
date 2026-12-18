<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Services\InvoicePdfService;
use App\Services\PaymentService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class InvoiceController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = '1=1';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where = '(i.invoice_number LIKE ? OR c.company_name LIKE ?)';
            $params = [$like, $like];
        }

        $invoices = Invoice::paginateQuery(
            'SELECT i.*',
            'FROM invoices i LEFT JOIN orders o ON o.id = i.order_id LEFT JOIN customers c ON c.id = o.customer_id',
            $where,
            $params,
            'ORDER BY i.invoice_number DESC',
            10
        );

        view('invoices.index', compact('invoices', 'search'));
    }

    public function create(Request $request): void
    {
        $rows = Database::fetchAll(
            "SELECT o.* FROM orders o
             WHERE o.deleted_at IS NULL
               AND o.status_produksi != 'Selesai'
               AND NOT EXISTS (
                   SELECT 1 FROM invoices i WHERE i.order_id = o.id AND i.status != 'cancelled'
               )
             ORDER BY o.kode_order DESC"
        );
        $orders = Order::hydrateMany($rows);
        foreach ($orders as $o) {
            $o->setRelation('customer', $o->customer());
        }

        if ($request->expectsJson()) {
            Response::json(['orders' => $orders]);
        }

        view('invoices.create', compact('orders'));
    }

    public function store(Request $request): void
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        try {
            $invoice = (new PaymentService())->createInvoiceForOrder((int) $request->input('order_id'));

            if ($request->expectsJson()) {
                $ord = $invoice->order();
                if ($ord) {
                    $ord->setRelation('customer', $ord->customer());
                }
                $invoice->setRelation('order', $ord);
                Response::json([
                    'success' => true,
                    'message' => "Faktur {$invoice->invoice_number} berhasil dibuat.",
                    'data' => $invoice,
                ], 201);
            }

            redirect_route('invoices.index', [], ['success' => "Faktur {$invoice->invoice_number} berhasil dibuat."]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function show(Request $request, int|string $id): void
    {
        $invoice = Invoice::findOrFail($id);
        $ord = $invoice->order();
        if ($ord) {
            $ord->setRelation('customer', $ord->customer());
        }
        $invoice->setRelation('order', $ord);
        $invoice->setRelation('payments', $invoice->payments());

        $totalPaid = $invoice->totalPaid();
        $remainingBalance = max(0, (float) $invoice->total_amount - $totalPaid);

        if ($request->expectsJson()) {
            Response::json([
                'invoice' => $invoice,
                'total_paid' => $totalPaid,
                'remaining_balance' => $remainingBalance,
            ]);
        }

        view('invoices.show', compact('invoice', 'totalPaid', 'remainingBalance'));
    }

    public function downloadPdf(Request $request, int|string $id): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAny(['payments.view', 'payments.manage'])) {
            Response::abort(403, 'Anda tidak memiliki izin mengakses faktur PDF.');
        }

        $invoice = Invoice::findOrFail($id);
        $pdfBytes = (new InvoicePdfService())->generate($invoice);
        $isDownload = in_array((string) $request->input('download', '0'), ['1', 'true', 'yes'], true);

        if ($isDownload) {
            AuditLogService::record(
                'invoice.pdf_downloaded',
                'invoice',
                $invoice->id,
                null,
                ['invoice_number' => $invoice->invoice_number],
                null,
                (int) $user->id
            );
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $invoice->invoice_number) . '.pdf';
        $disposition = $isDownload ? 'attachment' : 'inline';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
        header('Content-Length: ' . strlen($pdfBytes));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdfBytes;
        exit;
    }

    public function destroy(Request $request, int|string $id): void
    {
        $invoice = Invoice::findOrFail($id);

        if ($invoice->status === 'paid') {
            $msg = 'Tidak dapat menghapus faktur yang sudah lunas.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        try {
            Database::transaction(function () use ($invoice) {
                Database::query('DELETE FROM payments WHERE invoice_id = ?', [$invoice->id]);
                $invoice->delete();
            });

            if ($request->expectsJson()) {
                Response::json(['success' => true, 'message' => 'Faktur berhasil dihapus.']);
            }

            redirect_route('invoices.index', [], ['success' => 'Faktur berhasil dihapus.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()]);
        }
    }
}
