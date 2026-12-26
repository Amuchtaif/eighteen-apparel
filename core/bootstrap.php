<?php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// PSR-4 Native Autoloader (Zero Composer required)
spl_autoload_register(function (string $class): void {
    $prefixes = [
        'Core\\' => BASE_PATH . '/core/',
        'App\\'  => BASE_PATH . '/app/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// Load environment variables
\Core\Env::load(BASE_PATH . '/.env');

// Set default timezone
date_default_timezone_set((string) \Core\Env::get('APP_TIMEZONE', 'Asia/Jakarta'));

// Error reporting based on APP_DEBUG
if (\Core\Env::get('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

// Load global helpers
require_once BASE_PATH . '/core/helpers.php';

// Send baseline security headers for HTTP responses
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Start native PHP session
\Core\Session::start();

// Load routes
require_once BASE_PATH . '/routes/web.php';
