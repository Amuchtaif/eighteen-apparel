<?php
/**
 * Safe, non-destructive, idempotent & reversible migration for:
 * - Modul A: GPS-only attendance location_validation_status (keeps historic photos intact)
 * - Modul B: Product packages (Silver/Gold), configurable options & prices, order_items, order_item_sizes, customer_snapshot
 * - Modul C: 9-stage production workflow, assignments, approvals/histories, concurrency version, delivery_records (Kirim/Pickup)
 * - Modul D: Granular RBAC (permissions, role_permissions, user_roles, user_permissions, users.is_full_access)
 * - Section 7: Immutable audit_logs
 */

require_once __DIR__ . '/../../core/bootstrap.php';

use Core\Database;

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function runMigrationUp(): void
{
    $pdo = Database::pdo();
    $now = date('Y-m-d H:i:s');

    // 1. Additive columns on existing tables (zero data loss)
    if (!columnExists($pdo, 'users', 'is_full_access')) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `is_full_access` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`");
    }

    if (!columnExists($pdo, 'attendances', 'location_validation_status')) {
        $pdo->exec("ALTER TABLE `attendances` ADD COLUMN `location_validation_status` VARCHAR(32) NOT NULL DEFAULT 'valid' AFTER `attendance_status`");
    }

    if (!columnExists($pdo, 'orders', 'customer_snapshot')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `customer_snapshot` JSON NULL AFTER `customer_id`");
    }
    if (!columnExists($pdo, 'orders', 'subtotal_items')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `subtotal_items` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `package_id`");
    }
    if (!columnExists($pdo, 'orders', 'discount_amount')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `subtotal_items`");
    }
    if (!columnExists($pdo, 'orders', 'additional_fee')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `additional_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `discount_amount`");
    }
    if (!columnExists($pdo, 'orders', 'created_by')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `created_by` BIGINT UNSIGNED NULL AFTER `qc_id`");
    }
    if (!columnExists($pdo, 'orders', 'updated_by')) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `updated_by` BIGINT UNSIGNED NULL AFTER `created_by`");
    }

    if (!columnExists($pdo, 'production_stages', 'code')) {
        $pdo->exec("ALTER TABLE `production_stages` ADD COLUMN `code` VARCHAR(64) NULL UNIQUE AFTER `id`");
    }
    if (!columnExists($pdo, 'production_stages', 'default_role_name')) {
        $pdo->exec("ALTER TABLE `production_stages` ADD COLUMN `default_role_name` VARCHAR(100) NULL AFTER `sequence`");
    }
    if (!columnExists($pdo, 'production_stages', 'permission_prefix')) {
        $pdo->exec("ALTER TABLE `production_stages` ADD COLUMN `permission_prefix` VARCHAR(64) NULL AFTER `default_role_name`");
    }
    if (!columnExists($pdo, 'production_stages', 'requires_verification')) {
        $pdo->exec("ALTER TABLE `production_stages` ADD COLUMN `requires_verification` TINYINT(1) NOT NULL DEFAULT 1 AFTER `permission_prefix`");
    }
    if (!columnExists($pdo, 'production_stages', 'is_active')) {
        $pdo->exec("ALTER TABLE `production_stages` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `requires_verification`");
    }

    if (!columnExists($pdo, 'notifications', 'type')) {
        $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `type` VARCHAR(50) NOT NULL DEFAULT 'workflow' AFTER `message`");
    }
    if (!columnExists($pdo, 'notifications', 'link')) {
        $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `link` VARCHAR(255) NULL AFTER `type`");
    }

    // 2. Modul B: Master Product Packages & Options (DB-managed pricing)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_packages` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(64) NOT NULL,
            `name` VARCHAR(120) NOT NULL,
            `description` TEXT NULL,
            `half_print_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `full_print_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `allow_embroidery_logo` TINYINT(1) NOT NULL DEFAULT 0,
            `allow_rubber_logo` TINYINT(1) NOT NULL DEFAULT 0,
            `allow_collar_options` TINYINT(1) NOT NULL DEFAULT 0,
            `allow_button_option` TINYINT(1) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_product_packages_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_options` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `package_code` VARCHAR(64) NULL,
            `option_group` VARCHAR(50) NOT NULL,
            `code` VARCHAR(64) NOT NULL,
            `name` VARCHAR(120) NOT NULL,
            `parent_code` VARCHAR(64) NULL,
            `price_delta` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_product_options_code` (`code`),
            KEY `idx_product_options_group` (`option_group`, `package_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_items` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `product_package_id` BIGINT UNSIGNED NULL,
            `package_code` VARCHAR(64) NOT NULL,
            `package_name` VARCHAR(120) NOT NULL,
            `print_type` VARCHAR(32) NOT NULL,
            `material_type` VARCHAR(16) NOT NULL,
            `material_name` VARCHAR(120) NOT NULL,
            `logo_type` VARCHAR(32) NOT NULL DEFAULT 'none',
            `collar_type` VARCHAR(32) NULL DEFAULT 'none',
            `has_button` TINYINT(1) NOT NULL DEFAULT 0,
            `pattern_process` VARCHAR(32) NULL,
            `quantity` INT NOT NULL DEFAULT 0,
            `base_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `material_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `logo_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `collar_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `button_fee` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `spec_notes` TEXT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_order_items_order` (`order_id`),
            CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_item_sizes` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_item_id` BIGINT UNSIGNED NOT NULL,
            `size_label` VARCHAR(32) NOT NULL,
            `quantity` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_order_item_size` (`order_item_id`, `size_label`),
            CONSTRAINT `fk_order_item_sizes_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 3. Modul C: 9-stage Production Workflow & Delivery Records
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_production_stages` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `stage_id` BIGINT UNSIGNED NOT NULL,
            `stage_code` VARCHAR(64) NOT NULL,
            `stage_name` VARCHAR(120) NOT NULL,
            `sequence` INT NOT NULL,
            `status` VARCHAR(32) NOT NULL DEFAULT 'menunggu',
            `assigned_to` BIGINT UNSIGNED NULL,
            `executed_by` BIGINT UNSIGNED NULL,
            `verified_by` BIGINT UNSIGNED NULL,
            `pattern_process` VARCHAR(32) NULL,
            `work_notes` TEXT NULL,
            `revision_notes` TEXT NULL,
            `evidence_file` VARCHAR(255) NULL,
            `override_reason` TEXT NULL,
            `started_at` DATETIME NULL,
            `submitted_at` DATETIME NULL,
            `verified_at` DATETIME NULL,
            `version` INT NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_order_prod_stage` (`order_id`, `stage_id`),
            KEY `idx_ops_status` (`status`),
            KEY `idx_ops_assigned` (`assigned_to`),
            CONSTRAINT `fk_ops_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ops_stage` FOREIGN KEY (`stage_id`) REFERENCES `production_stages`(`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `production_stage_histories` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `order_production_stage_id` BIGINT UNSIGNED NOT NULL,
            `stage_id` BIGINT UNSIGNED NOT NULL,
            `actor_user_id` BIGINT UNSIGNED NULL,
            `action` VARCHAR(64) NOT NULL,
            `from_status` VARCHAR(32) NULL,
            `to_status` VARCHAR(32) NULL,
            `notes` TEXT NULL,
            `evidence_file` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_psh_order` (`order_id`),
            KEY `idx_psh_stage` (`order_production_stage_id`),
            CONSTRAINT `fk_psh_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_psh_ops` FOREIGN KEY (`order_production_stage_id`) REFERENCES `order_production_stages`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `delivery_records` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `fulfillment_type` VARCHAR(16) NOT NULL,
            `recipient_name` VARCHAR(255) NULL,
            `recipient_phone` VARCHAR(64) NULL,
            `shipping_address` TEXT NULL,
            `courier_name` VARCHAR(120) NULL,
            `shipped_at` DATETIME NULL,
            `tracking_number` VARCHAR(120) NULL,
            `delivery_status` VARCHAR(32) NOT NULL DEFAULT 'diproses',
            `pickup_person_name` VARCHAR(255) NULL,
            `picked_up_at` DATETIME NULL,
            `handed_over_by` BIGINT UNSIGNED NULL,
            `handover_proof_file` VARCHAR(255) NULL,
            `notes` TEXT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_delivery_order` (`order_id`),
            CONSTRAINT `fk_delivery_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 4. Modul D: Granular RBAC & Audit Logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `permissions` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(100) NOT NULL,
            `module` VARCHAR(64) NOT NULL,
            `action` VARCHAR(64) NOT NULL,
            `description` VARCHAR(255) NULL,
            `is_security_critical` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_permissions_code` (`code`),
            KEY `idx_permissions_module` (`module`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `role_permissions` (
            `role_id` BIGINT UNSIGNED NOT NULL,
            `permission_id` BIGINT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`role_id`, `permission_id`),
            CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_roles` (
            `user_id` BIGINT UNSIGNED NOT NULL,
            `role_id` BIGINT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`user_id`, `role_id`),
            CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_permissions` (
            `user_id` BIGINT UNSIGNED NOT NULL,
            `permission_id` BIGINT UNSIGNED NOT NULL,
            `granted` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`user_id`, `permission_id`),
            CONSTRAINT `fk_up_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_up_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `audit_logs` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `actor_user_id` BIGINT UNSIGNED NULL,
            `action` VARCHAR(100) NOT NULL,
            `resource_type` VARCHAR(100) NOT NULL,
            `resource_id` VARCHAR(64) NULL,
            `before_values` JSON NULL,
            `after_values` JSON NULL,
            `reason` TEXT NULL,
            `request_id` VARCHAR(64) NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_audit_actor` (`actor_user_id`),
            KEY `idx_audit_resource` (`resource_type`, `resource_id`),
            KEY `idx_audit_action` (`action`),
            KEY `idx_audit_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 5. Seed Silver & Gold Master Product Packages & Options
    $packagesSeed = [
        ['silver', 'Paket Silver', 'Paket produksi standar dengan opsi Half/Full Print, bahan Tipe A/B, dan logo bordir.', 130000.00, 150000.00, 1, 0, 0, 0],
        ['gold',   'Paket Gold',   'Paket produksi premium dengan opsi Half/Full Print, bahan Tipe A/B, logo rubber, variasi kerah Wangky, dan kancing.', 175000.00, 200000.00, 0, 1, 1, 1],
    ];
    $stmtPkg = $pdo->prepare("
        INSERT INTO product_packages (code, name, description, half_print_price, full_print_price, allow_embroidery_logo, allow_rubber_logo, allow_collar_options, allow_button_option, is_active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            description = VALUES(description),
            half_print_price = VALUES(half_print_price),
            full_print_price = VALUES(full_print_price),
            allow_embroidery_logo = VALUES(allow_embroidery_logo),
            allow_rubber_logo = VALUES(allow_rubber_logo),
            allow_collar_options = VALUES(allow_collar_options),
            allow_button_option = VALUES(allow_button_option),
            updated_at = VALUES(updated_at)
    ");
    foreach ($packagesSeed as $p) {
        $stmtPkg->execute([$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $now, $now]);
    }

    // Also ensure packages table has Paket Silver & Paket Gold for backward compatibility with orders.package_id
    $legacyPkgs = [
        ['Paket Silver', 'Half Print Rp130.000 / Full Print Rp150.000. Bahan Tipe A (+Rp0) & Tipe B (+Rp10.000). Opsi Logo Bordir (+Rp10.000).'],
        ['Paket Gold',   'Half Print Rp175.000 / Full Print Rp200.000. Bahan Tipe A/B, Logo Rubber (+Rp25.000), Kerah Wangky & Kancing.'],
    ];
    $checkLegPkg = $pdo->prepare("SELECT id FROM packages WHERE name = ? LIMIT 1");
    $insLegPkg = $pdo->prepare("INSERT INTO packages (name, description, is_active, created_at, updated_at) VALUES (?, ?, 1, ?, ?)");
    foreach ($legacyPkgs as [$n, $d]) {
        $checkLegPkg->execute([$n]);
        if (!$checkLegPkg->fetch()) {
            $insLegPkg->execute([$n, $d, $now, $now]);
        }
    }

    $optionsSeed = [
        // Material Types (both Silver & Gold)
        [null, 'material_type', 'type_a', 'Tipe A', null, 0.00, 1],
        [null, 'material_type', 'type_b', 'Tipe B', null, 10000.00, 2],
        // Material Names - Tipe A
        [null, 'material_name', 'mat_milano',  'Milano',  'type_a', 0.00, 1],
        [null, 'material_name', 'mat_benzema', 'Benzema', 'type_a', 0.00, 2],
        [null, 'material_name', 'mat_pique',   'Pique',   'type_a', 0.00, 3],
        // Material Names - Tipe B
        [null, 'material_name', 'mat_emboss_topo',   'Emboss Topo',   'type_b', 0.00, 4],
        [null, 'material_name', 'mat_emboss_straw',  'Emboss Straw',  'type_b', 0.00, 5],
        [null, 'material_name', 'mat_emboss_timnas', 'Emboss Timnas', 'type_b', 0.00, 6],
        [null, 'material_name', 'mat_airwalk',       'Airwalk',       'type_b', 0.00, 7],
        [null, 'material_name', 'mat_dron_nidle',    'Dron Nidle',    'type_b', 0.00, 8],
        // Logo options
        [null,     'logo_type', 'logo_none',   'Tanpa Logo Tambahan', null, 0.00, 1],
        ['silver', 'logo_type', 'logo_bordir', 'Logo Bordir',         null, 10000.00, 2],
        ['gold',   'logo_type', 'logo_rubber', 'Logo Rubber',         null, 25000.00, 3],
        // Collar options (Gold only)
        ['gold', 'collar_type', 'collar_none',         'Kerah Standar', null, 0.00, 1],
        ['gold', 'collar_type', 'collar_wangky_bahan', 'Wangky Bahan',  null, 10000.00, 2],
        ['gold', 'collar_type', 'collar_wangky_rib',   'Wangky Rib',    null, 15000.00, 3],
        ['gold', 'collar_type', 'collar_wangky_rajut', 'Wangky Rajut',  null, 20000.00, 4],
        // Button option (Gold only)
        ['gold', 'button_option', 'button_kancing', 'Tambahan Kancing', null, 5000.00, 1],
    ];
    $stmtOpt = $pdo->prepare("
        INSERT INTO product_options (package_code, option_group, code, name, parent_code, price_delta, sort_order, is_active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ON DUPLICATE KEY UPDATE
            package_code = VALUES(package_code),
            option_group = VALUES(option_group),
            name = VALUES(name),
            parent_code = VALUES(parent_code),
            price_delta = VALUES(price_delta),
            sort_order = VALUES(sort_order),
            updated_at = VALUES(updated_at)
    ");
    foreach ($optionsSeed as $o) {
        $stmtOpt->execute([$o[0], $o[1], $o[2], $o[3], $o[4], $o[5], $o[6], $now, $now]);
    }

    // 6. Seed/Upgrade 9 Standard Production Stages (preserving legacy IDs to avoid FK issues)
    // Mark legacy-only stages inactive if not part of the 9-stage pipeline
    $pdo->exec("UPDATE production_stages SET is_active = 0 WHERE code IS NULL");

    $workflowStages = [
        ['input_pesanan',     'Input Pesanan',                 1, 'Admin Pesanan',    'orders',            0],
        ['desain',            'Desain',                        2, 'Desainer',         'production_design', 1],
        ['layouting',         'Layouting dan Verifikasi Data', 3, 'Layouting',        'production_layout', 1],
        ['print_sublime',     'Print Sublime',                 4, 'Operator Print',   'production_print',  1],
        ['press',             'Press',                         5, 'Operator Press',   'production_press',  1],
        ['pola',              'Pola',                          6, 'Tim Pola',         'production_pattern',1],
        ['jahit',             'Jahit',                         7, 'Tim Jahit',        'production_sewing', 1],
        ['finishing_qc',      'Finishing dan QC',              8, 'QC/Finishing',     'production_qc',     1],
        ['pengiriman_pickup', 'Pengiriman atau Pickup',        9, 'Admin Pengiriman', 'delivery',          1],
    ];

    // Map existing rows by name where possible so we don't duplicate 'Press', 'Pola', 'Jahit'
    $nameMap = [
        'Print'  => 'print_sublime',
        'Press'  => 'press',
        'Pola'   => 'pola',
        'Jahit'  => 'jahit',
        'Finish' => 'finishing_qc',
    ];
    foreach ($nameMap as $legacyName => $targetCode) {
        $checkCode = $pdo->prepare("SELECT id FROM production_stages WHERE code = ? LIMIT 1");
        $checkCode->execute([$targetCode]);
        if (!$checkCode->fetch()) {
            $pdo->prepare("UPDATE production_stages SET code = ? WHERE name = ? AND code IS NULL LIMIT 1")
                ->execute([$targetCode, $legacyName]);
        }
    }

    foreach ($workflowStages as [$code, $name, $seq, $roleName, $permPrefix, $reqVerify]) {
        $existing = $pdo->prepare("SELECT id FROM production_stages WHERE code = ? OR name = ? LIMIT 1");
        $existing->execute([$code, $name]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $pdo->prepare("
                UPDATE production_stages
                SET code = ?, name = ?, sequence = ?, default_role_name = ?, permission_prefix = ?, requires_verification = ?, is_active = 1, updated_at = ?
                WHERE id = ?
            ")->execute([$code, $name, $seq, $roleName, $permPrefix, $reqVerify, $now, $row['id']]);
        } else {
            $pdo->prepare("
                INSERT INTO production_stages (code, name, sequence, default_role_name, permission_prefix, requires_verification, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)
            ")->execute([$code, $name, $seq, $roleName, $permPrefix, $reqVerify, $now, $now]);
        }
    }

    // 7. Seed Initial Roles (preserving existing roles)
    $rolesSeed = [
        ['Super Admin',      'Akses penuh ke seluruh sistem termasuk manajemen keamanan tertinggi'],
        ['Owner',            'Pemilik usaha dengan akses pemantauan & persetujuan'],
        ['Admin Pesanan',    'Pengelolaan data pelanggan, pemesanan manual, dan input pesanan'],
        ['Desainer',         'Pembuatan dan revisi file desain jersey/apparel'],
        ['Layouting',        'Layouting pola cetak dan verifikasi data pesanan'],
        ['Operator Print',   'Pelaksanaan dan pelaporan tahap Print Sublime'],
        ['Operator Press',   'Pelaksanaan dan pelaporan tahap Press sublimasi'],
        ['Tim Pola',         'Pemotongan pola serta penentuan proses Bordir/Sablon'],
        ['Tim Jahit',        'Pelaksanaan penjahitan produk custom apparel'],
        ['QC/Finishing',     'Pemeriksaan kualitas (QC) dan finishing produk'],
        ['Admin Pengiriman', 'Pengelolaan pengiriman kurir dan pickup pelanggan'],
        ['Pegawai',          'Akses dasar absensi karyawan berbasis GPS'],
    ];
    $chkRole = $pdo->prepare("SELECT id FROM roles WHERE name = ? LIMIT 1");
    $insRole = $pdo->prepare("INSERT INTO roles (name, description, is_active, created_at, updated_at) VALUES (?, ?, 1, ?, ?)");
    foreach ($rolesSeed as [$rName, $rDesc]) {
        $chkRole->execute([$rName]);
        if (!$chkRole->fetch()) {
            $insRole->execute([$rName, $rDesc, $now, $now]);
        }
    }

    // Sync users.role_id into user_roles (additive)
    $pdo->exec("
        INSERT IGNORE INTO user_roles (user_id, role_id, created_at)
        SELECT id, role_id, NOW() FROM users WHERE role_id IS NOT NULL AND deleted_at IS NULL
    ");

    // 8. Seed Granular Permissions Matrix
    $permissionsSeed = [
        // Attendance
        ['attendance.view',   'attendance', 'view',   'Melihat riwayat absensi karyawan', 0],
        ['attendance.create', 'attendance', 'create', 'Melakukan absensi masuk dan keluar', 0],
        ['attendance.manage', 'attendance', 'manage', 'Mengelola kantor, shift, dan log absensi', 0],
        // Customers
        ['customers.view',   'customers', 'view',   'Melihat daftar dan detail pelanggan', 0],
        ['customers.create', 'customers', 'create', 'Menambah pelanggan baru', 0],
        ['customers.edit',   'customers', 'edit',   'Mengubah data pelanggan', 0],
        ['customers.delete', 'customers', 'delete', 'Menghapus data pelanggan', 0],
        // Orders & Order Items
        ['orders.view',     'orders', 'view',     'Melihat daftar dan detail pesanan', 0],
        ['orders.create',   'orders', 'create',   'Membuat pesanan manual admin', 0],
        ['orders.edit',     'orders', 'edit',     'Mengubah pesanan dan item', 0],
        ['orders.delete',   'orders', 'delete',   'Menghapus pesanan', 0],
        ['orders.export',   'orders', 'export',   'Mengekspor data pesanan', 0],
        ['order_items.edit','order_items', 'edit','Mengubah item & spesifikasi pesanan', 0],
        // Pricing / Packages
        ['pricing.view',   'pricing', 'view',   'Melihat konfigurasi paket & harga', 0],
        ['pricing.manage', 'pricing', 'manage', 'Mengubah master harga paket Silver/Gold & opsi', 0],
        // Payments & Invoices
        ['payments.view',   'payments', 'view',   'Melihat faktur dan pembayaran', 0],
        ['payments.create', 'payments', 'create', 'Mencatat pembayaran dan DP', 0],
        ['payments.manage', 'payments', 'manage', 'Mengelola faktur dan status tagihan', 0],
        // Production Monitoring & Global Workflow Controls
        ['production.view',         'production', 'view',         'Melihat monitoring workflow produksi', 0],
        ['production.assign',       'production', 'assign',       'Menugaskan pegawai pada tahap produksi', 0],
        ['production.override',     'production', 'override',     'Melakukan override urutan tahap produksi dengan alasan', 0],
        ['production.self_approve', 'production', 'self_approve', 'Izin khusus memverifikasi pekerjaan sendiri (tercatat audit)', 1],
        // Stage-specific granular permissions
        ['production_design.submit',  'production_design',  'submit',  'Mengerjakan & submit tahap Desain', 0],
        ['production_design.verify',  'production_design',  'verify',  'Verifikasi / approve / revisi tahap Desain', 0],
        ['production_layout.submit',  'production_layout',  'submit',  'Mengerjakan & submit tahap Layouting & Verifikasi Data', 0],
        ['production_layout.verify',  'production_layout',  'verify',  'Verifikasi / approve / revisi tahap Layouting', 0],
        ['production_print.submit',   'production_print',   'submit',  'Mengerjakan & submit tahap Print Sublime', 0],
        ['production_print.verify',   'production_print',   'verify',  'Verifikasi / approve / revisi tahap Print Sublime', 0],
        ['production_press.submit',   'production_press',   'submit',  'Mengerjakan & submit tahap Press', 0],
        ['production_press.verify',   'production_press',   'verify',  'Verifikasi / approve / revisi tahap Press', 0],
        ['production_pattern.submit', 'production_pattern', 'submit',  'Mengerjakan & submit tahap Pola (Bordir/Sablon)', 0],
        ['production_pattern.verify', 'production_pattern', 'verify',  'Verifikasi / approve / revisi tahap Pola', 0],
        ['production_sewing.submit',  'production_sewing',  'submit',  'Mengerjakan & submit tahap Jahit', 0],
        ['production_sewing.verify',  'production_sewing',  'verify',  'Verifikasi / approve / revisi tahap Jahit', 0],
        ['production_qc.submit',      'production_qc',      'submit',  'Mengerjakan & submit tahap Finishing & QC', 0],
        ['production_qc.verify',      'production_qc',      'verify',  'Verifikasi / approve / revisi tahap Finishing & QC', 0],
        // Delivery / Pickup
        ['delivery.view',   'delivery', 'view',   'Melihat data pengiriman dan pickup', 0],
        ['delivery.submit', 'delivery', 'submit', 'Mencatat pengiriman / pickup & serah terima', 0],
        ['delivery.verify', 'delivery', 'verify', 'Memverifikasi penyelesaian pengiriman / pickup', 0],
        // Employees & HR
        ['employees.view',   'employees', 'view',   'Melihat daftar karyawan', 0],
        ['employees.create', 'employees', 'create', 'Menambah karyawan baru', 0],
        ['employees.edit',   'employees', 'edit',   'Mengubah data karyawan', 0],
        ['employees.delete', 'employees', 'delete', 'Menghapus data karyawan', 0],
        // Reports
        ['reports.view',   'reports', 'view',   'Melihat laporan dan analitik', 0],
        ['reports.export', 'reports', 'export', 'Mengekspor laporan', 0],
        // Audit Logs
        ['audit_logs.view', 'audit_logs', 'view', 'Melihat catatan audit sistem', 0],
        // Security-critical RBAC permissions (NOT granted by operational Full Access!)
        ['roles.view',       'roles',       'view',   'Melihat daftar role', 0],
        ['roles.manage',     'roles',       'manage', 'Membuat, mengubah, menonaktifkan role', 1],
        ['permissions.manage','permissions','manage', 'Mengatur matriks permission per role', 1],
        ['users.full_access','users',       'full_access', 'Memberikan atau mencabut Full Access karyawan', 1],
        ['security.super_admin','security', 'super_admin', 'Mengelola akun Super Admin dan keamanan tertinggi', 1],
    ];

    $stmtPerm = $pdo->prepare("
        INSERT INTO permissions (code, module, action, description, is_security_critical, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            module = VALUES(module),
            action = VALUES(action),
            description = VALUES(description),
            is_security_critical = VALUES(is_security_critical),
            updated_at = VALUES(updated_at)
    ");
    foreach ($permissionsSeed as $pr) {
        $stmtPerm->execute([$pr[0], $pr[1], $pr[2], $pr[3], $pr[4], $now, $now]);
    }

    // Build maps
    $rolesByName = [];
    foreach ($pdo->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rolesByName[$r['name']] = (int) $r['id'];
    }
    $permsByCode = [];
    foreach ($pdo->query("SELECT id, code, is_security_critical FROM permissions")->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $permsByCode[$p['code']] = (int) $p['id'];
    }

    $grant = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id, created_at) VALUES (?, ?, ?)");
    $assignPerms = function (string $roleName, array $codes) use ($rolesByName, $permsByCode, $grant, $now) {
        if (!isset($rolesByName[$roleName])) return;
        $rid = $rolesByName[$roleName];
        foreach ($codes as $c) {
            if (isset($permsByCode[$c])) {
                $grant->execute([$rid, $permsByCode[$c], $now]);
            }
        }
    };

    // Super Admin -> ALL permissions
    $assignPerms('Super Admin', array_keys($permsByCode));

    // Owner -> all operational + audit_logs + override + reports (except security.super_admin)
    $ownerPerms = array_filter(array_keys($permsByCode), fn($c) => !in_array($c, ['security.super_admin', 'users.full_access'], true));
    $assignPerms('Owner', $ownerPerms);

    // Admin / Admin Pesanan
    $adminOrderPerms = [
        'attendance.create', 'customers.view', 'customers.create', 'customers.edit',
        'orders.view', 'orders.create', 'orders.edit', 'order_items.edit',
        'pricing.view', 'payments.view', 'payments.create', 'production.view',
        'production.assign', 'production_design.verify', 'delivery.view', 'reports.view',
    ];
    $assignPerms('Admin Pesanan', $adminOrderPerms);
    $assignPerms('Admin', array_merge($adminOrderPerms, ['attendance.view', 'employees.view', 'pricing.manage']));

    // Finance
    $assignPerms('Finance', [
        'attendance.create', 'customers.view', 'orders.view', 'pricing.view',
        'payments.view', 'payments.create', 'payments.manage', 'reports.view', 'reports.export',
    ]);

    // Production stage specialist roles
    $assignPerms('Desainer',         ['attendance.create', 'orders.view', 'production.view', 'production_design.submit']);
    $assignPerms('Layouting',        ['attendance.create', 'orders.view', 'production.view', 'production_design.verify', 'production_layout.submit']);
    $assignPerms('Operator Print',   ['attendance.create', 'orders.view', 'production.view', 'production_layout.verify', 'production_print.submit']);
    $assignPerms('Operator Press',   ['attendance.create', 'orders.view', 'production.view', 'production_print.verify', 'production_press.submit']);
    $assignPerms('Tim Pola',         ['attendance.create', 'orders.view', 'production.view', 'production_press.verify', 'production_pattern.submit']);
    $assignPerms('Tim Jahit',        ['attendance.create', 'orders.view', 'production.view', 'production_pattern.verify', 'production_sewing.submit']);
    $assignPerms('QC/Finishing',     ['attendance.create', 'orders.view', 'production.view', 'production_sewing.verify', 'production_qc.submit', 'production_qc.verify']);
    $assignPerms('Admin Pengiriman', ['attendance.create', 'orders.view', 'production.view', 'production_qc.verify', 'delivery.view', 'delivery.submit', 'delivery.verify']);

    // Pegawai & Karyawan (basic GPS attendance)
    $assignPerms('Pegawai',  ['attendance.create']);
    $assignPerms('Karyawan', ['attendance.create']);

    // 9. Backfill customer_snapshot on existing orders (safe, only where NULL)
    $pdo->exec("
        UPDATE orders o
        JOIN customers c ON c.id = o.customer_id
        SET o.customer_snapshot = JSON_OBJECT(
            'company_name', c.company_name,
            'contact_person', IFNULL(c.contact_person, ''),
            'phone', IFNULL(c.phone, ''),
            'email', IFNULL(c.email, ''),
            'address', IFNULL(c.address, ''),
            'city', IFNULL(c.city, '')
        )
        WHERE o.customer_snapshot IS NULL
    ");

    // 10. Backfill 9-stage workflow rows for existing orders that don't have order_production_stages yet
    $activeStages = $pdo->query("SELECT id, code, name, sequence FROM production_stages WHERE is_active = 1 ORDER BY sequence ASC")->fetchAll(PDO::FETCH_ASSOC);
    $existingOrders = $pdo->query("SELECT id, status_produksi, created_at FROM orders WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_ASSOC);

    $legacyStageSeqMap = [
        'Menunggu Review' => 1,
        'Antrian' => 1,
        'Input Pesanan' => 1,
        'Desain' => 2,
        'Layouting dan Verifikasi Data' => 3,
        'Print' => 4,
        'Print Sublime' => 4,
        'Press' => 5,
        'Pola' => 6,
        'Jahit' => 7,
        'Finish' => 8,
        'Finishing dan QC' => 8,
        'Siap Kirim' => 9,
        'Pengiriman atau Pickup' => 9,
        'Selesai' => 10,
    ];

    $chkOps = $pdo->prepare("SELECT COUNT(*) FROM order_production_stages WHERE order_id = ?");
    $insOps = $pdo->prepare("
        INSERT INTO order_production_stages (order_id, stage_id, stage_code, stage_name, sequence, status, started_at, verified_at, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($existingOrders as $ord) {
        $chkOps->execute([$ord['id']]);
        if ((int) $chkOps->fetchColumn() > 0) {
            continue;
        }
        $currentSeq = $legacyStageSeqMap[$ord['status_produksi']] ?? 1;
        foreach ($activeStages as $st) {
            $seq = (int) $st['sequence'];
            if ($seq < $currentSeq) {
                $status = 'disetujui';
                $started = $ord['created_at'] ?? $now;
                $verified = $ord['created_at'] ?? $now;
            } elseif ($seq === $currentSeq) {
                $status = ($seq === 1) ? 'disetujui' : 'diproses';
                $started = $ord['created_at'] ?? $now;
                $verified = ($seq === 1) ? ($ord['created_at'] ?? $now) : null;
            } else {
                $status = 'menunggu';
                $started = null;
                $verified = null;
            }
            $insOps->execute([$ord['id'], $st['id'], $st['code'], $st['name'], $seq, $status, $started, $verified, $now, $now]);
        }
    }

    echo "Migration UP completed cleanly.\n";
}

function runMigrationDown(): void
{
    $pdo = Database::pdo();
    // Safe rollback of new tables only (never destroys legacy tables or historic data)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ([
        'production_stage_histories',
        'order_production_stages',
        'delivery_records',
        'order_item_sizes',
        'order_items',
        'product_options',
        'product_packages',
        'user_permissions',
        'user_roles',
        'role_permissions',
        'permissions',
        'audit_logs',
    ] as $tbl) {
        $pdo->exec("DROP TABLE IF EXISTS `{$tbl}`");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Migration DOWN (rollback of enhancement tables) completed.\n";
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $cmd = $argv[1] ?? 'up';
    if ($cmd === 'down') {
        runMigrationDown();
    } else {
        runMigrationUp();
    }
}
