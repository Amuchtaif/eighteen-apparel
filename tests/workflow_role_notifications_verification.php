<?php
/**
 * End-to-End Verification Suite:
 * - Strict Per-Role Production Workflow (Desainer ONLY Desain, cross-role assign rejected, ownership guard)
 * - Full Workflow Notification Pipeline (assign, claim/start, submit, revise, approve + next-stage ready, delivery)
 * - Notification API Endpoints (GET /notifications, POST /notifications/{id}/read, POST /notifications/read-all + user isolation)
 * - Rendered HTML UI Checks (Desainer #18, Tim Jahit #10, Karyawan #9, Super Admin #1)
 */

require_once __DIR__ . '/../core/bootstrap.php';

use App\Models\Customer;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\ProductionWorkflowService;
use Core\Database;

$pass = 0;
$fail = 0;
$failures = [];

function vcheck(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail, $failures;
    if ($cond) {
        $pass++;
        echo "  [PASS] {$name}\n";
    } else {
        $fail++;
        $failures[] = $name . ($detail ? " ({$detail})" : '');
        echo "  [FAIL] {$name}" . ($detail ? " -- {$detail}" : '') . "\n";
    }
}

function vexpectThrows(string $name, callable $fn, ?string $mustContain = null): void
{
    try {
        $fn();
        vcheck($name, false, 'Expected exception was not thrown');
    } catch (\Throwable $e) {
        if ($mustContain !== null && stripos($e->getMessage(), $mustContain) === false) {
            vcheck($name, false, "Unexpected message: {$e->getMessage()}");
        } else {
            vcheck($name, true);
        }
    }
}

