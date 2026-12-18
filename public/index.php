<?php

// Support PHP built-in server static files
if (PHP_SAPI === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    if ($uri !== '/' && is_file(__DIR__ . $uri)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/core/bootstrap.php';

\Core\Router::dispatch(\Core\Request::capture());
