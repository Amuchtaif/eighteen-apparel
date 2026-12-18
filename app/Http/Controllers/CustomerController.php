<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Core\Request;
use Core\Response;

class CustomerController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = 'deleted_at IS NULL';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where .= ' AND (company_name LIKE ? OR contact_person LIKE ? OR email LIKE ? OR phone LIKE ?)';
            $params = [$like, $like, $like, $like];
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

    public function show(Request $request, int|string $id): void
    {
        $customer = Customer::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($customer);
        }
        redirect_route('customers.index');
    }

    public function store(Request $request): void
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255|unique:customers,email',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::create($request->all());

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Pelanggan berhasil dibuat.',
                'data' => $customer,
            ], 201);
        }

        redirect_route('customers.index', [], ['success' => 'Pelanggan berhasil dibuat.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $customer = Customer::findOrFail($id);
        if ($request->expectsJson()) {
            Response::json($customer);
        }
        redirect_route('customers.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255|unique:customers,email,' . $customer->id,
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $customer->update($request->all());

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
        $customer = Customer::findOrFail($id);

        if ($customer->ordersCount() > 0) {
            $msg = 'Tidak dapat menghapus pelanggan. Pelanggan memiliki penawaran atau pesanan aktif.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $customer->delete();

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Pelanggan berhasil dihapus.']);
        }

        redirect_route('customers.index', [], ['success' => 'Pelanggan berhasil dihapus.']);
    }
}