function renderAsUser(int $userId, string $method, string $uri, array $post = [], bool $json = false): array
{
    $parsedQuery = [];
    $qStr = parse_url($uri, PHP_URL_QUERY);
    if ($qStr) {
        parse_str($qStr, $parsedQuery);
    }
    $script = sprintf(
        '$_SERVER["SCRIPT_NAME"]="/index.php"; $_SERVER["REQUEST_METHOD"]=%s; $_SERVER["REQUEST_URI"]=%s; $_SERVER["HTTP_ACCEPT"]=%s; if ($_SERVER["REQUEST_METHOD"] !== "GET") { $_SERVER["HTTP_X_CSRF_TOKEN"] = "test_csrf_tok"; } $_GET=%s; $_POST=%s; require %s; require %s; Core\Session::start(); Core\Session::put("auth_user_id", %d); Core\Session::put("_csrf_token", "test_csrf_tok"); Core\Router::dispatch(Core\Request::capture());',
        var_export($method, true),
        var_export($uri, true),
        var_export($json ? 'application/json' : 'text/html', true),
        var_export($parsedQuery, true),
        var_export($post, true),
        var_export(realpath(__DIR__ . '/../core/bootstrap.php'), true),
        var_export(realpath(__DIR__ . '/../routes/web.php'), true),
        $userId
    );
    $tmp = tempnam(sys_get_temp_dir(), 'wf_');
    file_put_contents($tmp, "<?php\n" . $script);
    $out = [];
    $rc = 0;
    exec('d:\xampp\php\php.exe ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
    @unlink($tmp);
    $body = implode("\n", $out);
    $hasPhpErr = (bool) preg_match('/\b(Fatal error|Parse error|Warning:|Notice:|Uncaught )\b/', $body);
    return ['body' => $body, 'has_err' => $hasPhpErr, 'rc' => $rc];
}

echo "=== 1. TRANSACTIONAL WORKFLOW ROLE & NOTIFICATION TESTS ===\n";
$pdo = Database::pdo();
$pdo->beginTransaction();

try {
    $superAdmin = User::find(1);
    $wf = new ProductionWorkflowService();
    $cust = Customer::first();

    $makeUser = function (string $roleName, string $email): User {
        $role = Role::firstWhere('name', $roleName);
        return User::create([
            'name' => 'Spec ' . $roleName . ' ' . substr(md5($email), 0, 4),
            'email' => $email,
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
            'role_id' => $role->id,
            'is_active' => 1,
            'is_full_access' => 0,
        ]);
    };

    $desainerA = $makeUser('Desainer', 'desainer-a@verify.local');
    $desainerB = $makeUser('Desainer', 'desainer-b@verify.local');
    $layoutUser = $makeUser('Layouting', 'layout@verify.local');
    $printUser = $makeUser('Operator Print', 'print@verify.local');
    $pressUser = $makeUser('Operator Press', 'press@verify.local');
    $polaUser = $makeUser('Tim Pola', 'pola@verify.local');
    $jahitUser = $makeUser('Tim Jahit', 'jahit@verify.local');
    $qcUser = $makeUser('QC/Finishing', 'qc@verify.local');
    $deliveryUser = $makeUser('Admin Pengiriman', 'delivery@verify.local');
    $adminUser = $makeUser('Admin', 'admin-coord@verify.local');

    $order = (new OrderService())->createOrderWithItems(
        [
            'customer_id' => $cust->id,
            'nama_team' => 'Tim Uji Role Workflow',
            'tanggal_masuk' => date('Y-m-d'),
            'deadline' => date('Y-m-d', strtotime('+7 days')),
            'discount_amount' => 0,
            'additional_fee' => 0,
            'catatan' => 'Verifikasi role & notif',
        ],
        [
            ['package_code' => 'silver', 'print_type' => 'full_print', 'material_type' => 'A', 'material_name' => 'Milano', 'logo_type' => 'bordir', 'sizes' => [['size_label' => 'L', 'quantity' => 10]]],
        ],
        null,
        (int) $superAdmin->id
    );

    $stages = $wf->ensureStagesInitialized((int) $order->id, (int) $superAdmin->id);
    $byCode = [];
    foreach ($stages as $s) {
        $byCode[$s->stage_code] = $s;
    }

    // 1.1 Desainer capability profile
    $caps = $wf->getUserStageCapabilities($desainerA);
    vcheck('1.1 Desainer capabilities ONLY submit=desain, verify=[], is_coordinator=false',
        $caps['is_coordinator'] === false
        && $caps['submit_stages'] === ['desain']
        && $caps['verify_stages'] === []
        && $caps['relevant_stages'] === ['desain'],
        json_encode($caps)
    );

    // 1.2 Desainer CANNOT start or submit ANY stage other than desain (all 8 other stages!)
    $otherCodes = ['input_pesanan', 'layouting', 'print_sublime', 'press', 'pola', 'jahit', 'finishing_qc', 'pengiriman_pickup'];
    $blockedAll = true;
    foreach ($otherCodes as $code) {
        if ($wf->canUserSubmitStage($desainerA, $code, true) || $wf->canUserVerifyStage($desainerA, $code)) {
            $blockedAll = false;
        }
    }
    vcheck('1.2 Desainer cannot submit or verify ANY of the 8 non-desain stages', $blockedAll);
    vexpectThrows('1.3 Desainer blocked calling startStage on layouting', fn() => $wf->startStage((int) $byCode['layouting']->id, $desainerA), 'tidak memiliki izin');
    vexpectThrows('1.4 Desainer blocked calling submitStage on jahit', fn() => $wf->submitStage((int) $byCode['jahit']->id, $desainerA), 'tidak memiliki izin');
    vexpectThrows('1.5 Desainer blocked calling recordDelivery', fn() => $wf->recordDelivery((int) $order->id, $desainerA, ['fulfillment_type' => 'pickup', 'pickup_person_name' => 'X', 'picked_up_at' => date('Y-m-d H:i:s')]), 'tidak memiliki izin');

    // 1.6 Strict assignStage validation: reject mismatched role!
    vexpectThrows('1.6 assignStage rejects assigning Desainer to Jahit', fn() => $wf->assignStage((int) $byCode['jahit']->id, (int) $desainerA->id, $superAdmin), 'tidak sesuai dengan peran');
    vexpectThrows('1.7 assignStage rejects assigning Tim Jahit to Desain', fn() => $wf->assignStage((int) $byCode['desain']->id, (int) $jahitUser->id, $superAdmin), 'tidak sesuai dengan peran');
    vexpectThrows('1.8 assignStage rejects assigning Desainer to Print Sublime', fn() => $wf->assignStage((int) $byCode['print_sublime']->id, (int) $desainerA->id, $superAdmin), 'tidak sesuai dengan peran');

    // 1.9 getAssignableUsersForStage strictly filters & puts primary role first
    $assignableDesain = $wf->getAssignableUsersForStage('desain');
    $desainIds = array_column($assignableDesain, 'id');
    vcheck('1.9 getAssignableUsersForStage(desain) includes Desainer & excludes Tim Jahit / Operator Print',
        in_array((int) $desainerA->id, $desainIds, true)
        && !in_array((int) $jahitUser->id, $desainIds, true)
        && !in_array((int) $printUser->id, $desainIds, true)
        && ($assignableDesain[0]['is_primary_role'] ?? false) === true
    );

    // 1.10 Assign Desainer A to Desain -> creates unread assignment notification
    $beforeAssignCount = NotificationService::getUnreadCount((int) $desainerA->id);
    $wf->assignStage((int) $byCode['desain']->id, (int) $desainerA->id, $superAdmin);
    $afterAssignCount = NotificationService::getUnreadCount((int) $desainerA->id);
    $desainerNotifs = NotificationService::getForUser((int) $desainerA->id, 5);
    vcheck('1.10 assignStage notifies Desainer A with assignment notification & #production link',
        $afterAssignCount === $beforeAssignCount + 1
        && !empty($desainerNotifs)
        && $desainerNotifs[0]['type'] === 'assignment'
        && str_contains((string) $desainerNotifs[0]['link'], "/orders/{$order->id}#production")
    );

    // 1.11 Ownership guard: Desainer B CANNOT hijack stage assigned to Desainer A
    vexpectThrows('1.11 Ownership guard blocks Desainer B starting stage assigned to Desainer A', fn() => $wf->startStage((int) $byCode['desain']->id, $desainerB), 'sedang dikerjakan/ditugaskan');
    vexpectThrows('1.12 Ownership guard blocks Desainer B submitting stage assigned to Desainer A', fn() => $wf->submitStage((int) $byCode['desain']->id, $desainerB, ['work_notes' => 'Hijack']), 'sedang dikerjakan/ditugaskan');

    // 1.13 Reassignment notifies both new assignee (Desainer B) and previous assignee (Desainer A)
    $prevCountA = NotificationService::getUnreadCount((int) $desainerA->id);
    $prevCountB = NotificationService::getUnreadCount((int) $desainerB->id);
    $wf->assignStage((int) $byCode['desain']->id, (int) $desainerB->id, $superAdmin);
    vcheck('1.13 Reassigning notifies both new assignee & previous assignee',
        NotificationService::getUnreadCount((int) $desainerB->id) === $prevCountB + 1
        && NotificationService::getUnreadCount((int) $desainerA->id) === $prevCountA + 1
    );

    // 1.14 Start/Claim by Desainer B -> notifies coordinators (production.assign)
    $coordBefore = NotificationService::getUnreadCount((int) $adminUser->id);
    $wf->startStage((int) $byCode['desain']->id, $desainerB, 'Mulai desain jersey');
    $coordNotifs = NotificationService::getForUser((int) $adminUser->id, 5);
    vcheck('1.14 startStage notifies coordinators with claim notification',
        NotificationService::getUnreadCount((int) $adminUser->id) === $coordBefore + 1
        && $coordNotifs[0]['type'] === 'claim'
    );

    // 1.15 Submit by Desainer B -> notifies verifiers (Layouting)
    $layoutBefore = NotificationService::getUnreadCount((int) $layoutUser->id);
    $wf->submitStage((int) $byCode['desain']->id, $desainerB, ['work_notes' => 'Mockup v1']);
    $layoutNotifs = NotificationService::getForUser((int) $layoutUser->id, 5);
    vcheck('1.15 submitStage notifies verifiers (Layouting) with submitted notification',
        NotificationService::getUnreadCount((int) $layoutUser->id) === $layoutBefore + 1
        && $layoutNotifs[0]['type'] === 'submitted'
    );

    // 1.16 Revise by Layouting -> notifies Desainer B with revision notes
    $desBRevBefore = NotificationService::getUnreadCount((int) $desainerB->id);
    $wf->verifyStage((int) $byCode['desain']->id, $layoutUser, 'revise', 'Perbesar logo dada');
    $desBNotifs = NotificationService::getForUser((int) $desainerB->id, 5);
    vcheck('1.16 verifyStage(revise) notifies Desainer B with revision note',
        NotificationService::getUnreadCount((int) $desainerB->id) === $desBRevBefore + 1
        && $desBNotifs[0]['type'] === 'revision'
        && str_contains($desBNotifs[0]['message'], 'Perbesar logo dada')
    );

    // 1.17 Re-submit & Approve -> notifies Desainer B (approved) AND Layouting (stage_ready)
    $wf->submitStage((int) $byCode['desain']->id, $desainerB, ['work_notes' => 'Mockup v2 fix']);
    $desBAppBefore = NotificationService::getUnreadCount((int) $desainerB->id);
    $layoutReadyBefore = NotificationService::getUnreadCount((int) $layoutUser->id);
    $wf->verifyStage((int) $byCode['desain']->id, $adminUser, 'approve', 'Desain ACC');
    $desBAppNotifs = NotificationService::getForUser((int) $desainerB->id, 5);
    $layoutReadyNotifs = NotificationService::getForUser((int) $layoutUser->id, 5);
    vcheck('1.17 verifyStage(approve) notifies Desainer B (approved) & next stage Layouting (stage_ready)',
        NotificationService::getUnreadCount((int) $desainerB->id) === $desBAppBefore + 1
        && $desBAppNotifs[0]['type'] === 'approved'
        && NotificationService::getUnreadCount((int) $layoutUser->id) === $layoutReadyBefore + 1
        && $layoutReadyNotifs[0]['type'] === 'stage_ready'
    );

    // 1.18 Monitoring scope=my_role returns order for Layouting now (not Desainer B)
    $monLayout = $wf->getMonitoringData(['scope' => 'my_role'], 50, $layoutUser);
    $monDesainer = $wf->getMonitoringData(['scope' => 'my_role'], 50, $desainerB);
    $layoutOrderIds = array_map(fn($it) => (int) $it['order']->id, $monLayout['items']);
    $desainerOrderIds = array_map(fn($it) => (int) $it['order']->id, $monDesainer['items']);
    vcheck('1.18 Monitoring scope=my_role shows order to Layouting & hides completed-desain order from Desainer',
        in_array((int) $order->id, $layoutOrderIds, true)
        && !in_array((int) $order->id, $desainerOrderIds, true)
    );

    // 1.19 Mark read / user isolation
    $targetNotifId = (int) $desBAppNotifs[0]['id'];
    vcheck('1.19 NotificationService::markAsRead blocks User A marking User B notification',
        NotificationService::markAsRead($targetNotifId, (int) $desainerA->id) === false
    );
    vcheck('1.20 NotificationService::markAsRead succeeds for owner & markAllAsRead clears unread',
        NotificationService::markAsRead($targetNotifId, (int) $desainerB->id) === true
        && NotificationService::markAllAsRead((int) $desainerB->id) >= 0
        && NotificationService::getUnreadCount((int) $desainerB->id) === 0
    );

} finally {
    $pdo->rollBack();
}

echo "\n=== 2. LIVE IN-PROCESS HTTP & UI RENDER CHECKS ===\n";

// 2.1 Notification API endpoints as Super Admin (#1) and Desainer (#18)
$api1 = renderAsUser(1, 'GET', '/notifications', [], true);
$json1 = json_decode($api1['body'], true);
vcheck('2.1 GET /notifications (Super Admin #1) returns valid JSON',
    !$api1['has_err'] && is_array($json1) && ($json1['success'] ?? false) === true && isset($json1['unread_count'], $json1['notifications']),
    substr($api1['body'], 0, 200)
);

$api18 = renderAsUser(18, 'GET', '/notifications', [], true);
$json18 = json_decode($api18['body'], true);
vcheck('2.2 GET /notifications (Desainer #18) returns valid JSON',
    !$api18['has_err'] && is_array($json18) && ($json18['success'] ?? false) === true,
    substr($api18['body'], 0, 200)
);

// 2.3 Render /production/monitoring as Desainer (#18)
$monPage18 = renderAsUser(18, 'GET', '/production/monitoring');
vcheck('2.3 /production/monitoring as Desainer #18 renders cleanly with Notification Bell & Role Scope Bar',
    !$monPage18['has_err']
    && str_contains($monPage18['body'], 'notificationBell(')
    && str_contains($monPage18['body'], 'Tugas Role Saya')
    && str_contains($monPage18['body'], 'Desainer'),
    substr($monPage18['body'], 0, 200)
);

// 2.4 Render /orders/2 as Desainer (#18) -> strictly scoped UI
$orderPage18 = renderAsUser(18, 'GET', '/orders/2');
vcheck('2.4 /orders/2 as Desainer #18 has Notification Bell, Fokus Tahap Saya, Upload Desain; hides Ubah Detail Umum & Faktur tab',
    !$orderPage18['has_err']
    && str_contains($orderPage18['body'], 'notificationBell(')
    && str_contains($orderPage18['body'], 'Fokus Tahap Saya')
    && str_contains($orderPage18['body'], 'Unggah Iterasi Maket')
    && !str_contains($orderPage18['body'], 'Ubah Detail Umum')
    && !str_contains($orderPage18['body'], 'Perbarui Spesifikasi Pemain')
    && !str_contains($orderPage18['body'], 'Faktur & Pembayaran'),
    'check role scoping in orders/show.php'
);

// 2.5 Render /orders/2 as Tim Jahit (#10) -> hides Upload Desain too!
$orderPage10 = renderAsUser(10, 'GET', '/orders/2');
vcheck('2.5 /orders/2 as Tim Jahit #10 hides Upload Desain, Ubah Detail Umum & Faktur tab',
    !$orderPage10['has_err']
    && str_contains($orderPage10['body'], 'notificationBell(')
    && str_contains($orderPage10['body'], 'Fokus Tahap Saya')
    && !str_contains($orderPage10['body'], 'Unggah Iterasi Maket')
    && !str_contains($orderPage10['body'], 'Ubah Detail Umum')
    && !str_contains($orderPage10['body'], 'Faktur & Pembayaran')
);

// 2.6 Render active order (/orders/32, status Desain) as Super Admin (#1) -> sees all controls + filtered Assign + Notification Bell
$activeOrderRow = Database::fetch("SELECT id FROM orders WHERE deleted_at IS NULL AND status_produksi != 'Selesai' ORDER BY id DESC LIMIT 1");
$activeOrderId = $activeOrderRow ? (int) $activeOrderRow['id'] : 2;
$orderPage1 = renderAsUser(1, 'GET', "/orders/{$activeOrderId}");
vcheck("2.6 /orders/{$activeOrderId} as Super Admin #1 renders cleanly with Notification Bell, Ubah Detail Umum, Faktur & Role-Filtered Assign",
    !$orderPage1['has_err']
    && str_contains($orderPage1['body'], 'notificationBell(')
    && str_contains($orderPage1['body'], 'Ubah Detail Umum')
    && str_contains($orderPage1['body'], 'Faktur & Pembayaran')
    && str_contains($orderPage1['body'], 'Tugaskan Pegawai')
    && str_contains($orderPage1['body'], 'Menampilkan pegawai sesuai role tahap')
);

// 2.7 Render /employee/dashboard as Karyawan (#9) -> has compact Notification Bell next to Keluar
$empPage9 = renderAsUser(9, 'GET', '/employee/dashboard');
vcheck('2.7 /employee/dashboard as Karyawan #9 renders cleanly with compact Notification Bell',
    !$empPage9['has_err']
    && str_contains($empPage9['body'], 'notificationBell(')
    && str_contains($empPage9['body'], 'fa-bell')
    && str_contains($empPage9['body'], "Notifikasi")
);

// 2.8 POST /notifications/read-all HTTP endpoint test as Desainer #18
$readAll18 = renderAsUser(18, 'POST', '/notifications/read-all', [], true);
$readAllJson = json_decode($readAll18['body'], true);
vcheck('2.8 POST /notifications/read-all returns 200 JSON with unread_count=0',
    !$readAll18['has_err']
    && is_array($readAllJson)
    && ($readAllJson['success'] ?? false) === true
    && ($readAllJson['unread_count'] ?? -1) === 0,
    substr($readAll18['body'], 0, 200)
);

// 2.9 Live Apache HTTP smoke check for landing & login (ensures no syntax/bootstrap regression)
$ch = curl_init('http://localhost/eighteen-apparel/login');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
$loginHtml = (string) curl_exec($ch);
$loginCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
vcheck('2.9 Live Apache GET http://localhost/eighteen-apparel/login returns HTTP 200 cleanly',
    $loginCode === 200 && !preg_match('/\b(Fatal error|Parse error|Warning:|Notice:|Uncaught )\b/', $loginHtml),
    "HTTP {$loginCode}"
);

echo "\n===================================================\n";
echo "WORKFLOW ROLE & NOTIFICATION PASS: {$pass} | FAIL: {$fail}\n";
if (!empty($failures)) {
    echo "FAILURES:\n - " . implode("\n - ", $failures) . "\n";
}
echo "===================================================\n";
exit($fail > 0 ? 1 : 0);
