<?php

namespace App\Services;

use App\Models\ProductOption;
use App\Models\ProductPackage;
use Core\Database;
use InvalidArgumentException;

class PricingService
{
    public const DEFAULT_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
    private const STANDARD_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '2XL', '3XL', '4XL', '5XL'];

    /**
     * Load live pricing catalog from product_packages and product_options tables.
     */
    public function getPricingCatalog(bool $onlyActive = true): array
    {
        $pkgSql = $onlyActive
            ? 'SELECT * FROM product_packages WHERE is_active = 1 ORDER BY id ASC'
            : 'SELECT * FROM product_packages ORDER BY id ASC';
        $optSql = $onlyActive
            ? 'SELECT * FROM product_options WHERE is_active = 1 ORDER BY option_group ASC, sort_order ASC, id ASC'
            : 'SELECT * FROM product_options ORDER BY option_group ASC, sort_order ASC, id ASC';

        $packageRows = Database::fetchAll($pkgSql);
        $optionRows  = Database::fetchAll($optSql);

        $packages = [];
        foreach ($packageRows as $row) {
            $packages[] = [
                'id'                    => (int) $row['id'],
                'code'                  => (string) $row['code'],
                'name'                  => (string) $row['name'],
                'description'           => (string) ($row['description'] ?? ''),
                'half_print_price'      => $this->toFloat($this->dec($row['half_print_price'])),
                'full_print_price'      => $this->toFloat($this->dec($row['full_print_price'])),
                'allow_embroidery_logo' => (bool) $row['allow_embroidery_logo'],
                'allow_rubber_logo'     => (bool) $row['allow_rubber_logo'],
                'allow_collar_options'  => (bool) $row['allow_collar_options'],
                'allow_button_option'   => (bool) $row['allow_button_option'],
                'is_active'             => (bool) $row['is_active'],
            ];
        }

        $materialTypes = [];
        $materialNames = [];
        $logos         = [];
        $collars       = [];
        $buttons       = [];

        foreach ($optionRows as $row) {
            $group = (string) $row['option_group'];
            $code  = (string) $row['code'];
            $entry = [
                'id'           => (int) $row['id'],
                'package_code' => $row['package_code'] !== null && $row['package_code'] !== '' ? (string) $row['package_code'] : null,
                'option_group' => $group,
                'code'         => $code,
                'name'         => (string) $row['name'],
                'parent_code'  => $row['parent_code'] !== null && $row['parent_code'] !== '' ? (string) $row['parent_code'] : null,
                'price_delta'  => $this->toFloat($this->dec($row['price_delta'])),
                'sort_order'   => (int) $row['sort_order'],
                'is_active'    => (bool) $row['is_active'],
            ];

            if ($group === 'material_type') {
                $entry['key'] = $this->materialTypeCodeToKey($code);
                $entry['materials'] = [];
                $materialTypes[] = $entry;
            } elseif ($group === 'material_name') {
                $entry['material_type'] = $this->materialTypeCodeToKey((string) ($entry['parent_code'] ?? ''));
                $materialNames[] = $entry;
            } elseif ($group === 'logo_type') {
                $entry['key'] = $this->logoCodeToKey($code);
                $logos[] = $entry;
            } elseif ($group === 'collar_type') {
                $entry['key'] = $this->collarCodeToKey($code);
                $collars[] = $entry;
            } elseif ($group === 'button_option') {
                $buttons[] = $entry;
            }
        }

        // Nest material names under their parent material type for convenient frontend rendering
        foreach ($materialTypes as &$mt) {
            foreach ($materialNames as $mn) {
                if ($mn['parent_code'] === $mt['code']) {
                    $mt['materials'][] = $mn;
                }
            }
        }
        unset($mt);

        return [
            'packages'       => $packages,
            'material_types' => $materialTypes,
            'material_names' => $materialNames,
            'logos'          => $logos,
            'collars'        => $collars,
            'buttons'        => $buttons,
            'default_sizes'  => self::DEFAULT_SIZES,
        ];
    }

    /**
     * Validate and calculate pricing snapshot for ONE order item strictly from DB master config.
     *
     * @throws InvalidArgumentException
     */
    public function calculateItem(array $input): array
    {
        // 1. Validate & load active package
        $rawPackage = strtolower(trim((string) ($input['package_code'] ?? '')));
        if ($rawPackage === '') {
            throw new InvalidArgumentException('Kode paket wajib dipilih.');
        }

        $pkgRow = Database::fetch(
            'SELECT * FROM product_packages WHERE code = ? AND is_active = 1 LIMIT 1',
            [$rawPackage]
        );
        if (!$pkgRow) {
            throw new InvalidArgumentException("Paket '{$rawPackage}' tidak ditemukan atau sedang tidak aktif.");
        }
        $pkg = ProductPackage::hydrate($pkgRow);

        // 2. Validate print_type & resolve base_price
        $printType = strtolower(trim((string) ($input['print_type'] ?? '')));
        if (!in_array($printType, ['half_print', 'full_print'], true)) {
            throw new InvalidArgumentException("Jenis print tidak valid. Pilih 'half_print' atau 'full_print'.");
        }
        $basePrice = $printType === 'half_print'
            ? $this->dec($pkg->getRawAttribute('half_print_price', '0.00'))
            : $this->dec($pkg->getRawAttribute('full_print_price', '0.00'));

        // 3. Validate material_type (A / type_a, B / type_b, or active DB material_type code)
        $rawMaterialType = trim((string) ($input['material_type'] ?? ''));
        if ($rawMaterialType === '') {
            throw new InvalidArgumentException('Tipe bahan wajib dipilih.');
        }
        $materialTypeCode = $this->normalizeMaterialTypeCode($rawMaterialType);
        $matTypeRow = Database::fetch(
            "SELECT * FROM product_options WHERE option_group = 'material_type' AND code = ? AND is_active = 1 LIMIT 1",
            [$materialTypeCode]
        );
        if (!$matTypeRow) {
            throw new InvalidArgumentException("Tipe bahan '{$rawMaterialType}' tidak valid atau sedang tidak aktif.");
        }
        if (!empty($matTypeRow['package_code']) && (string) $matTypeRow['package_code'] !== $pkg->code) {
            throw new InvalidArgumentException("Tipe bahan '{$matTypeRow['name']}' tidak tersedia untuk {$pkg->name}.");
        }
        $materialTypeKey = $this->materialTypeCodeToKey((string) $matTypeRow['code']);
        $materialTypeFee = $this->dec($matTypeRow['price_delta']);

        // 4. Validate material_name & enforce parent_code === material_type code
        $rawMaterialName = trim((string) ($input['material_name'] ?? ''));
        if ($rawMaterialName === '') {
            throw new InvalidArgumentException('Nama bahan wajib dipilih.');
        }
        $matNameRow = Database::fetch(
            "SELECT * FROM product_options
             WHERE option_group = 'material_name'
               AND is_active = 1
               AND (LOWER(name) = LOWER(?) OR LOWER(code) = LOWER(?))
             LIMIT 1",
            [$rawMaterialName, $rawMaterialName]
        );
        if (!$matNameRow) {
            throw new InvalidArgumentException("Nama bahan '{$rawMaterialName}' tidak ditemukan atau sedang tidak aktif.");
        }
        if ((string) ($matNameRow['parent_code'] ?? '') !== (string) $matTypeRow['code']) {
            throw new InvalidArgumentException(
                "Bahan '{$matNameRow['name']}' tidak termasuk dalam {$matTypeRow['name']}."
            );
        }
        $materialNameFee = $this->dec($matNameRow['price_delta']);
        $materialFee     = $this->add($materialTypeFee, $materialNameFee);

        // 5. Validate logo_type against package rules & DB option
        $rawLogo = strtolower(trim((string) ($input['logo_type'] ?? 'none')));
        $logoKey = $this->normalizeLogoKey($rawLogo);
        if ($logoKey === null) {
            throw new InvalidArgumentException("Jenis logo '{$rawLogo}' tidak dikenali.");
        }

        $logoFee  = '0.00';
        $logoName = 'Tanpa Logo Tambahan';

        if ($logoKey === 'bordir') {
            if (!$pkg->allow_embroidery_logo) {
                throw new InvalidArgumentException("Logo bordir tidak diperbolehkan pada {$pkg->name}.");
            }
            $logoRow = Database::fetch(
                "SELECT * FROM product_options WHERE option_group = 'logo_type' AND code = 'logo_bordir' AND is_active = 1 LIMIT 1"
            );
            if (!$logoRow) {
                throw new InvalidArgumentException('Opsi Logo Bordir tidak ditemukan atau sedang tidak aktif.');
            }
            if (!empty($logoRow['package_code']) && (string) $logoRow['package_code'] !== $pkg->code) {
                throw new InvalidArgumentException("Opsi {$logoRow['name']} tidak berlaku untuk {$pkg->name}.");
            }
            $logoFee  = $this->dec($logoRow['price_delta']);
            $logoName = (string) $logoRow['name'];
        } elseif ($logoKey === 'rubber') {
            if (!$pkg->allow_rubber_logo) {
                throw new InvalidArgumentException("Logo rubber tidak diperbolehkan pada {$pkg->name}.");
            }
            $logoRow = Database::fetch(
                "SELECT * FROM product_options WHERE option_group = 'logo_type' AND code = 'logo_rubber' AND is_active = 1 LIMIT 1"
            );
            if (!$logoRow) {
                throw new InvalidArgumentException('Opsi Logo Rubber tidak ditemukan atau sedang tidak aktif.');
            }
            if (!empty($logoRow['package_code']) && (string) $logoRow['package_code'] !== $pkg->code) {
                throw new InvalidArgumentException("Opsi {$logoRow['name']} tidak berlaku untuk {$pkg->name}.");
            }
            $logoFee  = $this->dec($logoRow['price_delta']);
            $logoName = (string) $logoRow['name'];
        } else {
            $noneLogoRow = Database::fetch(
                "SELECT * FROM product_options WHERE option_group = 'logo_type' AND code = 'logo_none' AND is_active = 1 LIMIT 1"
            );
            if ($noneLogoRow) {
                $logoFee  = $this->dec($noneLogoRow['price_delta']);
                $logoName = (string) $noneLogoRow['name'];
            }
        }

        // 6. Validate collar_type against package rules & DB option
        $rawCollar = strtolower(trim((string) ($input['collar_type'] ?? 'none')));
        $collarKey = $this->normalizeCollarKey($rawCollar);
        if ($collarKey === null) {
            throw new InvalidArgumentException("Tipe kerah '{$rawCollar}' tidak dikenali.");
        }

        $collarFee  = '0.00';
        $collarName = 'Kerah Standar';

        if (!$pkg->allow_collar_options) {
            if ($collarKey !== 'none') {
                throw new InvalidArgumentException("Pilihan kerah '{$collarKey}' tidak diperbolehkan pada {$pkg->name}.");
            }
        } else {
            $collarCode = 'collar_' . $collarKey;
            if ($collarKey === 'none') {
                $collarRow = Database::fetch(
                    "SELECT * FROM product_options WHERE option_group = 'collar_type' AND code = 'collar_none' AND is_active = 1 LIMIT 1"
                );
                if ($collarRow) {
                    $collarFee  = $this->dec($collarRow['price_delta']);
                    $collarName = (string) $collarRow['name'];
                }
            } else {
                $collarRow = Database::fetch(
                    "SELECT * FROM product_options WHERE option_group = 'collar_type' AND code = ? AND is_active = 1 LIMIT 1",
                    [$collarCode]
                );
                if (!$collarRow) {
                    throw new InvalidArgumentException("Pilihan kerah '{$collarKey}' tidak ditemukan atau sedang tidak aktif.");
                }
                if (!empty($collarRow['package_code']) && (string) $collarRow['package_code'] !== $pkg->code) {
                    throw new InvalidArgumentException("Pilihan kerah '{$collarRow['name']}' tidak berlaku untuk {$pkg->name}.");
                }
                $collarFee  = $this->dec($collarRow['price_delta']);
                $collarName = (string) $collarRow['name'];
            }
        }

        // 7. Validate has_button against package rules & DB option (valid for ALL Gold collar choices)
        $hasButton = $this->parseBoolean($input['has_button'] ?? false);
        $buttonFee = '0.00';

        if ($hasButton) {
            if (!$pkg->allow_button_option) {
                throw new InvalidArgumentException("Tambahan kancing tidak diperbolehkan pada {$pkg->name}.");
            }
            $buttonRow = Database::fetch(
                "SELECT * FROM product_options WHERE option_group = 'button_option' AND code = 'button_kancing' AND is_active = 1 LIMIT 1"
            );
            if (!$buttonRow) {
                throw new InvalidArgumentException('Opsi tambahan kancing sedang tidak aktif.');
            }
            if (!empty($buttonRow['package_code']) && (string) $buttonRow['package_code'] !== $pkg->code) {
                throw new InvalidArgumentException("Opsi {$buttonRow['name']} tidak berlaku untuk {$pkg->name}.");
            }
            $buttonFee = $this->dec($buttonRow['price_delta']);
        }

        // 8. Validate sizes & quantity consistency
        [$normalizedSizes, $quantity] = $this->resolveSizesAndQuantity($input);

        // 9. Exact decimal math: unit_price = base + material + logo + collar + button
        $unitPrice = $this->add(
            $this->add(
                $this->add(
                    $this->add($basePrice, $materialFee),
                    $logoFee
                ),
                $collarFee
            ),
            $buttonFee
        );
        $subtotal = $this->mul($unitPrice, (string) $quantity);

        $specNotes = isset($input['spec_notes']) ? trim((string) $input['spec_notes']) : null;
        if ($specNotes === '') {
            $specNotes = null;
        }

        return [
            'product_package_id' => (int) $pkg->id,
            'package_code'       => (string) $pkg->code,
            'package_name'       => (string) $pkg->name,
            'print_type'         => $printType,
            'print_label'        => $printType === 'half_print' ? 'Half Print' : 'Full Print',
            'material_type'      => $materialTypeKey,
            'material_type_code' => (string) $matTypeRow['code'],
            'material_type_name' => (string) $matTypeRow['name'],
            'material_name'      => (string) $matNameRow['name'],
            'logo_type'          => $logoKey,
            'logo_name'          => $logoName,
            'collar_type'        => $collarKey,
            'collar_name'        => $collarName,
            'has_button'         => $hasButton,
            'quantity'           => $quantity,
            'base_price'         => $this->toFloat($basePrice),
            'material_fee'       => $this->toFloat($materialFee),
            'logo_fee'           => $this->toFloat($logoFee),
            'collar_fee'         => $this->toFloat($collarFee),
            'button_fee'         => $this->toFloat($buttonFee),
            'unit_price'         => $this->toFloat($unitPrice),
            'subtotal'           => $this->toFloat($subtotal),
            'spec_notes'         => $specNotes,
            'sizes'              => $normalizedSizes,
        ];
    }

    /**
     * Validate and calculate full order totals across multiple items + discount + additional fee.
     *
     * @throws InvalidArgumentException
     */
    public function calculateOrder(array $itemsInput, float $discountAmount = 0.0, float $additionalFee = 0.0): array
    {
        if (count($itemsInput) < 1) {
            throw new InvalidArgumentException('Pesanan wajib memiliki minimal 1 item.');
        }

        if (!is_finite($discountAmount) || $discountAmount < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh bernilai negatif.');
        }

        if (!is_finite($additionalFee) || $additionalFee < 0) {
            throw new InvalidArgumentException('Biaya tambahan tidak boleh bernilai negatif.');
        }

        $calculatedItems = [];
        $subtotalItems   = '0.00';
        $totalQty        = 0;

        $index = 0;
        foreach ($itemsInput as $itemInput) {
            $index++;
            if (!is_array($itemInput)) {
                throw new InvalidArgumentException("Item #{$index}: Format data item tidak valid.");
            }
            try {
                $calc = $this->calculateItem($itemInput);
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException("Item #{$index}: " . $e->getMessage(), 0, $e);
            }

            $calculatedItems[] = $calc;
            $subtotalItems     = $this->add($subtotalItems, $this->dec($calc['subtotal']));
            $totalQty         += (int) $calc['quantity'];
        }

        $discountDec   = $this->dec($discountAmount);
        $additionalDec = $this->dec($additionalFee);
        $grossTotal    = $this->add($subtotalItems, $additionalDec);

        if ($this->cmp($discountDec, $grossTotal) > 0) {
            throw new InvalidArgumentException(
                'Diskon tidak boleh melebihi subtotal item ditambah biaya tambahan.'
            );
        }

        $totalTagihan = $this->sub($grossTotal, $discountDec);
        if ($this->cmp($totalTagihan, '0.00') < 0) {
            $totalTagihan = '0.00';
        }

        return [
            'items'           => $calculatedItems,
            'total_qty'       => $totalQty,
            'subtotal_items'  => $this->toFloat($subtotalItems),
            'discount_amount' => $this->toFloat($discountDec),
            'additional_fee'  => $this->toFloat($additionalDec),
            'total_tagihan'   => $this->toFloat($totalTagihan),
        ];
    }

    /**
     * Normalize & validate item size breakdown and ensure sum matches explicit quantity.
     *
     * @return array{0: array<int, array{size_label: string, quantity: int}>, 1: int}
     */
    private function resolveSizesAndQuantity(array $input): array
    {
        $hasSizesKey = array_key_exists('sizes', $input) && is_array($input['sizes']) && count($input['sizes']) > 0;
        $hasExplicitQty = array_key_exists('quantity', $input)
            && $input['quantity'] !== null
            && $input['quantity'] !== '';

        $explicitQty = null;
        if ($hasExplicitQty) {
            if (filter_var($input['quantity'], FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException('Jumlah pcs item harus berupa bilangan bulat.');
            }
            $explicitQty = (int) $input['quantity'];
            if ($explicitQty < 1) {
                throw new InvalidArgumentException('Jumlah pcs item minimal 1 pcs.');
            }
        }

        if (!$hasSizesKey) {
            if ($explicitQty === null || $explicitQty < 1) {
                throw new InvalidArgumentException('Rincian ukuran atau jumlah pcs minimal 1 wajib diisi.');
            }
            return [[], $explicitQty];
        }

        $aggregated = [];
        $sizesSum = 0;

        foreach ($input['sizes'] as $key => $entry) {
            if (is_array($entry)) {
                $rawLabel = trim((string) ($entry['size_label'] ?? $entry['size'] ?? ''));
                $rawQty   = $entry['quantity'] ?? 0;
            } else {
                // Support associative shorthand ['S' => 5, 'M' => 10]
                $rawLabel = trim((string) $key);
                $rawQty   = $entry;
            }

            if ($rawQty === '' || $rawQty === null) {
                $rawQty = 0;
            }

            if (filter_var($rawQty, FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException("Jumlah untuk ukuran '{$rawLabel}' harus berupa bilangan bulat.");
            }
            $qty = (int) $rawQty;
            if ($qty < 0) {
                throw new InvalidArgumentException("Jumlah untuk ukuran '{$rawLabel}' tidak boleh negatif.");
            }
            if ($qty === 0) {
                continue;
            }

            if ($rawLabel === '') {
                throw new InvalidArgumentException('Label ukuran tidak boleh kosong untuk jumlah lebih dari 0.');
            }
            if (mb_strlen($rawLabel) > 32) {
                throw new InvalidArgumentException("Label ukuran '{$rawLabel}' maksimal 32 karakter.");
            }

            $upper = strtoupper($rawLabel);
            $normalizedLabel = in_array($upper, self::STANDARD_SIZES, true) ? $upper : $rawLabel;
            $dedupKey = mb_strtolower($normalizedLabel);

            if (!isset($aggregated[$dedupKey])) {
                $aggregated[$dedupKey] = [
                    'size_label' => $normalizedLabel,
                    'quantity'   => 0,
                ];
            }
            $aggregated[$dedupKey]['quantity'] += $qty;
            $sizesSum += $qty;
        }

        if ($sizesSum < 1) {
            throw new InvalidArgumentException('Total jumlah pada rincian ukuran minimal 1 pcs.');
        }

        if ($explicitQty !== null && $explicitQty !== $sizesSum) {
            throw new InvalidArgumentException(
                "Jumlah pcs ({$explicitQty}) tidak sesuai dengan total rincian ukuran ({$sizesSum})."
            );
        }

        return [array_values($aggregated), $sizesSum];
    }

    private function normalizeMaterialTypeCode(string $raw): string
    {
        $lower = strtolower(trim($raw));
        return match ($lower) {
            'a', 'type_a', 'tipe a', 'tipe_a' => 'type_a',
            'b', 'type_b', 'tipe b', 'tipe_b' => 'type_b',
            default => $lower,
        };
    }

    private function materialTypeCodeToKey(string $code): string
    {
        return match (strtolower($code)) {
            'type_a' => 'A',
            'type_b' => 'B',
            default => strtoupper($code),
        };
    }

    private function normalizeLogoKey(string $raw): ?string
    {
        return match ($raw) {
            '', 'none', 'logo_none' => 'none',
            'bordir', 'logo_bordir', 'embroidery' => 'bordir',
            'rubber', 'logo_rubber' => 'rubber',
            default => null,
        };
    }

    private function logoCodeToKey(string $code): string
    {
        return match (strtolower($code)) {
            'logo_none'   => 'none',
            'logo_bordir' => 'bordir',
            'logo_rubber' => 'rubber',
            default       => strtolower($code),
        };
    }

    private function normalizeCollarKey(string $raw): ?string
    {
        return match ($raw) {
            '', 'none', 'collar_none', 'standar', 'standard' => 'none',
            'wangky_bahan', 'collar_wangky_bahan' => 'wangky_bahan',
            'wangky_rib', 'collar_wangky_rib' => 'wangky_rib',
            'wangky_rajut', 'collar_wangky_rajut' => 'wangky_rajut',
            default => null,
        };
    }

    private function collarCodeToKey(string $code): string
    {
        return match (strtolower($code)) {
            'collar_none'         => 'none',
            'collar_wangky_bahan' => 'wangky_bahan',
            'collar_wangky_rib'   => 'wangky_rib',
            'collar_wangky_rajut' => 'wangky_rajut',
            default               => strtolower($code),
        };
    }

    private function parseBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            $lower = strtolower(trim($value));
            if (in_array($lower, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($lower, ['0', 'false', 'no', 'off', ''], true)) {
                return false;
            }
        }
        throw new InvalidArgumentException('Nilai pilihan tambahan kancing tidak valid.');
    }

    private function dec(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }
        return number_format(round((float) $value, 2), 2, '.', '');
    }

    private function add(string $a, string $b): string
    {
        if (function_exists('bcadd')) {
            return bcadd($a, $b, 2);
        }
        return number_format(round(((int) round((float) $a * 100) + (int) round((float) $b * 100)) / 100, 2), 2, '.', '');
    }

    private function sub(string $a, string $b): string
    {
        if (function_exists('bcsub')) {
            return bcsub($a, $b, 2);
        }
        return number_format(round(((int) round((float) $a * 100) - (int) round((float) $b * 100)) / 100, 2), 2, '.', '');
    }

    private function mul(string $a, string $b): string
    {
        if (function_exists('bcmul')) {
            return bcmul($a, $b, 2);
        }
        return number_format(round(((float) $a) * ((float) $b), 2), 2, '.', '');
    }

    private function cmp(string $a, string $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp($a, $b, 2);
        }
        return (int) round((float) $a * 100) <=> (int) round((float) $b * 100);
    }

    private function toFloat(string $decimal): float
    {
        return round((float) $decimal, 2);
    }
}
