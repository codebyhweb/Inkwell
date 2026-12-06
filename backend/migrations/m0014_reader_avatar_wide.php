<?php

declare(strict_types=1);

use core\Application;

/**
 * m0014_reader_avatar_wide
 * -------------------------
 * Widens readers.avatar so it can hold a compressed base64 data-URI avatar
 * (uploaded from the app via expo-image-manipulator). The original column was
 * VARCHAR(500), far too small for image data.
 */
class m0014_reader_avatar_wide
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $db->exec('ALTER TABLE readers MODIFY avatar LONGTEXT NULL');
        } elseif ($driver === 'pgsql') {
            $db->exec('ALTER TABLE readers ALTER COLUMN avatar TYPE TEXT');
        }
        // SQLite cannot alter a column type — avatar stays TEXT there.
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $db->exec('ALTER TABLE readers MODIFY avatar VARCHAR(500) NULL');
        } elseif ($driver === 'pgsql') {
            $db->exec('ALTER TABLE readers ALTER COLUMN avatar TYPE VARCHAR(500)');
        }
    }
}
