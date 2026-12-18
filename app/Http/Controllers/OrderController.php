<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Package;
use App\Models\ProductionStage;
use App\Services\OrderService;
use App\Services\ProductionService;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class OrderController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = 'o.deleted_at IS NULL';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where .= ' AND (o.kode_order LIKE ? OR o.nama_team LIKE ? OR c.company_name LIKE ?)';
            $params = [$like, $like, $like];
        }

        $orders = Order::paginateQuery(
            'SELECT o.*',
            'FROM orders o LEFT JOIN customers c ON c.id = o.customer_id',
            $where,
            $params,
            'ORDER BY o.kode_order DESC',
            10
        );

        view('orders.index', compact('orders', 'search'));
    }

    public function create(Request $request): void
    {
        $customers = Customer::all('company_name', 'ASC');
        $packages = Package::hydrateMany(Database::fetchAll('SELECT * FROM packages WHERE is_active = 1 ORDER BY name ASC'));

        if ($request->expectsJson()) {
            Response::json([
                'customers' => $customers,
                'packages' => $packages,
            ]);
        }

        view('orders.create', compact('customers', 'packages'));
    }

    public function store(Request $request): void
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'nama_team' => 'nullable|string|max:255',
            'bahan' => 'nullable|string|max:255',
            'tanggal_masuk' => 'required|date',
            'deadline' => 'required|date|after_or_equal:tanggal_masuk',
            'package_id' => 'required|exists:packages,id',
            'qty_esti' => 'required|integer|min:0',
            'total_tagihan' => 'required|numeric|min:0',
            'dp' => 'required|numeric|min:0',
            'catatan' => 'nullable|string',
        ]);

        try {
            $data = $request->only([
                'customer_id', 'nama_team', 'bahan', 'tanggal_masuk',
                'deadline', 'package_id', 'qty_esti',
                'total_tagihan', 'dp', 'catatan',
            ]);

            $order = (new OrderService())->createOrder($data);

            if ($request->expectsJson()) {
                $order->setRelation('customer', $order->customer());
                $order->setRelation('package', $order->package());
                Response::json([
                    'success' => true,
                    'message' => 'Pesanan berhasil dibuat.',
                    'data' => $order,
                ], 201);
            }

            redirect_route('orders.index', [], ['success' => 'Pesanan berhasil dibuat.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function show(int|string $id): void
    {
        $order = Order::findOrFail($id);
        $productionStages = ProductionStage::all('sequence', 'ASC');
        $sizes = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

        view('orders.show', compact('order', 'productionStages', 'sizes'));
    }

    public function edit(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);
        $customers = Customer::all('company_name', 'ASC');
        $packages = Package::hydrateMany(Database::fetchAll('SELECT * FROM packages WHERE is_active = 1 ORDER BY name ASC'));

        if ($request->expectsJson()) {
            Response::json([
                'order' => $order,
                'customers' => $customers,
                'packages' => $packages,
            ]);
        }

        view('orders.edit', compact('order', 'customers', 'packages'));
    }

    public function update(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'nama_team' => 'nullable|string|max:255',
            'bahan' => 'nullable|string|max:255',
            'tanggal_masuk' => 'required|date',
            'deadline' => 'required|date|after_or_equal:tanggal_masuk',
            'package_id' => 'required|exists:packages,id',
            'qty_esti' => 'required|integer|min:0',
            'total_tagihan' => 'required|numeric|min:0',
            'dp' => 'required|numeric|min:0',
            'catatan' => 'nullable|string',
            'status_produksi' => 'nullable|string|in:Menunggu Review,Antrian,Print,Press,Pola,Jahit,Finish,Siap Kirim,Selesai',
        ]);

        try {
            $data = $request->only([
                'customer_id', 'nama_team', 'bahan', 'tanggal_masuk',
                'deadline', 'package_id', 'qty_esti',
                'total_tagihan', 'dp', 'catatan',
            ]);

            if ($request->filled('status_produksi')) {
                $data['status_produksi'] = $request->input('status_produksi');
            }

            Database::transaction(function () use ($order, $data) {
                $order->update($data);
                (new OrderService())->syncInvoiceAndPayment($order);
            });

            if ($request->expectsJson()) {
                $order->setRelation('customer', $order->customer());
                $order->setRelation('package', $order->package());
                Response::json([
                    'success' => true,
                    'message' => 'Pesanan berhasil diperbarui.',
                    'data' => $order,
                ]);
            }

            redirect_route('orders.index', [], ['success' => 'Pesanan berhasil diperbarui.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function destroy(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);

        if ($order->status_produksi === 'Selesai') {
            $msg = 'Tidak dapat menghapus pesanan yang sudah selesai.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        Database::transaction(function () use ($order) {
            Database::query('DELETE FROM order_players WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM design_files WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM production_logs WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM order_attachments WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM payments WHERE invoice_id IN (SELECT id FROM invoices WHERE order_id = ?)', [$order->id]);
            Database::query('DELETE FROM invoices WHERE order_id = ?', [$order->id]);
            $order->delete();
        });

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Pesanan berhasil dihapus.']);
        }

        redirect_route('orders.index', [], ['success' => 'Pesanan berhasil dihapus.']);
    }

    public function updatePlayers(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'players' => 'nullable|array',
            'players.*.player_name' => 'required|string|max:255',
            'players.*.player_number' => 'nullable|string|max:50',
            'players.*.size' => 'required|string|in:S,M,L,XL,XXL,XXXL',
            'players.*.notes' => 'nullable|string',
        ]);

        try {
            $players = $request->input('players', []);
            (new OrderService())->updatePlayerList((int) $order->id, is_array($players) ? $players : []);

            if ($request->expectsJson()) {
                Response::json(['success' => true, 'message' => 'Personalisasi pemain berhasil diperbarui.']);
            }
            Response::back(['success' => 'Personalisasi pemain berhasil diperbarui.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()]);
        }
    }

    public function uploadDesign(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'design_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'file_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        try {
            $file = $request->file('design_file');
            if ($file && $file->isValid()) {
                $path = $file->store('designs');
                (new OrderService())->uploadDesignFile(
                    $order,
                    $path,
                    (string) $request->input('file_name'),
                    $request->input('notes')
                );

                if ($request->expectsJson()) {
                    Response::json(['success' => true, 'message' => 'Berkas desain berhasil diunggah.']);
                }
                Response::back(['success' => 'Berkas desain berhasil diunggah.']);
            }

            $msg = 'Gagal mengambil berkas yang diunggah.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()]);
        }
    }

    public function transitionStage(Request $request, int|string $id): void
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'stage_id' => 'required|exists:production_stages,id',
            'notes' => 'nullable|string',
        ]);

        try {
            (new ProductionService())->transitionStage(
                (int) $order->id,
                (int) $request->input('stage_id'),
                $request->input('notes')
            );

            if ($request->expectsJson()) {
                Response::json(['success' => true, 'message' => 'Tahap produksi berhasil dialihkan.']);
            }
            Response::back(['success' => 'Tahap produksi berhasil dialihkan.']);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()]);
        }
    }

    public function trackPublic(Request $request): void
    {
        $code = $request->input('code');
        if (!$code) {
            Response::json([
                'success' => false,
                'message' => 'Silakan masukkan nomor pesanan.',
            ], 400);
        }

        $order = Order::firstWhere('kode_order', trim((string) $code));
        if (!$order) {
            Response::json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan. Silakan periksa nomor pesanan dan coba lagi.',
            ], 404);
        }

        $stages = ProductionStage::all('sequence', 'ASC');
        $logs = $order->productionLogs();

        $activeLog = null;
        foreach ($logs as $log) {
            if ($log->completed_at === null) {
                $activeLog = $log;
                break;
            }
        }
        $currentStageId = $activeLog ? (int) $activeLog->stage_id : (!empty($logs) ? (int) $logs[0]->stage_id : null);

        $currentSequence = -1;
        foreach ($stages as $s) {
            if ((int) $s->id === $currentStageId) {
                $currentSequence = (int) $s->sequence;
                break;
            }
        }
        // Fallback: match by order's status_produksi if no production log matches
        if ($currentStageId === null || $currentSequence === -1) {
            foreach ($stages as $s) {
                if (strcasecmp((string) $s->name, (string) $order->status_produksi) === 0) {
                    $currentStageId = (int) $s->id;
                    $currentSequence = (int) $s->sequence;
                    break;
                }
            }
        }

        $isOrderCompleted = $order->status_produksi === 'Selesai';
        $mappedStages = [];
        foreach ($stages as $stage) {
            if ($isOrderCompleted) {
                $status = 'completed';
            } elseif ((int) $stage->id === $currentStageId) {
                $status = 'active';
            } elseif ((int) $stage->sequence < $currentSequence) {
                $status = 'completed';
            } else {
                $status = 'pending';
            }
            $mappedStages[] = [
                'name' => $stage->name,
                'status' => $status,
                'description' => $stage->description ?? null,
            ];
        }

        Response::json([
            'success' => true,
            'order' => [
                'order_number' => $order->kode_order,
                'status' => $order->status_produksi,
                'date' => $order->tanggal_masuk ? $order->tanggal_masuk->format('d M Y') : '-',
                'deadline' => $order->deadline ? $order->deadline->format('d M Y') : '-',
            ],
            'stages' => $mappedStages,
        ]);
    }
}
