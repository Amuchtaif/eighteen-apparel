<?php
/**
 * Full 32-Route HTTP & Direct-Endpoint RBAC Regression Test
 */
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Auth;
use Core\Request;
use Core\Router;
use Core\Session;

// Ensure routes are loaded
require_once __DIR__ . '/../routes/web.php';

$pass = 0;
$fail = 0;

function testHttp(string $url, int $expectedCode, string $label): void
{
    global $pass, $fail;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 8,
    ]);
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $hasPhpErr = (bool) preg_match('/\b(Fatal error|Parse error|Warning:|Notice:|Uncaught )\b/', $body);
    if ($code === $expectedCode && !$hasPhpErr) {
        $pass++;
        echo sprintf("  [OK] %-44s HTTP %d (len=%d)\n", $label, $code, strlen($body));
    } else {
        $fail++;
        echo sprintf("  [FAIL] %-42s HTTP %d (exp %d) phpErr=%s\n", $label, $code, $expectedCode, $hasPhpErr ? 'YES' : 'no');
    }
}

function testInProcessRender(int $userId, string $uri, string $label, bool $expectForbidden = false): void
{
    global $pass, $fail;
    $parsedQuery = [];
    $qStr = parse_url($uri, PHP_URL_QUERY);
    if ($qStr) {
        parse_str($qStr, $parsedQuery);
    }
    $script = sprintf(
        '$_SERVER["SCRIPT_NAME"]="/index.php"; $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["REQUEST_URI"]=%s; $_SERVER["HTTP_ACCEPT"]="text/html"; $_GET=%s; require %s; require %s; Core\Session::start(); Core\Session::put("auth_user_id", %d); Core\Router::dispatch(Core\Request::capture());',
        var_export($uri, true),
        var_export($parsedQuery, true),
        var_export(realpath(__DIR__ . '/../core/bootstrap.php'), true),
        var_export(realpath(__DIR__ . '/../routes/web.php'), true),
        $userId
    );
    $tmp = tempnam(sys_get_temp_dir(), 'rt_');
    file_put_contents($tmp, "<?php\n" . $script);
    $out = [];
    $rc = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
    @unlink($tmp);
    $body = implode("\n", $out);

    $hasPhpErr = (bool) preg_match('/\b(Fatal error|Parse error|Warning:|Notice:|Uncaught )\b/', $body);
    if ($expectForbidden) {
        $is403 = str_contains($body, '403') || str_contains($body, 'ditolak') || str_contains($body, 'Unauthorized') || str_contains($body, 'Forbidden');
        if ($is403 && !$hasPhpErr) {
            $pass++;
            echo sprintf("  [OK] %-46s 403 BLOCKED (len=%d)\n", $label, strlen($body));
        } else {
            $fail++;
            echo sprintf("  [FAIL] %-44s Expected 403, got len=%d phpErr=%s\n", $label, strlen($body), $hasPhpErr ? 'YES' : 'no');
        }
        return;
    }

    if (!$hasPhpErr && strlen($body) > 50) {
        $pass++;
        echo sprintf("  [OK] %-46s len=%d\n", $label, strlen($body));
    } else {
        $fail++;
        echo sprintf("  [FAIL] %-44s len=%d phpErr=%s :: %s\n", $label, strlen($body), $hasPhpErr ? 'YES' : 'no', substr($body, 0, 260));
    }
}

echo "=== PUBLIC ROUTES (via 127.0.0.1:8089) ===\n";
testHttp('http://127.0.0.1:8089/', 200, 'GET /');
testHttp('http://127.0.0.1:8089/login', 200, 'GET /login');
testHttp('http://127.0.0.1:8089/custom-order', 200, 'GET /custom-order');
testHttp('http://127.0.0.1:8089/track-order?code=ORD-202606-0002', 200, 'GET /track-order');
testHttp('http://127.0.0.1:8089/dashboard', 302, 'GET /dashboard (guest->login)');

echo "\n=== SUPER ADMIN (#1) RENDER ALL 26 PANEL ROUTES ===\n";
$adminRoutes = [
    '/dashboard',
    '/production/monitoring',
    '/pricing',
    '/packages',
    '/customers',
    '/customers/search?q=Garuda',
    '/offices',
    '/work-shifts',
    '/employees',
    '/attendances',
    '/orders',
    '/orders/create',
    '/orders/2',
    '/orders/2/edit',
    '/invoices',
    '/invoices/create',
    '/invoices/2',
    '/payments',
    '/payments/create',
    '/reports',
    '/audit-logs',
    '/settings',
    '/settings/roles',
    '/settings/roles/1/permissions',
    '/settings/positions',
    '/settings/departments',
];
foreach ($adminRoutes as $r) {
    testInProcessRender(1, $r, 'GET ' . $r);
}

echo "\n=== KARYAWAN (#9) DASHBOARD & DIRECT RBAC 403 ENFORCEMENT ===\n";
testInProcessRender(9, '/employee/dashboard', 'GET /employee/dashboard (Karyawan #9)');
foreach (['/orders', '/pricing', '/production/monitoring', '/audit-logs', '/settings/roles', '/employees'] as $blocked) {
    testInProcessRender(9, $blocked, 'GET ' . $blocked . ' (Karyawan #9 -> 403)', true);
}

echo "\n===================================================\n";
echo "HTTP & RBAC REGRESSION PASS: {$pass} | FAIL: {$fail}\n";
echo "===================================================\n";
exit($fail > 0 ? 1 : 0);
