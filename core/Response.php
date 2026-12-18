<?php

namespace Core;

class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, array $flash = []): never
    {
        foreach ($flash as $k => $v) {
            Session::flash($k, $v);
        }
        header('Location: ' . $url, true, 302);
        exit;
    }

    public static function back(array $flash = [], bool $withInput = false): never
    {
        if ($withInput) {
            Session::flashInput(Request::capture()->all());
        }
        $referer = Request::capture()->referer('/');
        self::redirect($referer, $flash);
    }

    public static function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        if (Request::capture()->expectsJson()) {
            self::json(['message' => $message ?: 'Error ' . $code], $code);
        }
        $title = match ($code) {
            403 => '403 Forbidden',
            404 => '404 Not Found',
            419 => '419 Page Expired',
            500 => '500 Server Error',
            default => "Error {$code}",
        };
        echo "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><title>{$title}</title>"
            . "<style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#1e293b;}"
            . ".box{text-align:center;padding:2rem;background:#fff;border-radius:1rem;box-shadow:0 4px 20px rgba(0,0,0,.06);max-width:420px;}"
            . "h1{margin:0 0 .5rem;font-size:2rem;color:#E12015;}p{color:#64748b;margin:0 0 1.25rem;}a{color:#1E90FF;text-decoration:none;font-weight:600;}</style>"
            . "</head><body><div class=\"box\"><h1>{$title}</h1><p>" . htmlspecialchars($message ?: 'Halaman tidak dapat diakses.', ENT_QUOTES, 'UTF-8') . "</p>"
            . "<a href=\"" . htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') . "\">&larr; Kembali ke Beranda</a></div></body></html>";
        exit;
    }
}
