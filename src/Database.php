<?php

declare(strict_types=1);

namespace Maya;

/**
 * Singleton PDO wrapping a SQLite database.
 *
 * Usage:
 *   $db = Database::getInstance();
 *   $rows = $db->fetchAll('SELECT * FROM teachers WHERE id = ?', [$id]);
 */
class Database
{
    private static ?self $instance = null;
    private \PDO $pdo;

    private function __construct()
    {
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->pdo = new \PDO('sqlite:' . DB_PATH, options: [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ]);

        // Performance & integrity settings
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA synchronous = NORMAL');
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPdo(): \PDO
    {
        return $this->pdo;
    }

    // -----------------------------------------------------------------------
    // Query helpers
    // -----------------------------------------------------------------------

    /** Execute a statement and return the PDOStatement. */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Fetch a single row or null. */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** Fetch all rows as an array of associative arrays. */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** Execute an INSERT/UPDATE/DELETE and return affected row count. */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Insert a row into a table.
     * Can be called in two ways:
     *   insert('table_name', ['col' => 'val', ...])   — builds SQL automatically
     *   insert('INSERT INTO ...', [values...])         — raw SQL (legacy)
     * Returns the last insert ID (or the 'id' value if provided).
     */
    public function insert(string $tableOrSql, array $data = []): string
    {
        // Detect table-name mode: no spaces and not starting with INSERT/REPLACE/etc.
        if (!str_contains($tableOrSql, ' ')) {
            $table   = $tableOrSql;
            $columns = array_keys($data);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $colList = implode(', ', array_map(fn($c) => "`$c`", $columns));
            $sql    = "INSERT INTO `$table` ($colList) VALUES ($placeholders)";
            $params = array_values($data);
        } else {
            $sql    = $tableOrSql;
            $params = $data;
        }

        $this->query($sql, $params);

        // Return the explicit 'id' if given (CUID strings don't show via lastInsertId)
        return $data['id'] ?? $this->pdo->lastInsertId();
    }

    /** Begin a transaction. */
    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    /** Commit a transaction. */
    public function commit(): void
    {
        $this->pdo->commit();
    }

    /** Roll back a transaction. */
    public function rollBack(): void
    {
        $this->pdo->rollBack();
    }

    /** Generate a CUID-style unique ID (compatible with AudioProf schema). */
    public static function cuid(): string
    {
        return 'c' . bin2hex(random_bytes(12));
    }
}
