<?php

namespace Core;

use JsonSerializable;
use ArrayAccess;

abstract class Model implements JsonSerializable, ArrayAccess
{
    protected static string $table = '';
    protected static bool $softDeletes = false;
    protected static bool $timestamps = true;
    protected static bool $hasUpdatedAt = true;
    protected static array $fillable = [];
    protected static array $hidden = [];
    protected static array $casts = [];

    protected array $attributes = [];
    protected array $relations = [];

    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public static function tableName(): string
    {
        return static::$table;
    }

    public static function hydrate(array $row): static
    {
        return new static($row);
    }

    public static function hydrateMany(array $rows): array
    {
        return array_map(fn($r) => static::hydrate($r), $rows);
    }

    protected static function softDeleteWhere(string $alias = ''): string
    {
        if (!static::$softDeletes) {
            return '';
        }
        $prefix = $alias !== '' ? "`{$alias}`." : '';
        return "{$prefix}`deleted_at` IS NULL";
    }

    public static function find(int|string $id, bool $withTrashed = false): ?static
    {
        $sql = 'SELECT * FROM `' . static::$table . '` WHERE `id` = ?';
        if (static::$softDeletes && !$withTrashed) {
            $sql .= ' AND `deleted_at` IS NULL';
        }
        $sql .= ' LIMIT 1';
        $row = Database::fetch($sql, [$id]);
        return $row ? static::hydrate($row) : null;
    }

    public static function findOrFail(int|string $id): static
    {
        $model = static::find($id);
        if (!$model) {
            Response::abort(404, 'Data tidak ditemukan.');
        }
        return $model;
    }

    public static function first(): ?static
    {
        $sql = 'SELECT * FROM `' . static::$table . '`';
        if (static::$softDeletes) {
            $sql .= ' WHERE `deleted_at` IS NULL';
        }
        $sql .= ' ORDER BY `id` ASC LIMIT 1';
        $row = Database::fetch($sql);
        return $row ? static::hydrate($row) : null;
    }

