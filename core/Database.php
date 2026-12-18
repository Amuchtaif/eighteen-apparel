<?php

namespace Core;

use PDO;
use PDOException;
use Closure;
use Throwable;

class Database
{
    private static ?PDO $pdo = null;
    private static int $transactionDepth = 0;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $connection = Env::get('DB_CONNECTION', 'mysql');
        if ($connection === 'sqlite') {
            $dbPath = Env::get('DB_DATABASE', BASE_PATH . '/database/database.sqlite');
            self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $db   = Env::get('DB_DATABASE', 'eighteen');
        $user = Env::get('DB_USERNAME', 'root');
        $pass = Env::get('DB_PASSWORD', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
        try {
            self::$pdo = new PDO($dsn, (string) $user, (string) $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        return (string) self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchColumn(string $sql, array $params = []): mixed
    {
        return self::query($sql, $params)->fetchColumn();
    }

    public static function transaction(Closure $callback): mixed
    {
        $pdo = self::pdo();
        $isRoot = self::$transactionDepth === 0 && !$pdo->inTransaction();
        $savepoint = null;
        if ($isRoot) {
            $pdo->beginTransaction();
        } else {
            $savepoint = 'sp_' . (self::$transactionDepth + 1) . '_' . bin2hex(random_bytes(3));
            $pdo->exec("SAVEPOINT `{$savepoint}`");
        }
        self::$transactionDepth++;

        try {
            $result = $callback();
            self::$transactionDepth--;
            if ($isRoot) {
                $pdo->commit();
            } elseif ($savepoint !== null) {
                $pdo->exec("RELEASE SAVEPOINT `{$savepoint}`");
            }
            return $result;
        } catch (Throwable $e) {
            self::$transactionDepth--;
            if ($isRoot && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif ($savepoint !== null && $pdo->inTransaction()) {
                $pdo->exec("ROLLBACK TO SAVEPOINT `{$savepoint}`");
            }
            throw $e;
        }
    }
}
