<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0027_reader_preferences
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        $exists = false;
        if ($driver === 'mysql') {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c'
            );
            $stmt->execute([':t' => 'readers', ':c' => 'reader_prefs']);
            $exists = (int) $stmt->fetchColumn() > 0;
        } else {
            $stmt = $db->prepare('PRAGMA table_info(readers)');
            $stmt->execute();
            foreach ($stmt->fetchAll() as $col) {
                if (($col['name'] ?? '') === 'reader_prefs') {
                    $exists = true;
                }
            }
        }

        if ($exists) {
            return;
        }

        if ($driver === 'mysql') {
            $db->exec('ALTER TABLE `readers` ADD COLUMN `reader_prefs` TEXT NULL');
        } else {
            $db->exec('ALTER TABLE readers ADD COLUMN reader_prefs TEXT NULL');
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $db->exec('ALTER TABLE `readers` DROP COLUMN `reader_prefs`');
        }
    }
}
