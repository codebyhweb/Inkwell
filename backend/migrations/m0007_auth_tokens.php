<?php

declare(strict_types=1);

use core\Application;

/**
 * m0007_auth_tokens
 * -----------------
 * Adds token-based auth columns to the role tables and a few content flags:
 *   - readers / writers / admins: api_token, token_expires_at
 *   - stories: is_featured (editor picks), trending_score
 */
class m0007_auth_tokens
{
    public function up(): void
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        foreach (['readers', 'writers', 'admins'] as $table) {
            $this->addColumn($db, $driver, $table, 'api_token', 'VARCHAR(64) NULL');
            $this->addColumn($db, $driver, $table, 'token_expires_at', 'DATETIME NULL');
        }

        $this->addColumn($db, $driver, 'stories', 'is_featured', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($db, $driver, 'stories', 'trending_score', 'DECIMAL(10,2) NOT NULL DEFAULT 0');

        // Unique index on api_token (MySQL; SQLite best-effort).
        if ($driver !== 'sqlite') {
            foreach (['readers', 'writers', 'admins'] as $table) {
                try {
                    $db->pdo->exec("ALTER TABLE `$table` ADD UNIQUE INDEX `uq_{$table}_api_token` (`api_token`)");
                } catch (Throwable $e) {
                    // index may already exist — fine
                }
            }
        }
    }

    public function down(): void
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            return; // SQLite ALTER DROP COLUMN requires newer versions; skip.
        }
        foreach (['readers', 'writers', 'admins'] as $table) {
            $db->pdo->exec("ALTER TABLE `$table` DROP COLUMN `api_token`");
            $db->pdo->exec("ALTER TABLE `$table` DROP COLUMN `token_expires_at`");
        }
        $db->pdo->exec('ALTER TABLE `stories` DROP COLUMN `is_featured`');
        $db->pdo->exec('ALTER TABLE `stories` DROP COLUMN `trending_score`');
    }

    private function columnExists($db, string $table, string $column): bool
    {
        $driver = $db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $cols = $db->pdo->query("PRAGMA table_info(`$table`)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $c) {
                if ($c['name'] === $column) {
                    return true;
                }
            }
            return false;
        }
        $stmt = $db->pdo->query("SHOW COLUMNS FROM `$table` LIKE '" . addslashes($column) . "'");
        return (bool) $stmt->fetch();
    }

    private function addColumn($db, string $driver, string $table, string $column, string $definition): void
    {
        if ($this->columnExists($db, $table, $column)) {
            return;
        }
        $db->pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}
