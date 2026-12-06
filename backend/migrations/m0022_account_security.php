<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0022_account_security
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        $columns = [
            'email_verified_at' => 'DATETIME NULL',
            'verification_token' => 'VARCHAR(64) NULL',
            'reset_token' => 'VARCHAR(64) NULL',
            'reset_expires_at' => 'DATETIME NULL',
            'notify_new_chapters' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'notify_follows' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'notify_achievements' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'privacy_public_profile' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'privacy_show_reading' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'deletion_requested_at' => 'DATETIME NULL',
        ];

        foreach (['readers', 'writers'] as $table) {
            foreach ($columns as $name => $definition) {
                if ($this->hasColumn($db, $driver, $table, $name)) {
                    continue;
                }

                if ($driver === 'sqlite') {
                    $db->exec("ALTER TABLE $table ADD COLUMN $name $definition");
                } else {
                    $db->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
                }
            }
        }

        if (!$this->hasTable($db, $driver, 'blocked_users')) {
            Schema::make(Application::$app->db)
                ->table('blocked_users')
                ->id()
                ->uuid()
                ->foreignId('blocker_id')->references('blocker_id', 'readers', 'id', 'CASCADE')
                ->foreignId('blocked_reader_id', true)->references('blocked_reader_id', 'readers', 'id', 'CASCADE')
                ->foreignId('blocked_writer_id', true)->references('blocked_writer_id', 'writers', 'id', 'CASCADE')
                ->timestamps()
                ->unique('blocker_id, blocked_reader_id, blocked_writer_id')
                ->index('blocker_id')
                ->create();
        }
    }

    private function hasColumn(\PDO $db, string $driver, string $table, string $column): bool
    {
        if ($driver === 'mysql') {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c'
            );
            $stmt->execute([':t' => $table, ':c' => $column]);
            return (int) $stmt->fetchColumn() > 0;
        }

        $stmt = $db->prepare("PRAGMA table_info($table)");
        $stmt->execute();
        foreach ($stmt->fetchAll() as $col) {
            if (($col['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }

    private function hasTable(\PDO $db, string $driver, string $table): bool
    {
        if ($driver === 'mysql') {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = :t'
            );
            $stmt->execute([':t' => $table]);
            return (int) $stmt->fetchColumn() > 0;
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = :t");
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($this->hasTable($db, $driver, 'blocked_users')) {
            $db->exec('DROP TABLE blocked_users');
        }

        foreach (['readers', 'writers'] as $table) {
            foreach (['email_verified_at', 'verification_token', 'reset_token', 'reset_expires_at',
                         'notify_new_chapters', 'notify_follows', 'notify_achievements',
                         'privacy_public_profile', 'privacy_show_reading', 'deletion_requested_at'] as $name) {
                if ($this->hasColumn($db, $driver, $table, $name)) {
                    $db->exec("ALTER TABLE `$table` DROP COLUMN `$name`");
                }
            }
        }
    }
}
