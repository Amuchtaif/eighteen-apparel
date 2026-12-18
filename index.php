<?php

// Support PHP built-in server static files (allowlisted public assets only)
if (PHP_SAPI === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    if (
        $uri !== '/'
        && preg_match('#^/(assets|css|js|fonts)/|^/(favicon\.ico|robots\.txt)$#', $uri)
        && is_file(__DIR__ . $uri)
    ) {
        return false;
    }
}

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/core/bootstrap.php';

\Core\Router::dispatch(\Core\Request::capture());
