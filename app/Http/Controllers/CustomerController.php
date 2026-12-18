<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\AuditLogService;
use App\Services\RbacService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;

class CustomerController extends Controller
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

    private function normalizePhoneDigits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
            $digits = '0' . substr($digits, 2);
        }
        return $digits;
    }

    private function normalizeCompanyName(string $name): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);
        return mb_strtolower($collapsed, 'UTF-8');
    }

    /**
     * Detect exact (company_name + normalized phone) duplicates and phone-only overlaps.
     *
     * @return array{exact: ?array, phone_match: ?array}
     */
    private function findDuplicateCustomer(string $companyName, string $phone, ?int $ignoreId = null): array
    {
        $targetPhone = $this->normalizePhoneDigits($phone);
        $targetCompany = $this->normalizeCompanyName($companyName);

        if ($targetPhone === '') {
            return ['exact' => null, 'phone_match' => null];
        }

        $sql = 'SELECT id, company_name, contact_person, phone, email FROM customers WHERE deleted_at IS NULL';
        $params = [];
        if ($ignoreId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $ignoreId;
        }

        $rows = Database::fetchAll($sql, $params);
        $phoneMatch = null;

        foreach ($rows as $row) {
            $rowPhone = $this->normalizePhoneDigits((string) ($row['phone'] ?? ''));
            if ($rowPhone === '' || $rowPhone !== $targetPhone) {
                continue;
            }
            $rowCompany = $this->normalizeCompanyName((string) ($row['company_name'] ?? ''));
            if ($rowCompany === $targetCompany) {
                return ['exact' => $row, 'phone_match' => $row];
            }
            if ($phoneMatch === null && strlen($targetPhone) >= 8) {
                $phoneMatch = $row;
            }
        }

        return ['exact' => null, 'phone_match' => $phoneMatch];
    }

    public function index(Request $request): void
    {
        $this->requirePermission($request, 'customers.view');

        $search = trim((string) $request->input('search', ''));
        $where = 'deleted_at IS NULL';
        $params = [];

        if ($search !== '') {
            $like = "%{$search}%";
            $where .= ' AND (company_name LIKE ? OR contact_person LIKE ? OR email LIKE ? OR phone LIKE ? OR city LIKE ?)';
            $params = [$like, $like, $like, $like, $like];
        }

        $customers = Customer::paginateQuery(
            'SELECT *',
            'FROM customers',
            $where,
            $params,
            'ORDER BY company_name ASC',
            10
        );

        view('customers.index', compact('customers', 'search'));
    }

    /**
     * GET /customers/search?q=...
     * Top 20 matching customers as JSON for Order Builder autocomplete.
     */
    public function search(Request $request): void
    {
        $this->requirePermission($request, 'customers.view');

        $q = trim((string) ($request->input('q') ?? $request->input('search') ?? ''));
        $where = 'deleted_at IS NULL';
        $params = [];

        if ($q !== '') {
            $like = "%{$q}%";
            $digits = preg_replace('/\D+/', '', $q) ?? '';
            if ($digits !== '' && strlen($digits) >= 4) {
                $digitLike = "%{$digits}%";
                $normDigits = $this->normalizePhoneDigits($q);
                $normLike = "%{$normDigits}%";
                $where .= " AND (company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ? OR city LIKE ?"
                    . " OR REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '.', '') LIKE ?"
                    . " OR REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '.', '') LIKE ?)";
                $params = [$like, $like, $like, $like, $like, $digitLike, $normLike];
            } else {
                $where .= ' AND (company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ? OR city LIKE ?)';
                $params = [$like, $like, $like, $like, $like];
            }
        }

        $rows = Database::fetchAll(
            "SELECT id, company_name, contact_person, phone, email, address, city
             FROM customers
             WHERE {$where}
             ORDER BY company_name ASC
             LIMIT 20",
            $params
        );

        Response::json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function show(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'customers.view');

        $customer = Customer::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($customer);
        }
        redirect_route('customers.index');
    }

    public function store(Request $request): void
    {
        $this->requirePermission($request, 'customers.create');

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255|unique:customers,email',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
        ]);

        $companyName = trim((string) $validated['company_name']);
        $phone = trim((string) $validated['phone']);

        if (strlen($this->normalizePhoneDigits($phone)) < 6) {
            $msg = 'Nomor telepon harus memiliki minimal 6 digit angka.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg, 'errors' => ['phone' => [$msg]]], 422);
            }
            Session::flash('_errors', ['phone' => [$msg]]);
            Response::back(['error' => $msg], true);
        }

        $dup = $this->findDuplicateCustomer($companyName, $phone);
        if ($dup['exact'] !== null) {
            $existing = $dup['exact'];
            $msg = "Pelanggan '{$existing['company_name']}' dengan nomor telepon {$existing['phone']} sudah terdaftar. Gunakan pelanggan yang sudah ada untuk mencegah duplikasi.";
            if ($request->expectsJson()) {
                Response::json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => [
                        'company_name' => [$msg],
                        'phone' => ['Nomor telepon & nama perusahaan ini sudah terdaftar.'],
                    ],
                    'duplicate' => [
                        'id' => (int) $existing['id'],
                        'company_name' => $existing['company_name'],
                        'phone' => $existing['phone'],
                    ],
                ], 422);
            }
            Session::flash('_errors', ['phone' => [$msg]]);
            Response::back(['error' => $msg], true);
        }

        $payload = [
            'company_name' => $companyName,
            'contact_person' => $validated['contact_person'] !== null ? trim((string) $validated['contact_person']) : null,
            'phone' => $phone,
            'email' => $validated['email'] !== null ? trim((string) $validated['email']) : null,
            'address' => $validated['address'] !== null ? trim((string) $validated['address']) : null,
            'city' => $validated['city'] !== null ? trim((string) $validated['city']) : null,
            'notes' => $validated['notes'] !== null ? trim((string) $validated['notes']) : null,
        ];

        $customer = Database::transaction(function () use ($payload) {
            $customer = Customer::create($payload);

            AuditLogService::record(
                'customer.created',
                'customer',
                $customer->id,
                null,
                $payload
            );

            return $customer;
        });

        $warning = null;
        if ($dup['phone_match'] !== null) {
            $warning = "Catatan: Nomor telepon ini juga digunakan oleh pelanggan '{$dup['phone_match']['company_name']}'.";
        }

        if ($request->expectsJson()) {
            $resp = [
                'success' => true,
                'message' => 'Pelanggan berhasil dibuat.',
                'data' => $customer,
            ];
            if ($warning !== null) {
                $resp['warning'] = $warning;
            }
            Response::json($resp, 201);
        }

        redirect_route('customers.index', [], ['success' => 'Pelanggan berhasil dibuat.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'customers.edit');

        $customer = Customer::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($customer);
        }
        redirect_route('customers.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'customers.edit');

        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255|unique:customers,email,' . $customer->id,
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
        ]);

        $companyName = trim((string) $validated['company_name']);
        $phone = trim((string) $validated['phone']);

        if (strlen($this->normalizePhoneDigits($phone)) < 6) {
            $msg = 'Nomor telepon harus memiliki minimal 6 digit angka.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg, 'errors' => ['phone' => [$msg]]], 422);
            }
            Session::flash('_errors', ['phone' => [$msg]]);
            Response::back(['error' => $msg], true);
        }

        $dup = $this->findDuplicateCustomer($companyName, $phone, (int) $customer->id);
        if ($dup['exact'] !== null) {
            $existing = $dup['exact'];
            $msg = "Pelanggan lain '{$existing['company_name']}' dengan nomor telepon {$existing['phone']} sudah terdaftar.";
            if ($request->expectsJson()) {
                Response::json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => [
                        'company_name' => [$msg],
                        'phone' => ['Nomor telepon & nama perusahaan ini sudah digunakan pelanggan lain.'],
                    ],
                ], 422);
            }
            Session::flash('_errors', ['phone' => [$msg]]);
            Response::back(['error' => $msg], true);
        }

        $before = [
            'company_name' => $customer->company_name,
            'contact_person' => $customer->contact_person,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
        ];

        $payload = [
            'company_name' => $companyName,
            'contact_person' => $validated['contact_person'] !== null ? trim((string) $validated['contact_person']) : null,
            'phone' => $phone,
            'email' => $validated['email'] !== null ? trim((string) $validated['email']) : null,
            'address' => $validated['address'] !== null ? trim((string) $validated['address']) : null,
            'city' => $validated['city'] !== null ? trim((string) $validated['city']) : null,
            'notes' => $validated['notes'] !== null ? trim((string) $validated['notes']) : null,
        ];

        Database::transaction(function () use ($customer, $before, $payload) {
            $customer->update($payload);

            AuditLogService::record(
                'customer.updated',
                'customer',
                $customer->id,
                $before,
                $payload
            );
        });

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Pelanggan berhasil diperbarui.',
                'data' => $customer,
            ]);
        }

        redirect_route('customers.index', [], ['success' => 'Pelanggan berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'customers.delete');

        $customer = Customer::findOrFail($id);

        if ($customer->ordersCount() > 0) {
            $msg = 'Tidak dapat menghapus pelanggan. Pelanggan memiliki penawaran atau pesanan aktif.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $before = [
            'company_name' => $customer->company_name,
            'contact_person' => $customer->contact_person,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
        ];

        Database::transaction(function () use ($customer, $before) {
            $customerId = $customer->id;
            $customer->delete();

            AuditLogService::record(
                'customer.deleted',
                'customer',
                $customerId,
                $before,
                null
            );
        });

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Pelanggan berhasil dihapus.']);
        }

        redirect_route('customers.index', [], ['success' => 'Pelanggan berhasil dihapus.']);
    }
}
