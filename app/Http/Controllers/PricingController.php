<?php

namespace App\Http\Controllers;

use App\Models\ProductOption;
use App\Models\ProductPackage;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PricingService;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class PricingController extends Controller
{
    private function requirePermission(string $permission): User
    {
        $user = auth_user();
        if (!$user || !$user->can($permission)) {
            Response::abort(403, 'Anda tidak memiliki izin untuk mengakses pengaturan harga.');
        }
        return $user;
    }

    private function requireAnyPermission(array $permissions): User
    {
        $user = auth_user();
        if (!$user || !$user->canAny($permissions)) {
            Response::abort(403, 'Anda tidak memiliki izin untuk mengakses pengaturan harga.');
        }
        return $user;
    }

    public function index(Request $request): void
    {
        $user = $this->requireAnyPermission(['pricing.view', 'pricing.manage']);

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'catalog' => (new PricingService())->getPricingCatalog(false),
            ]);
        }

        $packages = ProductPackage::all('id', 'ASC');
        $options = ProductOption::hydrateMany(
            Database::fetchAll('SELECT * FROM product_options ORDER BY option_group ASC, sort_order ASC, id ASC')
        );

        $groupLabels = [
            'material_type' => [
                'title' => 'Tipe Bahan',
                'subtitle' => 'Tarif tambahan berdasarkan kategori bahan Tipe A dan Tipe B (berlaku untuk Silver & Gold).',
            ],
            'material_name' => [
                'title' => 'Pilihan Nama Bahan',
                'subtitle' => 'Daftar varian kain yang terhubung dengan Tipe A atau Tipe B.',
            ],
            'logo_type' => [
                'title' => 'Opsi Tambahan Logo',
                'subtitle' => 'Logo Bordir khusus Paket Silver dan Logo Rubber khusus Paket Gold.',
            ],
            'collar_type' => [
                'title' => 'Pilihan Tipe Kerah (Paket Gold)',
                'subtitle' => 'Tambahan harga per pcs untuk variasi kerah Wangky pada Paket Gold.',
            ],
            'button_option' => [
                'title' => 'Opsi Tambahan Kancing (Paket Gold)',
                'subtitle' => 'Tambahan kancing yang berlaku untuk seluruh pilihan kerah Paket Gold.',
            ],
        ];

        $groupedOptions = [];
        foreach (array_keys($groupLabels) as $groupKey) {
            $groupedOptions[$groupKey] = [];
        }
        foreach ($options as $opt) {
            $g = (string) $opt->option_group;
            if (!isset($groupedOptions[$g])) {
                $groupedOptions[$g] = [];
                $groupLabels[$g] = [
                    'title' => ucwords(str_replace('_', ' ', $g)),
                    'subtitle' => 'Konfigurasi opsi tambahan produk.',
                ];
            }
            $groupedOptions[$g][] = $opt;
        }

        $canManage = $user->can('pricing.manage');

        view('pricing.index', compact('packages', 'groupedOptions', 'groupLabels', 'canManage'));
    }

    public function updatePackage(Request $request, int|string $id): void
    {
        $actor = $this->requirePermission('pricing.manage');
        $package = ProductPackage::findOrFail($id);

        $request->validate([
            'name'             => 'nullable|string|max:120',
            'description'      => 'nullable|string|max:1000',
            'half_print_price' => 'required|numeric|min:0',
            'full_print_price' => 'required|numeric|min:0',
            'is_active'        => 'nullable|boolean',
            'reason'           => 'nullable|string|max:500',
        ]);

        try {
            $before = [
                'code'             => $package->code,
                'name'             => $package->name,
                'description'      => $package->description,
                'half_print_price' => round((float) $package->half_print_price, 2),
                'full_print_price' => round((float) $package->full_print_price, 2),
                'is_active'        => (bool) $package->is_active,
            ];

            $updateData = [
                'half_print_price' => round((float) $request->input('half_print_price'), 2),
                'full_print_price' => round((float) $request->input('full_print_price'), 2),
                'is_active'        => $request->has('is_active')
                    ? (filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $request->input('is_active'))
                    : (bool) $package->is_active,
            ];

            if ($request->filled('name')) {
                $updateData['name'] = trim((string) $request->input('name'));
            }
            if ($request->has('description')) {
                $updateData['description'] = trim((string) $request->input('description'));
            }

            $reason = trim((string) ($request->input('reason') ?? ''));
            $reason = $reason !== '' ? $reason : "Pembaruan master harga {$package->name}";

            Database::transaction(function () use ($package, $updateData, $before, $reason, $actor) {
                $package->update($updateData);

                $after = [
                    'code'             => $package->code,
                    'name'             => $package->name,
                    'description'      => $package->description,
                    'half_print_price' => round((float) $package->half_print_price, 2),
                    'full_print_price' => round((float) $package->full_print_price, 2),
                    'is_active'        => (bool) $package->is_active,
                ];

                AuditLogService::record(
                    'pricing.updated',
                    'product_package',
                    $package->id,
                    $before,
                    $after,
                    $reason,
                    (int) $actor->id
                );
            });

            if ($request->expectsJson()) {
                Response::json([
                    'success' => true,
                    'message' => "Master harga {$package->name} berhasil diperbarui.",
                    'data'    => $package,
                ]);
            }

            Response::back(['success' => "Master harga {$package->name} berhasil diperbarui."]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function updateOption(Request $request, int|string $id): void
    {
        $actor = $this->requirePermission('pricing.manage');
        $option = ProductOption::findOrFail($id);

        $request->validate([
            'name'        => 'nullable|string|max:120',
            'price_delta' => 'required|numeric|min:0',
            'is_active'   => 'nullable|boolean',
            'reason'      => 'nullable|string|max:500',
        ]);

        try {
            $before = [
                'code'         => $option->code,
                'option_group' => $option->option_group,
                'package_code' => $option->package_code,
                'name'         => $option->name,
                'price_delta'  => round((float) $option->price_delta, 2),
                'is_active'    => (bool) $option->is_active,
            ];

            $updateData = [
                'price_delta' => round((float) $request->input('price_delta'), 2),
                'is_active'   => $request->has('is_active')
                    ? (filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $request->input('is_active'))
                    : (bool) $option->is_active,
            ];

            if ($request->filled('name')) {
                $updateData['name'] = trim((string) $request->input('name'));
            }

            $reason = trim((string) ($request->input('reason') ?? ''));
            $reason = $reason !== '' ? $reason : "Pembaruan tarif opsi {$option->name}";

            Database::transaction(function () use ($option, $updateData, $before, $reason, $actor) {
                $option->update($updateData);

                $after = [
                    'code'         => $option->code,
                    'option_group' => $option->option_group,
                    'package_code' => $option->package_code,
                    'name'         => $option->name,
                    'price_delta'  => round((float) $option->price_delta, 2),
                    'is_active'    => (bool) $option->is_active,
                ];

                AuditLogService::record(
                    'pricing.updated',
                    'product_option',
                    $option->id,
                    $before,
                    $after,
                    $reason,
                    (int) $actor->id
                );
            });

            if ($request->expectsJson()) {
                Response::json([
                    'success' => true,
                    'message' => "Tarif opsi '{$option->name}' berhasil diperbarui.",
                    'data'    => $option,
                ]);
            }

            Response::back(['success' => "Tarif opsi '{$option->name}' berhasil diperbarui."]);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

    public function calculate(Request $request): void
    {
        $this->requireAnyPermission(['orders.create', 'pricing.view', 'pricing.manage']);

        try {
            $items = $request->input('items', []);
            if (is_string($items)) {
                $decoded = json_decode($items, true);
                $items = is_array($decoded) ? $decoded : [];
            }
            $discount = round((float) ($request->input('discount_amount', 0) ?: 0), 2);
            $additional = round((float) ($request->input('additional_fee', 0) ?: 0), 2);

            $result = (new PricingService())->calculateOrder($items, $discount, $additional);
            Response::json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
