<?php

namespace Core;

class Request
{
    private static ?self $instance = null;
    private array $query;
    private array $post;
    private array $json;
    private array $files;
    private array $server;
    private string $method;
    private string $path;

    public function __construct()
    {
        $this->query = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->server = $_SERVER;
        $this->json = [];

        $contentType = $this->header('Content-Type') ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->json = $decoded;
                }
            }
        }

        // HTTP Method with _method spoofing support
        $rawMethod = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        $spoofed = $this->post['_method'] ?? $this->json['_method'] ?? null;
        if ($rawMethod === 'POST' && is_string($spoofed) && in_array(strtoupper($spoofed), ['PUT', 'PATCH', 'DELETE'], true)) {
            $this->method = strtoupper($spoofed);
        } else {
            $this->method = $rawMethod;
        }

        // Normalize request path relative to base URL
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $baseUrl = self::baseUrlPath();
        if ($baseUrl !== '') {
            $baseLen = strlen($baseUrl);
            $matchesBase = strncasecmp($path, $baseUrl, $baseLen) === 0
                && (strlen($path) === $baseLen || $path[$baseLen] === '/');
            if ($matchesBase) {
                $path = substr($path, $baseLen) ?: '/';
            }
        }
        $path = '/' . trim($path, '/');
        $this->path = $path;
    }

    public static function capture(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function baseUrlPath(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($dir === '.' || $dir === '/' || $dir === '') {
            return '';
        }
        return $dir;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function header(string $key): ?string
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        if (isset($this->server[$normalized])) {
            return $this->server[$normalized];
        }
        if (strcasecmp($key, 'Content-Type') === 0 && isset($this->server['CONTENT_TYPE'])) {
            return $this->server['CONTENT_TYPE'];
        }
        return null;
    }

    public function expectsJson(): bool
    {
        $accept = $this->header('Accept') ?? '';
        $xhr = $this->header('X-Requested-With') ?? '';
        return stripos($accept, 'application/json') !== false || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    public function query(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function only(array|string $keys): array
    {
        $keys = is_array($keys) ? $keys : func_get_args();
        $all = $this->all();
        $result = [];
        foreach ($keys as $k) {
            if (array_key_exists($k, $all)) {
                $result[$k] = $all[$k];
            }
        }
        return $result;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function filled(string $key): bool
    {
        $val = $this->input($key);
        if (is_string($val)) {
            return trim($val) !== '';
        }
        return !empty($val);
    }

    public function hasFile(string $key): bool
    {
        if (!isset($this->files[$key])) {
            return false;
        }
        $file = $this->files[$key];
        if (is_array($file['error'])) {
            foreach ($file['error'] as $err) {
                if ($err === UPLOAD_ERR_OK) {
                    return true;
                }
            }
            return false;
        }
        return $file['error'] === UPLOAD_ERR_OK;
    }

    /**
     * Returns single UploadedFile or array of UploadedFile for multi-file inputs.
     */
    public function file(string $key): UploadedFile|array|null
    {
        if (!isset($this->files[$key])) {
            return null;
        }
        $f = $this->files[$key];
        if (is_array($f['name'])) {
            $result = [];
            $count = count($f['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $result[] = new UploadedFile(
                    $f['name'][$i],
                    $f['type'][$i],
                    $f['tmp_name'][$i],
                    $f['error'][$i],
                    (int) $f['size'][$i]
                );
            }
            return $result;
        }
        if ($f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return new UploadedFile($f['name'], $f['type'], $f['tmp_name'], $f['error'], (int) $f['size']);
    }

    public function ip(): string
    {
        $remote = $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '127.0.0.1';
    }

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    public function referer(string $fallback = '/'): string
    {
        $ref = $this->server['HTTP_REFERER'] ?? '';
        if ($ref !== '') {
            $ref = str_replace(["\r", "\n"], '', $ref);
            $parts = parse_url($ref);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = strtolower((string) ($parts['host'] ?? ''));
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            $currentHost = strtolower((string) ($this->server['HTTP_HOST'] ?? ''));
            if (in_array($scheme, ['http', 'https'], true) && $host !== '' && ($host . $port === $currentHost || $host === $currentHost)) {
                return $ref;
            }
        }
        return url($fallback);
    }

    public function csrfToken(): ?string
    {
        $token = $this->header('X-CSRF-TOKEN') ?? $this->post['_token'] ?? $this->json['_token'] ?? null;
        return is_string($token) ? $token : null;
    }

    public function __get(string $name): mixed
    {
        return $this->input($name);
    }

    public function validate(array $rules): array
    {
        return Validator::validate($this, $rules);
    }
}

class UploadedFile
{
    public function __construct(
        public string $name,
        public string $type,
        public string $tmpName,
        public int $error,
        public int $size
    ) {}

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK && is_uploaded_file($this->tmpName);
    }

    public function getClientOriginalName(): string
    {
        return $this->name;
    }

    public function getClientOriginalExtension(): string
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getMimeType(): string
    {
        if (is_file($this->tmpName) && function_exists('mime_content_type')) {
            return (string) mime_content_type($this->tmpName);
        }
        return $this->type;
    }

    /**
     * Store file in storage/app/public/{subdir} and return relative path "{subdir}/{filename}"
     */
    public function store(string $subdir): string
    {
        $subdir = trim($subdir, '/');
        $targetDir = BASE_PATH . '/storage/app/public/' . $subdir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $ext = $this->getClientOriginalExtension();
        $randomName = bin2hex(random_bytes(16)) . ($ext ? '.' . $ext : '');
        $destPath = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($this->tmpName, $destPath)) {
            if (!copy($this->tmpName, $destPath)) {
                throw new \RuntimeException('Gagal menyimpan berkas yang diunggah.');
            }
        }

        return $subdir . '/' . $randomName;
    }
}