    protected static function sanitizeIdentifier(string $identifier): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }
        return $identifier;
    }

    protected static function sanitizeOperator(string $operator): string
    {
        $op = strtoupper(trim($operator));
        $allowed = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE'];
        if (!in_array($op, $allowed, true)) {
            throw new \InvalidArgumentException("Invalid SQL operator: {$operator}");
        }
        return $op;
    }

    public static function all(string $orderBy = 'id', string $direction = 'ASC'): array
    {
        $orderBy = static::sanitizeIdentifier($orderBy);
        $dir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $sql = 'SELECT * FROM `' . static::$table . '`';
        if (static::$softDeletes) {
            $sql .= ' WHERE `deleted_at` IS NULL';
        }
        $sql .= " ORDER BY `{$orderBy}` {$dir}";
        return static::hydrateMany(Database::fetchAll($sql));
    }

    public static function where(string $column, mixed $value, string $operator = '='): array
    {
        $column = static::sanitizeIdentifier($column);
        $operator = static::sanitizeOperator($operator);
        $sql = 'SELECT * FROM `' . static::$table . "` WHERE `{$column}` {$operator} ?";
        if (static::$softDeletes) {
            $sql .= ' AND `deleted_at` IS NULL';
        }
        return static::hydrateMany(Database::fetchAll($sql, [$value]));
    }

    public static function firstWhere(string $column, mixed $value, string $operator = '='): ?static
    {
        $column = static::sanitizeIdentifier($column);
        $operator = static::sanitizeOperator($operator);
        $sql = 'SELECT * FROM `' . static::$table . "` WHERE `{$column}` {$operator} ?";
        if (static::$softDeletes) {
            $sql .= ' AND `deleted_at` IS NULL';
        }
        $sql .= ' LIMIT 1';
        $row = Database::fetch($sql, [$value]);
        return $row ? static::hydrate($row) : null;
    }

    public static function countWhere(string $whereSql = '', array $params = []): int
    {
        $clauses = [];
        if (static::$softDeletes) {
            $clauses[] = '`deleted_at` IS NULL';
        }
        if ($whereSql !== '') {
            $clauses[] = "({$whereSql})";
        }
        $sql = 'SELECT COUNT(*) FROM `' . static::$table . '`';
        if (!empty($clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        return (int) Database::fetchColumn($sql, $params);
    }

    public static function sumColumn(string $column, string $whereSql = '', array $params = []): float
    {
        $column = static::sanitizeIdentifier($column);
        $clauses = [];
        if (static::$softDeletes) {
            $clauses[] = '`deleted_at` IS NULL';
        }
        if ($whereSql !== '') {
            $clauses[] = "({$whereSql})";
        }
        $sql = "SELECT COALESCE(SUM(`{$column}`), 0) FROM `" . static::$table . '`';
        if (!empty($clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        return (float) Database::fetchColumn($sql, $params);
    }

    public static function paginateQuery(
        string $selectSql,
        string $fromSql,
        string $whereSql,
        array $params,
        string $orderSql,
        int $perPage = 10
    ): Paginator {
        $perPage = max(1, $perPage);
        $req = Request::capture();
        $page = max(1, (int) $req->query('page', 1));

        $whereClause = $whereSql !== '' ? "WHERE {$whereSql}" : '';
        $total = (int) Database::fetchColumn("SELECT COUNT(*) {$fromSql} {$whereClause}", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            "{$selectSql} {$fromSql} {$whereClause} {$orderSql} LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $items = static::hydrateMany($rows);
        return new Paginator($items, $total, $perPage, $page, $req->query());
    }

    protected function beforeSave(array &$data): void
    {
        // Override in subclasses if needed (e.g. Order)
    }

    protected static function filterFillable(array $data): array
    {
        if (empty(static::$fillable)) {
            return $data;
        }
        $allowed = array_flip(static::$fillable);
        $filtered = [];
        foreach ($data as $k => $v) {
            if (isset($allowed[$k])) {
                $filtered[$k] = $v instanceof DateTimeHelper ? $v->toDateTimeString() : $v;
            }
        }
        return $filtered;
    }

    public static function create(array $data): static
    {
        $filtered = static::filterFillable($data);
        $instance = new static($filtered);
        $instance->beforeSave($filtered);

        $now = date('Y-m-d H:i:s');
        if (static::$timestamps) {
            if (!array_key_exists('created_at', $filtered)) {
                $filtered['created_at'] = $now;
            }
            if (static::$hasUpdatedAt && !array_key_exists('updated_at', $filtered)) {
                $filtered['updated_at'] = $now;
            }
        }

        // Convert booleans to int for MySQL PDO
        foreach ($filtered as $k => $v) {
            if (is_bool($v)) {
                $filtered[$k] = $v ? 1 : 0;
            } elseif ($v instanceof DateTimeHelper) {
                $filtered[$k] = $v->toDateTimeString();
            }
        }

        if (empty($filtered)) {
            throw new \RuntimeException('Tidak ada data untuk disimpan pada tabel ' . static::$table);
        }

        $cols = array_keys($filtered);
        $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));

        Database::query(
            'INSERT INTO `' . static::$table . "` ({$colSql}) VALUES ({$placeholders})",
            array_values($filtered)
        );

        $id = (int) Database::pdo()->lastInsertId();
        return static::find($id) ?? new static(array_merge(['id' => $id], $filtered));
    }

    public function update(array $data): bool
    {
        $filtered = static::filterFillable($data);
        foreach ($filtered as $k => $v) {
            $this->attributes[$k] = $v;
        }
        $this->beforeSave($filtered);

        if (static::$timestamps && static::$hasUpdatedAt) {
            $filtered['updated_at'] = date('Y-m-d H:i:s');
            $this->attributes['updated_at'] = $filtered['updated_at'];
        }

        foreach ($filtered as $k => $v) {
            if (is_bool($v)) {
                $filtered[$k] = $v ? 1 : 0;
            } elseif ($v instanceof DateTimeHelper) {
                $filtered[$k] = $v->toDateTimeString();
            }
            $this->attributes[$k] = $filtered[$k];
        }

        if (!isset($this->attributes['id'])) {
            return false;
        }

        if (empty($filtered)) {
            return true;
        }

        $sets = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($filtered)));
        $values = array_values($filtered);
        $values[] = $this->attributes['id'];

        Database::query(
            'UPDATE `' . static::$table . "` SET {$sets} WHERE `id` = ?",
            $values
        );

        return true;
    }

    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;
        if ($id === null) {
            return false;
        }
        if (static::$softDeletes) {
            $now = date('Y-m-d H:i:s');
            Database::query(
                'UPDATE `' . static::$table . '` SET `deleted_at` = ? WHERE `id` = ?',
                [$now, $id]
            );
            $this->attributes['deleted_at'] = $now;
        } else {
            Database::query(
                'DELETE FROM `' . static::$table . '` WHERE `id` = ?',
                [$id]
            );
        }
        return true;
    }

    public function setRelation(string $name, mixed $value): void
    {
        $this->relations[$name] = $value;
    }

    public function getRawAttribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    protected function castValue(string $key, mixed $val): mixed
    {
        if ($val === null) {
            return null;
        }
        $cast = static::$casts[$key] ?? (in_array($key, ['created_at', 'updated_at', 'deleted_at'], true) ? 'datetime' : null);
        if (!$cast) {
            return $val;
        }
        if (in_array($cast, ['date', 'datetime'], true) && $val === '') {
            return null;
        }
        return match ($cast) {
            'int', 'integer' => (int) $val,
            'float', 'double' => (float) $val,
            'bool', 'boolean' => (bool) $val,
            'date', 'datetime' => $val instanceof DateTimeHelper ? $val : DateTimeHelper::parse((string) $val),
            default => $val,
        };
    }

    public function __get(string $name): mixed
    {
        // Check cached relation first
        if (array_key_exists($name, $this->relations)) {
            return $this->relations[$name];
        }

        // Check custom accessor getXxxAttribute
        $studly = str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
        $accessor = "get{$studly}Attribute";
        if (method_exists($this, $accessor)) {
            return $this->{$accessor}();
        }

        // Check raw attribute
        if (array_key_exists($name, $this->attributes)) {
            return $this->castValue($name, $this->attributes[$name]);
        }

        // Check lazy relation method (only subclass zero-arg methods, never Core\Model methods)
        if (method_exists($this, $name)) {
            $ref = new \ReflectionMethod($this, $name);
            if ($ref->isPublic() && $ref->getDeclaringClass()->getName() !== self::class && $ref->getNumberOfRequiredParameters() === 0) {
                $rel = $this->{$name}();
                $this->relations[$name] = $rel;
                return $rel;
            }
        }

        return null;
    }

    public function __isset(string $name): bool
    {
        if (array_key_exists($name, $this->relations)) {
            return $this->relations[$name] !== null;
        }
        if (array_key_exists($name, $this->attributes)) {
            return $this->attributes[$name] !== null;
        }
        $studly = str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
        if (method_exists($this, "get{$studly}Attribute")) {
            return $this->{"get{$studly}Attribute"}() !== null;
        }
        // Resolve & cache lazy relation method so `$model->relation->prop ?? '-'` works
        if (method_exists($this, $name)) {
            $ref = new \ReflectionMethod($this, $name);
            if ($ref->isPublic() && $ref->getDeclaringClass()->getName() !== self::class && $ref->getNumberOfRequiredParameters() === 0) {
                $rel = $this->{$name}();
                $this->relations[$name] = $rel;
                return $rel !== null;
            }
        }
        return false;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function toArray(): array
    {
        $out = [];
        foreach ($this->attributes as $k => $v) {
            if (in_array($k, static::$hidden, true)) {
                continue;
            }
            $casted = $this->castValue($k, $v);
            if ($casted instanceof DateTimeHelper) {
                $out[$k] = (static::$casts[$k] ?? '') === 'date'
                    ? $casted->toDateString()
                    : $casted->jsonSerialize();
            } else {
                $out[$k] = $casted;
            }
        }
        foreach ($this->relations as $k => $v) {
            if (is_array($v)) {
                $out[$k] = array_map(fn($item) => $item instanceof self ? $item->toArray() : $item, $v);
            } elseif ($v instanceof self) {
                $out[$k] = $v->toArray();
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function offsetExists(mixed $offset): bool
    {
        return $this->__isset((string) $offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->__get((string) $offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->__set((string) $offset, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->attributes[(string) $offset]);
    }
}
