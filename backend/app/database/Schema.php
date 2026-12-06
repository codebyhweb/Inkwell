<?php

declare(strict_types=1);

namespace app\database;

use core\Database;
use PDO;
use Throwable;

/**
 * Readora Schema Builder
 * ----------
 * A tiny, driver-portable DDL helper used by the Readora migrations.
 * Supports SQLite (default dev), MySQL, and PostgreSQL.
 *
 * Convention enforced by the product spec:
 *   - EVERY table has an auto-increment `id` primary key AND a unique `uuid`.
 *   - There is NO `users` table and NO `roles` column. Accounts are split
 *     into separate `admins`, `writers`, and `readers` tables.
 *   - Interaction tables reference actors polymorphically via three nullable
 *     FK columns (`*_reader_id`, `*_writer_id`, `*_admin_id`) — exactly one
 *     is set. This keeps the schema role-free while still being relational.
 */
class Schema
{
    private Database $db;
    private string $driver;
    private string $table = '';
    private array $cols = [];
    private array $fk = [];
    private array $unique = [];
    private array $index = [];

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->driver = (string)$db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function make(Database $db): Schema
    {
        return new self($db);
    }

    public function table(string $name): Schema
    {
        $this->table = $name;
        $this->cols = [];
        $this->fk = [];
        $this->unique = [];
        $this->index = [];
        return $this;
    }

    private function pkDef(): string
    {
        return match ($this->driver) {
            'mysql' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'pgsql' => 'BIGSERIAL PRIMARY KEY',
            default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        };
    }

    private function bigint(): string
    {
        return match ($this->driver) {
            'mysql' => 'BIGINT UNSIGNED',
            'pgsql' => 'BIGINT',
            default => 'INTEGER',
        };
    }

    private function boolType(): string
    {
        return $this->driver === 'pgsql' ? 'BOOLEAN' : 'TINYINT(1)';
    }

    private function jsonType(): string
    {
        return match ($this->driver) {
            'mysql' => 'JSON',
            'pgsql' => 'JSONB',
            default => 'TEXT',
        };
    }

    // ---------------------------------------------------------------
    // Column builders
    // ---------------------------------------------------------------

    /** Auto-increment primary key. */
    public function id(): Schema
    {
        $this->cols[] = 'id ' . $this->pkDef();
        return $this;
    }

    /** Unique UUID (RFC 4122 string, stored as CHAR(36)). */
    public function uuid(): Schema
    {
        $this->cols[] = 'uuid VARCHAR(36) NOT NULL';
        $this->unique[] = 'uuid';
        return $this;
    }

    public function string(string $name, int $len = 255, bool $nullable = false): Schema
    {
        $this->cols[] = $name . ' VARCHAR(' . $len . ')' . ($nullable ? ' NULL' : ' NOT NULL');
        return $this;
    }

    public function text(string $name, bool $nullable = true): Schema
    {
        $this->cols[] = $name . ' TEXT' . ($nullable ? '' : ' NOT NULL');
        return $this;
    }

    public function integer(string $name, int $default = 0): Schema
    {
        $this->cols[] = $name . ' INTEGER NOT NULL DEFAULT ' . $default;
        return $this;
    }

    public function bigintCol(string $name, bool $nullable = false): Schema
    {
        $this->cols[] = $name . ' ' . $this->bigint() . ($nullable ? ' NULL' : ' NOT NULL');
        return $this;
    }

    public function decimal(string $name, string $precision = '10,2', float $default = 0): Schema
    {
        $this->cols[] = $name . ' DECIMAL(' . $precision . ') NOT NULL DEFAULT ' . $default;
        return $this;
    }

    public function boolean(string $name, bool $default = false): Schema
    {
        $this->cols[] = $name . ' ' . $this->boolType() . ' NOT NULL DEFAULT ' . ($default ? 1 : 0);
        return $this;
    }

    public function json(string $name, bool $nullable = true): Schema
    {
        $this->cols[] = $name . ' ' . $this->jsonType() . ($nullable ? '' : ' NOT NULL');
        return $this;
    }

    public function datetime(string $name, bool $nullable = true): Schema
    {
        $this->cols[] = $name . ' DATETIME' . ($nullable ? ' NULL' : ' NOT NULL');
        return $this;
    }

    public function timestamps(): Schema
    {
        $this->cols[] = 'created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP';
        $this->cols[] = 'updated_at TIMESTAMP NULL';
        return $this;
    }

    /** Single timestamp column (defaults to now). */
    public function timestamp(string $name = 'created_at', bool $nullable = false): Schema
    {
        $this->cols[] = $name . ' TIMESTAMP' . ($nullable ? ' NULL' : ' NOT NULL DEFAULT CURRENT_TIMESTAMP');
        return $this;
    }

    /** Foreign key column (unsigned bigint). */
    public function foreignId(string $name, bool $nullable = false): Schema
    {
        $this->cols[] = $name . ' ' . $this->bigint() . ($nullable ? ' NULL' : ' NOT NULL');
        return $this;
    }

    /** Add a foreign key constraint. */
    public function references(string $col, string $table, string $on = 'id', string $onDelete = 'CASCADE'): Schema
    {
        $this->fk[] = "FOREIGN KEY ($col) REFERENCES $table($on) ON DELETE $onDelete";
        return $this;
    }

    public function unique(string $cols): Schema
    {
        $this->unique[] = $cols;
        return $this;
    }

    public function index(string $cols): Schema
    {
        $this->index[] = $cols;
        return $this;
    }

    /**
     * Polymorphic actor columns.
     * Adds nullable `{prefix}reader_id`, `{prefix}writer_id`, `{prefix}admin_id`
     * with FKs to the role tables. Exactly one is populated at write time.
     */
    public function actor(string $prefix = ''): Schema
    {
        foreach (['reader', 'writer', 'admin'] as $role) {
            $col = $prefix . $role . '_id';
            $this->cols[] = $col . ' ' . $this->bigint() . ' NULL';
            $this->fk[] = "FOREIGN KEY ($col) REFERENCES {$role}s(id) ON DELETE CASCADE";
        }
        return $this;
    }

    // ---------------------------------------------------------------
    // DDL execution
    // ---------------------------------------------------------------

    public function create(): void
    {
        $lines = $this->cols;
        foreach ($this->fk as $fk) {
            $lines[] = $fk;
        }
        foreach ($this->unique as $u) {
            $lines[] = "UNIQUE ($u)";
        }

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (\n    " . implode(",\n    ", $lines) . "\n)";
        if ($this->driver === 'mysql') {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        }

        $this->db->pdo->exec($sql);

        // Secondary indexes (best-effort; MySQL/PG create their own for FKs).
        foreach ($this->index as $cols) {
            $name = 'idx_' . $this->table . '_' . preg_replace('/[^A-Za-z0-9_]/', '_', $cols);
            $indexSql = "CREATE INDEX IF NOT EXISTS $name ON {$this->table}($cols)";
            if ($this->driver === 'mysql') {
                $indexSql = "CREATE INDEX $name ON {$this->table}($cols)";
            }
            try {
                $this->db->pdo->exec($indexSql);
            } catch (Throwable $e) {
                // Non-critical for the scaffold; never block a migration.
            }
        }
    }

    public function drop(): void
    {
        $this->db->pdo->exec("DROP TABLE IF EXISTS {$this->table}");
    }
}
