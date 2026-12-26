<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\ProductionStage;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ProductionService;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class OrderController extends Controller
{
    private function requirePermission(string $permission): User
    {
        $user = auth_user();
        if (!$user || !$user->can($permission)) {
            Response::abort(403, 'Anda tidak memiliki izin untuk mengakses fitur ini.');
        }
        return $user;
    }

    private function requireAnyPermission(array $permissions): User
    {
        $user = auth_user();
        if (!$user || !$user->canAny($permissions)) {
            Response::abort(403, 'Anda tidak memiliki izin untuk mengakses fitur ini.');
        }
        return $user;
    }

    public function index(Request $request): void
    {
        $this->requirePermission('orders.view');

        $search = $request->input('search');
        $where = 'o.deleted_at IS NULL';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where .= ' AND (o.kode_order LIKE ? OR o.nama_team LIKE ? OR c.company_name LIKE ? OR c.contact_person LIKE ? OR o.customer_snapshot LIKE ?)';
            $params = [$like, $like, $like, $like, $like];
        }

        $orders = Order::paginateQuery(
            'SELECT o.*',
            'FROM orders o LEFT JOIN customers c ON c.id = o.customer_id',
            $where,
            $params,
            'ORDER BY o.kode_order DESC',
            10
        );

        // Batch-load order_items to avoid N+1 queries on listing view
        $orderIds = [];
        foreach ($orders as $ord) {
            $orderIds[] = (int) $ord->id;
        }
        if (!empty($orderIds)) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $itemRows = Database::fetchAll(
                "SELECT * FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC",
                $orderIds
            );
            $itemsByOrder = [];
            foreach ($itemRows as $row) {
                $oid = (int) $row['order_id'];
                $itemsByOrder[$oid][] = OrderItem::hydrate($row);
            }
            foreach ($orders as $ord) {
                $ord->setRelation('items', $itemsByOrder[(int) $ord->id] ?? []);
            }
        }

        view('orders.index', compact('orders', 'search'));
    }

    public function create(Request $request): void
    {
        $this->requirePermission('orders.create');

        $customers = Customer::all('company_name', 'ASC');
        $packages = Package::hydrateMany(Database::fetchAll('SELECT * FROM packages WHERE is_active = 1 ORDER BY name ASC'));
        $pricingCatalog = (new PricingService())->getPricingCatalog(true);

        if ($request->expectsJson()) {
            Response::json([
                'customers'       => $customers,
                'packages'        => $packages,
                'pricing_catalog' => $pricingCatalog,
            ]);
        }

        view('orders.create', compact('customers', 'packages', 'pricingCatalog'));
    }

    public function store(Request $request): void
    {
        $actor = $this->requirePermission('orders.create');

        if ($request->has('items')) {
            $this->storeStructuredOrder($request, $actor);
            return;
        }

        // Legacy single-order creation fallback
        $request->validate([
            'customer_id'   => 'required|exists:customers,id',
            'nama_team'     => 'nullable|string|max:255',
            'bahan'         => 'nullable|string|max:255',
            'tanggal_masuk' => 'required|date',
            'deadline'      => 'required|date|after_or_equal:tanggal_masuk',
            'package_id'    => 'required|exists:packages,id',
            'qty_esti'      => 'required|integer|min:0',
            'total_tagihan' => 'required|numeric|min:0',
            'dp'            => 'required|numeric|min:0',
            'catatan'       => 'nullable|string',
        ]);

        try {
            $data = $request->only([
                'customer_id', 'nama_team', 'bahan', 'tanggal_masuk',
                'deadline', 'package_id', 'qty_esti',
                'total_tagihan', 'dp', 'catatan',
            ]);
            $data['created_by'] = (int) $actor->id;
            $data['updated_by'] = (int) $actor->id;

            $order = (new OrderService())->createOrder($data);

            if ($request->expectsJson()) {
                $order->setRelation('customer', $order->customer());
                $order->setRelation('package', $order->package());
                Response::json([
                    'success'      => true,
                    'message'      => 'Pesanan berhasil dibuat.',
                    'data'         => $order,
                    'redirect_url' => route('orders.show', $order->id),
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

    private function storeStructuredOrder(Request $request, User $actor): void
    {
        $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'nama_team'       => 'nullable|string|max:255',
            'jenis_apparel'   => 'nullable|string|max:255',
            'tanggal_masuk'   => 'required|date',
            'deadline'        => 'required|date|after_or_equal:tanggal_masuk',
            'discount_amount' => 'nullable|numeric|min:0',
            'additional_fee'  => 'nullable|numeric|min:0',
            'dp'              => 'nullable|numeric|min:0',
            'payment_method'  => 'nullable|string|in:bank_transfer,cash,qris,e_wallet',
            'payment_date'    => 'nullable|date',
            'payment_notes'   => 'nullable|string|max:500',
            'catatan'         => 'nullable|string',
        ]);

        try {
            $itemsRaw = $request->input('items');
            if (is_string($itemsRaw)) {
                $decoded = json_decode($itemsRaw, true);
                $itemsInput = is_array($decoded) ? $decoded : [];
            } elseif (is_array($itemsRaw)) {
                $itemsInput = $itemsRaw;
            } else {
                $itemsInput = [];
            }

            if (empty($itemsInput)) {
                throw new Exception('Pesanan wajib memiliki minimal 1 item.');
            }

            $orderData = [
                'customer_id'     => (int) $request->input('customer_id'),
                'nama_team'       => $request->input('nama_team'),
                'jenis_apparel'   => $request->input('jenis_apparel'),
                'tanggal_masuk'   => $request->input('tanggal_masuk'),
                'deadline'        => $request->input('deadline'),
                'discount_amount' => round((float) ($request->input('discount_amount', 0) ?: 0), 2),
                'additional_fee'  => round((float) ($request->input('additional_fee', 0) ?: 0), 2),
                'catatan'         => $request->input('catatan'),
                'source'          => 'Backoffice',
            ];

            $dpAmount = round((float) ($request->input('dp', 0) ?: 0), 2);
            $initialPayment = null;
            if ($dpAmount > 0) {
                $initialPayment = [
                    'amount'         => $dpAmount,
                    'payment_method' => (string) ($request->input('payment_method') ?: 'bank_transfer'),
                    'payment_date'   => (string) ($request->input('payment_date') ?: now()->toDateString()),
                    'notes'          => $request->input('payment_notes') ?: null,
                ];
            }

            $order = (new OrderService())->createOrderWithItems(
                $orderData,
                $itemsInput,
                $initialPayment,
                (int) $actor->id
            );

            $orderItems = $order->items();
            foreach ($orderItems as $item) {
                $item->setRelation('sizes', $item->sizes());
            }

            if ($request->expectsJson()) {
                $order->setRelation('customer', $order->customer());
                $order->setRelation('package', $order->package());
                $order->setRelation('items', $orderItems);
                Response::json([
                    'success'      => true,
                    'message'      => "Pesanan {$order->kode_order} berhasil dibuat.",
                    'data'         => $order,
                    'redirect_url' => route('orders.show', $order->id),
                ], 201);
            }

            redirect_route('orders.show', $order->id, ['success' => "Pesanan {$order->kode_order} berhasil dibuat."]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function show(int|string $id): void
    {
        $this->requirePermission('orders.view');

        $order = Order::findOrFail($id);

        $orderItems = $order->items();
        foreach ($orderItems as $item) {
            $item->setRelation('sizes', $item->sizes());
        }
        $orderStages = $order->productionStages();
        $deliveryRecord = $order->deliveryRecord();

        $order->setRelation('items', $orderItems);
        $order->setRelation('productionStages', $orderStages);
        $order->setRelation('deliveryRecord', $deliveryRecord);

        $activeStageRows = Database::fetchAll('SELECT * FROM production_stages WHERE is_active = 1 ORDER BY sequence ASC, id ASC');
        $productionStages = !empty($activeStageRows)
            ? ProductionStage::hydrateMany($activeStageRows)
            : ProductionStage::all('sequence', 'ASC');

        $users = User::hydrateMany(
            Database::fetchAll('SELECT * FROM users WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name ASC')
        );
        $employees = Employee::hydrateMany(
            Database::fetchAll(
                'SELECT e.* FROM employees e
                 INNER JOIN users u ON u.id = e.user_id
                 WHERE e.deleted_at IS NULL AND u.deleted_at IS NULL AND u.is_active = 1
                 ORDER BY u.name ASC'
            )
        );
        foreach ($employees as $emp) {
            $emp->loadRelations(['user', 'role', 'position']);
        }

        $stageHistories = Database::fetchAll(
            'SELECT h.*, u.name AS actor_name, ps.name AS stage_name, ps.code AS stage_code
             FROM production_stage_histories h
             LEFT JOIN users u ON u.id = h.actor_user_id
             LEFT JOIN production_stages ps ON ps.id = h.stage_id
             WHERE h.order_id = ?
             ORDER BY h.created_at DESC, h.id DESC',
            [$order->id]
        );

        $sizes = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

        view('orders.show', compact(
            'order',
            'orderItems',
            'orderStages',
            'deliveryRecord',
            'productionStages',
            'users',
            'employees',
            'stageHistories',
            'sizes'
        ));
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requirePermission('orders.edit');

        $order = Order::findOrFail($id);
        $customers = Customer::all('company_name', 'ASC');
        $packages = Package::hydrateMany(Database::fetchAll('SELECT * FROM packages WHERE is_active = 1 ORDER BY name ASC'));

        if ($request->expectsJson()) {
            Response::json([
                'order'     => $order,
                'customers' => $customers,
                'packages'  => $packages,
            ]);
        }

        view('orders.edit', compact('order', 'customers', 'packages'));
    }

    public function update(Request $request, int|string $id): void
    {
        $actor = $this->requirePermission('orders.edit');
        $order = Order::findOrFail($id);

        $allowedStatuses = implode(',', [
            'Menunggu Review', 'Antrian', 'Input Pesanan', 'Desain',
            'Layouting dan Verifikasi Data', 'Print', 'Print Sublime',
            'Press', 'Pola', 'Jahit', 'Finish', 'Finishing dan QC',
            'Siap Kirim', 'Pengiriman atau Pickup', 'Selesai',
        ]);

        $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'nama_team'       => 'nullable|string|max:255',
            'bahan'           => 'nullable|string|max:255',
            'tanggal_masuk'   => 'required|date',
            'deadline'        => 'required|date|after_or_equal:tanggal_masuk',
            'package_id'      => 'required|exists:packages,id',
            'qty_esti'        => 'required|integer|min:0',
            'total_tagihan'   => 'required|numeric|min:0',
            'dp'              => 'required|numeric|min:0',
            'catatan'         => 'nullable|string',
            'status_produksi' => 'nullable|string|in:' . $allowedStatuses,
        ]);

        try {
            $before = [
                'customer_id'     => (int) $order->customer_id,
                'nama_team'       => $order->nama_team,
                'bahan'           => $order->bahan,
                'tanggal_masuk'   => $order->tanggal_masuk?->toDateString(),
                'deadline'        => $order->deadline?->toDateString(),
                'package_id'      => $order->package_id,
                'qty_esti'        => (int) $order->qty_esti,
                'total_tagihan'   => (float) $order->total_tagihan,
                'dp'              => (float) $order->dp,
                'status_produksi' => $order->status_produksi,
                'catatan'         => $order->catatan,
            ];

            $data = $request->only([
                'customer_id', 'nama_team', 'bahan', 'tanggal_masuk',
                'deadline', 'package_id', 'qty_esti',
                'total_tagihan', 'dp', 'catatan',
            ]);
            $data['updated_by'] = (int) $actor->id;

            if ((int) $data['customer_id'] !== (int) $order->customer_id) {
                $newCustomer = Customer::find((int) $data['customer_id']);
                if ($newCustomer) {
                    $data['customer_snapshot'] = (new OrderService())->buildCustomerSnapshot($newCustomer);
                }
            }

            if ($request->filled('status_produksi')) {
                $data['status_produksi'] = $request->input('status_produksi');
            }

            Database::transaction(function () use ($order, $data, $before, $actor) {
                $order->update($data);
                (new OrderService())->syncInvoiceAndPayment($order);

                AuditLogService::record(
                    'order.updated',
                    'order',
                    $order->id,
                    $before,
                    [
                        'customer_id'       => (int) $order->customer_id,
                        'nama_team'         => $order->nama_team,
                        'bahan'             => $order->bahan,
                        'tanggal_masuk'     => $order->tanggal_masuk?->toDateString(),
                        'deadline'          => $order->deadline?->toDateString(),
                        'package_id'        => $order->package_id,
                        'qty_esti'          => (int) $order->qty_esti,
                        'total_tagihan'     => (float) $order->total_tagihan,
                        'dp'                => (float) $order->dp,
                        'sisa_tagihan'      => (float) $order->sisa_tagihan,
                        'status_pembayaran' => $order->status_pembayaran,
                        'status_produksi'   => $order->status_produksi,
                        'catatan'           => $order->catatan,
                    ],
                    null,
                    (int) $actor->id
                );
            });

            if ($request->expectsJson()) {
                $order->setRelation('customer', $order->customer());
                $order->setRelation('package', $order->package());
                Response::json([
                    'success' => true,
                    'message' => 'Pesanan berhasil diperbarui.',
                    'data'    => $order,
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
        $actor = $this->requirePermission('orders.delete');
        $order = Order::findOrFail($id);

        if ($order->status_produksi === 'Selesai') {
            $msg = 'Tidak dapat menghapus pesanan yang sudah selesai.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $snapshot = [
            'kode_order'      => $order->kode_order,
            'customer_id'     => (int) $order->customer_id,
            'total_tagihan'   => (float) $order->total_tagihan,
            'status_produksi' => $order->status_produksi,
        ];

        $filesToUnlink = [];

        Database::transaction(function () use ($order, $snapshot, $actor, &$filesToUnlink) {
            $designRows = Database::fetchAll('SELECT file_path FROM design_files WHERE order_id = ?', [$order->id]);
            $attachRows = Database::fetchAll('SELECT file_path FROM order_attachments WHERE order_id = ?', [$order->id]);
            foreach (array_merge($designRows, $attachRows) as $row) {
                if (!empty($row['file_path'])) {
                    $filesToUnlink[] = (string) $row['file_path'];
                }
            }

            Database::query('DELETE FROM order_items WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM order_production_stages WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM delivery_records WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM order_players WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM design_files WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM production_logs WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM order_attachments WHERE order_id = ?', [$order->id]);
            Database::query('DELETE FROM payments WHERE invoice_id IN (SELECT id FROM invoices WHERE order_id = ?)', [$order->id]);
            Database::query('DELETE FROM invoices WHERE order_id = ?', [$order->id]);
            $order->delete();

            AuditLogService::record(
                'order.deleted',
                'order',
                $order->id,
                $snapshot,
                null,
                null,
                (int) $actor->id
            );
        });

        $baseStorage = realpath(BASE_PATH . '/storage/app/public');
        if ($baseStorage) {
            foreach ($filesToUnlink as $relPath) {
                $full = realpath($baseStorage . '/' . ltrim($relPath, '/'));
                if ($full && str_starts_with($full, $baseStorage . DIRECTORY_SEPARATOR) && is_file($full)) {
                    @unlink($full);
                }
            }
        }

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Pesanan berhasil dihapus.']);
        }

        redirect_route('orders.index', [], ['success' => 'Pesanan berhasil dihapus.']);
    }

    public function updatePlayers(Request $request, int|string $id): void
    {
        $this->requirePermission('orders.edit');
        $order = Order::findOrFail($id);

        $request->validate([
            'players'                 => 'nullable|array',
            'players.*.player_name'   => 'required|string|max:255',
            'players.*.player_number' => 'nullable|string|max:50',
            'players.*.size'          => 'required|string|in:S,M,L,XL,XXL,XXXL',
            'players.*.notes'         => 'nullable|string',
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
        $this->requireAnyPermission(['orders.edit', 'production_design.submit']);
        $order = Order::findOrFail($id);

        $request->validate([
            'design_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'file_name'   => 'required|string|max:255',
            'notes'       => 'nullable|string',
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
        $this->requireAnyPermission(['production.override', 'orders.edit']);
        $order = Order::findOrFail($id);

        $request->validate([
            'stage_id' => 'required|exists:production_stages,id',
            'notes'    => 'nullable|string',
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

        // Prefer 9-stage order_production_stages if initialized
        $orderStages = $order->productionStages();
        if (!empty($orderStages)) {
            $mappedStages = [];
            foreach ($orderStages as $st) {
                $status = match ($st->status) {
                    'disetujui' => 'completed',
                    'diproses', 'menunggu_verifikasi', 'revisi' => 'active',
                    default => 'pending',
                };
                $mappedStages[] = [
                    'name'        => $st->stage_name,
                    'status'      => $status,
                    'description' => null,
                ];
            }

            Response::json([
                'success' => true,
                'order'   => [
                    'order_number' => $order->kode_order,
                    'status'       => $order->status_produksi,
                    'date'         => $order->tanggal_masuk ? $order->tanggal_masuk->format('d M Y') : '-',
                    'deadline'     => $order->deadline ? $order->deadline->format('d M Y') : '-',
                ],
                'stages'  => $mappedStages,
            ]);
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
                'name'        => $stage->name,
                'status'      => $status,
                'description' => $stage->description ?? null,
            ];
        }

        Response::json([
            'success' => true,
            'order'   => [
                'order_number' => $order->kode_order,
                'status'       => $order->status_produksi,
                'date'         => $order->tanggal_masuk ? $order->tanggal_masuk->format('d M Y') : '-',
                'deadline'     => $order->deadline ? $order->deadline->format('d M Y') : '-',
            ],
            'stages'  => $mappedStages,
        ]);
    }
}
