<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use InvalidArgumentException;
use PDO;

abstract class Model
{
    /** Database table name (must be a valid SQL identifier). */
    protected static string $table = '';

    /** Primary key column name. */
    protected static string $primaryKey = 'id';

    /**
     * Explicit allowlist of columns permitted for mass assignment (create/update).
     *
     * @var array<int, string>
     */
    protected static array $fillable = [];

    /**
     * Additional read-only columns allowed in WHERE / ORDER BY clauses.
     *
     * @var array<int, string>
     */
    protected static array $readableColumns = ['created_at', 'updated_at'];

    /**
     * Fetch a single record by primary key.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::findBy(static::$primaryKey, $id);
    }

    /**
     * Fetch a single record matching an allowlisted column and bound value.
     *
     * @return array<string, mixed>|null
     */
    public static function findBy(string $column, mixed $value): ?array
    {
        $table = self::tableIdentifier();
        $col = self::columnIdentifier($column);

        $sql = "SELECT * FROM {$table} WHERE {$col} = :val LIMIT 1";
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(['val' => $value]);

        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Fetch all records with safe ordering and optional limit/offset.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(
        string $orderBy = 'id',
        string $direction = 'DESC',
        ?int $limit = null,
        int $offset = 0
    ): array {
        $table = self::tableIdentifier();
        $orderCol = self::columnIdentifier($orderBy);
        $dir = self::sanitizeDirection($direction);

        $sql = "SELECT * FROM {$table} ORDER BY {$orderCol} {$dir}";
        $params = [];

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
            $params['limit'] = max(1, $limit);
            $params['offset'] = max(0, $offset);
        }

        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch records matching an allowlisted column and bound value.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function where(
        string $column,
        mixed $value,
        string $orderBy = 'id',
        string $direction = 'DESC',
        ?int $limit = null,
        int $offset = 0
    ): array {
        $table = self::tableIdentifier();
        $whereCol = self::columnIdentifier($column);
        $orderCol = self::columnIdentifier($orderBy);
        $dir = self::sanitizeDirection($direction);

        $sql = "SELECT * FROM {$table} WHERE {$whereCol} = :val ORDER BY {$orderCol} {$dir}";
        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = self::pdo()->prepare($sql);
        $stmt->bindValue(':val', $value);
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Paginate records safely with bounded page size.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function paginate(
        int $page = 1,
        int $perPage = 10,
        string $orderBy = 'id',
        string $direction = 'DESC'
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $total = static::count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $items = static::all($orderBy, $direction, $perPage, $offset);

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Count total rows, optionally filtered by an allowlisted column.
     */
    public static function count(?string $column = null, mixed $value = null): int
    {
        $table = self::tableIdentifier();

        if ($column === null) {
            $stmt = self::pdo()->query("SELECT COUNT(*) FROM {$table}");
            return (int) $stmt->fetchColumn();
        }

        $col = self::columnIdentifier($column);
        $stmt = self::pdo()->prepare("SELECT COUNT(*) FROM {$table} WHERE {$col} = :val");
        $stmt->execute(['val' => $value]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Insert a new record using only $fillable columns (prevents mass assignment).
     *
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $filtered = self::filterFillable($data);
        if ($filtered === []) {
            throw new InvalidArgumentException('No fillable columns provided for insert.');
        }

        $table = self::tableIdentifier();
        $columns = [];
        $placeholders = [];
        $params = [];

        foreach ($filtered as $col => $val) {
            $columns[] = self::quoteIdentifier($col);
            $placeholders[] = ':' . $col;
            $params[':' . $col] = $val;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $pdo = self::pdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing record by primary key using only $fillable columns.
     *
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): bool
    {
        $filtered = self::filterFillable($data);
        if ($filtered === []) {
            return false;
        }

        $table = self::tableIdentifier();
        $pk = self::quoteIdentifier(static::$primaryKey);
        $sets = [];
        $params = [':_pk' => $id];

        foreach ($filtered as $col => $val) {
            $sets[] = self::quoteIdentifier($col) . ' = :' . $col;
            $params[':' . $col] = $val;
        }

        $sql = sprintf('UPDATE %s SET %s WHERE %s = :_pk', $table, implode(', ', $sets), $pk);
        $stmt = self::pdo()->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Delete a record by primary key.
     */
    public static function delete(int $id): bool
    {
        $table = self::tableIdentifier();
        $pk = self::quoteIdentifier(static::$primaryKey);

        $stmt = self::pdo()->prepare("DELETE FROM {$table} WHERE {$pk} = :id");

        return $stmt->execute(['id' => $id]);
    }

    protected static function pdo(): PDO
    {
        return Database::connection();
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected static function filterFillable(array $data): array
    {
        $allowed = array_flip(static::$fillable);

        return array_intersect_key($data, $allowed);
    }

    protected static function tableIdentifier(): string
    {
        if (static::$table === '') {
            throw new InvalidArgumentException('Model table name is not defined.');
        }

        return self::quoteIdentifier(static::$table);
    }

    protected static function columnIdentifier(string $column): string
    {
        $allowed = array_merge([static::$primaryKey], static::$fillable, static::$readableColumns);
        if (!in_array($column, $allowed, true)) {
            throw new InvalidArgumentException("Column '{$column}' is not allowed on " . static::class);
        }

        return self::quoteIdentifier($column);
    }

    protected static function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }

        return '`' . $identifier . '`';
    }

    protected static function sanitizeDirection(string $direction): string
    {
        $upper = strtoupper(trim($direction));

        return $upper === 'ASC' ? 'ASC' : 'DESC';
    }
}
