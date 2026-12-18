<?php
/**
 * Comprehensive Verification Suite for task-revisi.md Section 10
 * Covers: 10.1 Attendance, 10.2 Pricing (all 13 scenarios), 10.3 Workflow (9 stages + delivery/pickup), 10.4 RBAC & Full Access & Audit Logs
 */

require_once __DIR__ . '/../core/bootstrap.php';

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ProductionWorkflowService;
use App\Services\RbacService;
use Core\Database;

$passed = 0;
$failed = 0;
$failures = [];

function check(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed, $failures;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        $failures[] = "{$name}" . ($detail ? " ({$detail})" : '');
        echo "  [FAIL] {$name}" . ($detail ? " -- {$detail}" : '') . "\n";
    }
}

function expectThrows(string $name, callable $fn, ?string $mustContain = null): void
{
    try {
        $fn();
        check($name, false, 'Expected exception was not thrown');
    } catch (\Throwable $e) {
        if ($mustContain !== null && stripos($e->getMessage(), $mustContain) === false) {
            check($name, false, "Unexpected message: {$e->getMessage()}");
        } else {
            check($name, true);
        }
    }
}

$pdo = Database::pdo();
$pdo->beginTransaction();

try {
    echo "\n=== 10.1 MODUL A: ABSENSI GPS-ONLY ===\n";
    $empDashHtml = file_get_contents(__DIR__ . '/../views/employees/dashboard.php');
    $attCtrlCode = file_get_contents(__DIR__ . '/../app/Http/Controllers/AttendanceController.php');
    check('10.1.1 Tidak ada input kamera/swafoto di halaman absensi',
        stripos($empDashHtml, 'selfie_file') === false && stripos($empDashHtml, 'capture="user"') === false && stripos($empDashHtml, 'openCamera') === false
    );
    check('10.1.2 Tidak ada hidden input employee_id yang dapat dipalsukan di form absensi',
        stripos($empDashHtml, 'name="employee_id"') === false && stripos($attCtrlCode, 'selfie_file') === false
    );

    $attSvc = new AttendanceService();
    expectThrows('10.1.3 Koordinat di luar rentang (999, 999) ditolak', fn() => $attSvc->checkIn(1, 999.0, 999.0));
    expectThrows('10.1.4 Koordinat Null Island (0, 0) ditolak', fn() => $attSvc->checkIn(1, 0.0, 0.0));

    $office = Database::fetch('SELECT * FROM offices WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
    $emp = Employee::first();
    // Clear today's attendance for test employee inside rolled-back tx
    Database::query('DELETE FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ?', [$emp->id, date('Y-m-d')]);

    // Ensure BYPASS_GEOFENCE is false for strict radius test
    $_ENV['BYPASS_GEOFENCE'] = 'false';
    expectThrows('10.1.5 Koordinat di luar radius ditolak', fn() => $attSvc->checkIn((int)$emp->id, (float)$office['latitude'] + 0.5, (float)$office['longitude'] + 0.5, null, (int)$office['id']), 'luar radius');

    $attIn = $attSvc->checkIn((int)$emp->id, (float)$office['latitude'], (float)$office['longitude'], 'Test GPS in', (int)$office['id']);
    check('10.1.6 Check-in GPS di dalam radius berhasil tanpa foto',
        $attIn->id > 0 && $attIn->check_in_photo === null && $attIn->location_validation_status === 'valid'
    );
    $attOut = $attSvc->checkOut((int)$emp->id, (float)$office['latitude'], (float)$office['longitude'], 'Test GPS out', (int)$office['id']);
    check('10.1.7 Check-out GPS di dalam radius berhasil tanpa foto',
        $attOut->check_out_time !== null && $attOut->check_out_photo === null
    );

    echo "\n=== 10.2 MODUL B: PRICING ENGINE & PEMESANAN MANUAL ===\n";
    $pricing = new PricingService();

    // 1. Silver Half Print + Tipe A
    $r1 = $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'half_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'sizes' => [['size_label' => 'L', 'quantity' => 10]]]);
    check('10.2.1 Silver Half Print + Tipe A = Rp130.000', $r1['unit_price'] === 130000.0 && $r1['subtotal'] === 1300000.0);

    // 2. Silver Half Print + Tipe B
    $r2 = $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'half_print', 'material_type' => 'B', 'material_name' => 'Emboss Topo', 'logo_type' => 'none', 'sizes' => [['size_label' => 'M', 'quantity' => 5]]]);
    check('10.2.2 Silver Half Print + Tipe B = Rp140.000', $r2['unit_price'] === 140000.0 && $r2['subtotal'] === 700000.0);

    // 3. Silver Full Print + Tipe A + bordir
    $r3 = $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Benzema', 'logo_type' => 'bordir', 'sizes' => [['size_label' => 'XL', 'quantity' => 12]]]);
    check('10.2.3 Silver Full Print + Tipe A + bordir = Rp160.000', $r3['unit_price'] === 160000.0 && $r3['subtotal'] === 1920000.0);

    // 4. Silver Full Print + Tipe B + bordir
    $r4 = $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'full_print', 'material_type' => 'B', 'material_name' => 'Airwalk', 'logo_type' => 'bordir', 'sizes' => [['size_label' => 'L', 'quantity' => 10]]]);
    check('10.2.4 Silver Full Print + Tipe B + bordir = Rp170.000', $r4['unit_price'] === 170000.0 && $r4['subtotal'] === 1700000.0);

    // 5. Gold Half Print + Tipe A
    $r5 = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'half_print', 'material_type' => 'A', 'material_name' => 'Pique', 'logo_type' => 'none', 'collar_type' => 'none', 'has_button' => false, 'sizes' => [['size_label' => 'M', 'quantity' => 10]]]);
    check('10.2.5 Gold Half Print + Tipe A = Rp175.000', $r5['unit_price'] === 175000.0);

    // 6. Gold Full Print + Tipe B + rubber
    $r6 = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'B', 'material_name' => 'Emboss Timnas', 'logo_type' => 'rubber', 'collar_type' => 'none', 'has_button' => false, 'sizes' => [['size_label' => 'L', 'quantity' => 10]]]);
    check('10.2.6 Gold Full Print + Tipe B + rubber = Rp235.000', $r6['unit_price'] === 235000.0);

    // 7. Gold dengan masing-masing pilihan kerah
    $r7a = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'collar_type' => 'wangky_bahan', 'has_button' => false, 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]);
    $r7b = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'collar_type' => 'wangky_rib', 'has_button' => false, 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]);
    $r7c = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'collar_type' => 'wangky_rajut', 'has_button' => false, 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]);
    check('10.2.7 Gold semua tipe kerah (Bahan +10k, Rib +15k, Rajut +20k)',
        $r7a['unit_price'] === 210000.0 && $r7b['unit_price'] === 215000.0 && $r7c['unit_price'] === 220000.0
    );

    // 8. Gold dengan tambahan kancing
    $r8 = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'half_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'collar_type' => 'wangky_bahan', 'has_button' => true, 'sizes' => [['size_label' => 'S', 'quantity' => 2]]]);
    check('10.2.8 Gold + Wangky Bahan + Kancing (+5k) = Rp190.000', $r8['unit_price'] === 190000.0 && $r8['button_fee'] === 5000.0);

    // 9. Exact spec example: Gold Full Print + Tipe B + rubber + Wangky rajut + kancing x 20 = 5.200.000
    $r9 = $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'B', 'material_name' => 'Dron Nidle', 'logo_type' => 'rubber', 'collar_type' => 'wangky_rajut', 'has_button' => true, 'sizes' => [['size_label' => 'M', 'quantity' => 8], ['size_label' => 'L', 'quantity' => 7], ['size_label' => 'XL', 'quantity' => 5]]]);
    check('10.2.9 Contoh spec Gold Full + B + Rubber + Rajut + Kancing x20 = Rp5.200.000',
        $r9['unit_price'] === 260000.0 && $r9['quantity'] === 20 && $r9['subtotal'] === 5200000.0
    );

    // Invalid combinations rejected
    expectThrows('10.2.9b Silver + Logo Rubber ditolak', fn() => $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'rubber', 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]));
    expectThrows('10.2.9c Silver + Kerah Wangky ditolak', fn() => $pricing->calculateItem(['package_code' => 'silver', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'none', 'collar_type' => 'wangky_bahan', 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]));
    expectThrows('10.2.9d Gold + Logo Bordir ditolak', fn() => $pricing->calculateItem(['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'bordir', 'sizes' => [['size_label' => 'L', 'quantity' => 1]]]));

    // 10-13. Multi-item order, discount, additional fee, DP + 2nd payment, master price change immutability
    $cust = Customer::first();
    $superAdmin = User::find(1);
    $orderSvc = new OrderService();
    $order = $orderSvc->createOrderWithItems(
        [
            'customer_id' => $cust->id,
            'nama_team' => 'Tim Verifikasi Automated',
            'tanggal_masuk' => date('Y-m-d'),
            'deadline' => date('Y-m-d', strtotime('+10 days')),
            'discount_amount' => 200000,
            'additional_fee' => 50000,
            'catatan' => 'Test multi-item',
        ],
        [
            ['package_code' => 'gold', 'print_type' => 'full_print', 'material_type' => 'B', 'material_name' => 'Dron Nidle', 'logo_type' => 'rubber', 'collar_type' => 'wangky_rajut', 'has_button' => true, 'sizes' => [['size_label' => 'L', 'quantity' => 10], ['size_label' => '3XL', 'quantity' => 10]]],
            ['package_code' => 'silver', 'print_type' => 'half_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'bordir', 'sizes' => [['size_label' => 'S', 'quantity' => 5], ['size_label' => 'M', 'quantity' => 5]]],
        ],
        ['amount' => 2000000, 'payment_method' => 'bank_transfer', 'payment_date' => date('Y-m-d'), 'notes' => 'DP awal'],
        (int)$superAdmin->id
    );
    // Expected: (260k*20=5.200k) + (140k*10=1.400k) = 6.600k - 200k + 50k = 6.450.000; DP 2.000.000 => Sisa 4.450.000
    check('10.2.10-11 Multi-item + ukuran khusus + diskon + biaya tambahan = Rp6.450.000',
        (float)$order->subtotal_items === 6600000.0 && (float)$order->total_tagihan === 6450000.0 && (float)$order->sisa_tagihan === 4450000.0 && $order->status_pembayaran === 'DP'
    );

    // 12. 2nd payment settles order to Lunas
    $inv = Database::fetch("SELECT * FROM invoices WHERE order_id = ? LIMIT 1", [$order->id]);
    Payment::create([
        'invoice_id' => $inv['id'],
        'payment_date' => date('Y-m-d'),
        'amount' => 4450000.00,
        'payment_method' => 'qris',
        'reference_number' => 'PAY-TEST-2',
        'notes' => 'Pelunasan',
    ]);
    $orderSvc->recalculatePaymentStatus($order);
    $freshOrder = Order::find($order->id);
    check('10.2.12 DP + pembayaran ke-2 otomatis mengubah status menjadi Lunas & sisa Rp0',
        $freshOrder->status_pembayaran === 'Lunas' && (float)$freshOrder->sisa_tagihan === 0.0
    );

    // 13. Master price update does NOT alter historical order snapshot
    Database::query("UPDATE product_packages SET full_print_price = 999000.00 WHERE code = 'gold'");
    $savedItems = $freshOrder->items();
    check('10.2.13 Perubahan harga master tidak mengubah snapshot harga pesanan lama',
        count($savedItems) === 2 && (float)$savedItems[0]->unit_price === 260000.0 && (float)$freshOrder->total_tagihan === 6450000.0
    );

    echo "\n=== 10.3 MODUL C: WORKFLOW PRODUKSI 9 TAHAP & DELIVERY/PICKUP ===\n";
    $wf = new ProductionWorkflowService();
    $stages = $wf->ensureStagesInitialized((int)$order->id, (int)$superAdmin->id);
    check('10.3.1 Inisialisasi 9 tahap berurutan & Tahap 1 Input Pesanan disetujui',
        count($stages) === 9 && $stages[0]->stage_code === 'input_pesanan' && $stages[0]->status === 'disetujui'
    );

    // Create specialist test users cleanly inside rolled-back transaction
    $makeUser = function (string $roleName, string $email) {
        $role = Role::firstWhere('name', $roleName);
        return User::create([
            'name' => 'Test ' . $roleName,
            'email' => $email,
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
            'role_id' => $role->id,
            'is_active' => 1,
            'is_full_access' => 0,
        ]);
    };
    $uDesainer = $makeUser('Desainer', 't-desainer@test.local');
    $uLayout   = $makeUser('Layouting', 't-layout@test.local');
    $uPrint    = $makeUser('Operator Print', 't-print@test.local');
    $uPress    = $makeUser('Operator Press', 't-press@test.local');
    $uPola     = $makeUser('Tim Pola', 't-pola@test.local');
    $uJahit    = $makeUser('Tim Jahit', 't-jahit@test.local');
    $uQc       = $makeUser('QC/Finishing', 't-qc@test.local');
    $uDelivery = $makeUser('Admin Pengiriman', 't-deliv@test.local');
    $uPegawai  = $makeUser('Pegawai', 't-pegawai@test.local');

    // Lock check: stage 3 (layouting) cannot start before stage 2 (desain) is approved
    expectThrows('10.3.2 Tahap 3 Layouting terkunci sebelum Tahap 2 Desain disetujui', fn() => $wf->startStage((int)$stages[2]->id, $uLayout));
    // Unauthorized user check
    expectThrows('10.3.3 Pegawai tanpa permission tidak bisa memulai Desain', fn() => $wf->startStage((int)$stages[1]->id, $uPegawai));

    // Start & Submit Desain
    $stDesain = $wf->startStage((int)$stages[1]->id, $uDesainer, 'Mulai mockup');
    $verBefore = $stDesain->version;
    $stDesain = $wf->submitStage((int)$stDesain->id, $uDesainer, ['work_notes' => 'Mockup v1 siap'], $verBefore);
    check('10.3.4 Desainer berhasil submit -> Menunggu Verifikasi', $stDesain->status === 'menunggu_verifikasi');

    // Concurrency check with stale version
    expectThrows('10.3.5 Concurrency guard menolak stale expected_version', fn() => $wf->verifyStage((int)$stDesain->id, $uLayout, 'approve', 'ok', $verBefore), 'diubah oleh pengguna lain');

    // Self-approval block (even for Full Access user!)
    RbacService::setFullAccess($superAdmin, $uDesainer, true, 'Test Full Access self-approve guard');
    expectThrows('10.3.6 Larangan self-approval (termasuk Full Access user)', fn() => $wf->verifyStage((int)$stDesain->id, $uDesainer, 'approve', 'Self OK'), 'sendiri');
    RbacService::setFullAccess($superAdmin, $uDesainer, false, 'Revoke after self-approve test');

    // Revision with mandatory notes
    expectThrows('10.3.7 Revisi tanpa catatan ditolak', fn() => $wf->verifyStage((int)$stDesain->id, $uLayout, 'revise', ''));
    $stDesain = $wf->verifyStage((int)$stDesain->id, $uLayout, 'revise', 'Perbaiki warna kerah');
    check('10.3.8 Verifier mengembalikan ke Revisi dengan catatan', $stDesain->status === 'revisi' && $stDesain->revision_notes === 'Perbaiki warna kerah');

    // Re-submit & Approve stages 2..8
    $stDesain = $wf->submitStage((int)$stDesain->id, $uDesainer, ['work_notes' => 'Mockup v2 revisi selesai']);
    $stDesain = $wf->verifyStage((int)$stDesain->id, $uLayout, 'approve', 'ACC');
    check('10.3.9 Desain disetujui oleh verifier terpisah', $stDesain->status === 'disetujui' && (int)$stDesain->executed_by === (int)$uDesainer->id && (int)$stDesain->verified_by === (int)$uLayout->id);

    // Run Layout -> Print -> Press
    $wf->submitStage((int)$stages[2]->id, $uLayout, ['work_notes' => 'Layout final']);
    $wf->verifyStage((int)$stages[2]->id, $uPrint, 'approve');
    $wf->submitStage((int)$stages[3]->id, $uPrint, ['work_notes' => 'Sublime selesai']);
    $wf->verifyStage((int)$stages[3]->id, $uPress, 'approve');
    $wf->submitStage((int)$stages[4]->id, $uPress, ['work_notes' => 'Press selesai']);
    $wf->verifyStage((int)$stages[4]->id, $uPola, 'approve');

    // Stage 6 Pola requires bordir/sablon
    expectThrows('10.3.10 Tahap Pola tanpa pilihan Bordir/Sablon ditolak', fn() => $wf->submitStage((int)$stages[5]->id, $uPola, ['work_notes' => 'Potong pola']));
    $stPola = $wf->submitStage((int)$stages[5]->id, $uPola, ['work_notes' => 'Potong pola bordir', 'pattern_process' => 'bordir']);
    check('10.3.11 Tahap Pola menyimpan proses Bordir & sinkron ke order_items', $stPola->pattern_process === 'bordir');
    $wf->verifyStage((int)$stages[5]->id, $uJahit, 'approve');

    // Stage 7 Jahit -> Stage 8 Finishing/QC
    $wf->submitStage((int)$stages[6]->id, $uJahit, ['work_notes' => 'Jahit selesai']);
    $wf->verifyStage((int)$stages[6]->id, $uQc, 'approve');

    // Delivery locked before QC approved
    expectThrows('10.3.12 Pengiriman terkunci sebelum Finishing & QC disetujui', fn() => $wf->recordDelivery((int)$order->id, $uDelivery, ['fulfillment_type' => 'pickup', 'pickup_person_name' => 'Budi', 'picked_up_at' => date('Y-m-d H:i:s')]));

    // Complete QC (submitted by uQc, verified by uDelivery)
    $wf->submitStage((int)$stages[7]->id, $uQc, ['work_notes' => 'QC lolos']);
    $wf->verifyStage((int)$stages[7]->id, $uDelivery, 'approve');

    // Delivery Kirim (dikirim -> not yet Selesai, diterima -> Selesai)
    $wf->recordDelivery((int)$order->id, $uDelivery, [
        'fulfillment_type' => 'kirim',
        'recipient_name' => 'Andi Penerima',
        'recipient_phone' => '08123456789',
        'shipping_address' => 'Jl. Asia Afrika No. 1, Bandung',
        'courier_name' => 'JNE Cargo',
        'shipped_at' => date('Y-m-d H:i:s'),
        'tracking_number' => 'JNE-123456',
        'delivery_status' => 'dikirim',
    ]);
    check('10.3.13 Kirim status "dikirim" belum menandai pesanan Selesai', Order::find($order->id)->status_produksi !== 'Selesai');

    $wf->recordDelivery((int)$order->id, $uDelivery, [
        'fulfillment_type' => 'kirim',
        'recipient_name' => 'Andi Penerima',
        'recipient_phone' => '08123456789',
        'shipping_address' => 'Jl. Asia Afrika No. 1, Bandung',
        'courier_name' => 'JNE Cargo',
        'shipped_at' => date('Y-m-d H:i:s'),
        'tracking_number' => 'JNE-123456',
        'delivery_status' => 'diterima',
    ]);
    check('10.3.14 Kirim status "diterima" menyelesaikan Tahap 9 & status Selesai', Order::find($order->id)->status_produksi === 'Selesai');

    // Override test with mandatory reason
    expectThrows('10.3.15 Override tanpa alasan ditolak', fn() => $wf->overrideStage((int)$stages[8]->id, $superAdmin, 'diproses', ''));
    $ov = $wf->overrideStage((int)$stages[8]->id, $superAdmin, 'diproses', 'Koreksi nomor resi');
    check('10.3.16 Override oleh Super Admin dengan alasan berhasil & tercatat', $ov->status === 'diproses' && $ov->override_reason === 'Koreksi nomor resi');

    // Pickup test
    $wf->recordDelivery((int)$order->id, $uDelivery, [
        'fulfillment_type' => 'pickup',
        'pickup_person_name' => 'Manager Tim Garuda',
        'picked_up_at' => date('Y-m-d H:i:s'),
    ]);
    check('10.3.17 Pickup dengan serah terima menyelesaikan pesanan (Selesai)', Order::find($order->id)->status_produksi === 'Selesai');

    echo "\n=== 10.4 MODUL D: RBAC GRANULAR, FULL ACCESS & AUDIT LOG ===\n";
    check('10.4.1 Default deny: Pegawai biasa tidak memiliki orders.create / roles.manage',
        !$uPegawai->can('orders.create') && !$uPegawai->can('roles.manage') && !$uPegawai->canAccessAdminPanel()
    );
    check('10.4.2 Specialist role: Desainer punya production_design.submit, tidak punya production_design.verify',
        $uDesainer->can('production_design.submit') && !$uDesainer->can('production_design.verify')
    );

    // Grant Full Access
    RbacService::setFullAccess($superAdmin, $uPegawai, true, 'Promosi koordinator operasional');
    check('10.4.3 Full Access diberikan -> akses semua modul operasional aktif langsung',
        $uPegawai->isFullAccess() && $uPegawai->canAccessAdminPanel() && $uPegawai->can('orders.create') && $uPegawai->can('pricing.manage') && $uPegawai->can('production.override')
    );
    check('10.4.4 Full Access TIDAK memiliki izin keamanan kritis (roles.manage, permissions.manage, users.full_access, security.super_admin)',
        !$uPegawai->can('roles.manage') && !$uPegawai->can('permissions.manage') && !$uPegawai->can('users.full_access') && !$uPegawai->can('security.super_admin')
    );
    expectThrows('10.4.5 Privilege escalation: user Full Access dilarang memberi Full Access ke orang lain',
        fn() => RbacService::setFullAccess($uPegawai, $uDesainer, true, 'Escalate')
    );
    $superRole = Role::firstWhere('name', 'Super Admin');
    expectThrows('10.4.6 Privilege escalation: non-Super-Admin dilarang assign role Super Admin',
        fn() => RbacService::assertCanAssignRole($uPegawai, (int)$superRole->id)
    );

    // Revoke Full Access -> immediate effect
    RbacService::setFullAccess($superAdmin, $uPegawai, false, 'Selesai penugasan');
    check('10.4.7 Full Access dicabut -> langsung berlaku pada pengecekan berikutnya',
        !$uPegawai->isFullAccess() && !$uPegawai->can('orders.create') && !$uPegawai->canAccessAdminPanel()
    );

    // Audit log recorded critical events
    $auditCount = (int) Database::fetch(
        "SELECT COUNT(*) AS c FROM audit_logs WHERE action IN ('full_access.granted', 'full_access.revoked', 'order.created', 'production.overridden', 'delivery.recorded')"
    )['c'];
    check('10.4.8 Audit log merekam seluruh aktivitas kritis (order, workflow, delivery, full_access)', $auditCount >= 5, "found={$auditCount}");

} finally {
    $pdo->rollBack();
}

echo "\n===================================================\n";
echo "TOTAL PASS: {$passed} | TOTAL FAIL: {$failed}\n";
if (!empty($failures)) {
    echo "FAILURES:\n - " . implode("\n - ", $failures) . "\n";
}
echo "===================================================\n";
exit($failed > 0 ? 1 : 0);
