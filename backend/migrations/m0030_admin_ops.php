<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0030_admin_ops
{
    public function up(): void
    {
        $pdo = Application::$app->db->pdo;
        $schema = Schema::make(Application::$app->db);
        $now = date('Y-m-d H:i:s');

        if (!$this->hasTable($pdo, 'moderation_records')) {
            $pdo->exec("CREATE TABLE moderation_records (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                uuid CHAR(36) NOT NULL,
                admin_id INT UNSIGNED NULL,
                report_id INT UNSIGNED NULL,
                target_type VARCHAR(40) NOT NULL,
                target_id INT UNSIGNED NULL,
                target_label VARCHAR(255) NULL,
                decision VARCHAR(64) NOT NULL,
                reason TEXT NULL,
                notes TEXT NULL,
                action_taken VARCHAR(80) NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                UNIQUE KEY uniq_moderation_uuid (uuid),
                KEY idx_moderation_target (target_type, target_id),
                KEY idx_moderation_admin (admin_id),
                KEY idx_moderation_report (report_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->hasColumn($pdo, 'reports', 'decision')) {
            $pdo->exec("ALTER TABLE reports ADD COLUMN decision VARCHAR(64) NULL");
        }
        if (!$this->hasColumn($pdo, 'reports', 'resolution_notes')) {
            $pdo->exec("ALTER TABLE reports ADD COLUMN resolution_notes TEXT NULL");
        }
        if (!$this->hasColumn($pdo, 'reports', 'handled_at')) {
            $pdo->exec("ALTER TABLE reports ADD COLUMN handled_at DATETIME NULL");
        }

        if (!$this->hasColumn($pdo, 'stories', 'moderation_status')) {
            $pdo->exec("ALTER TABLE stories ADD COLUMN moderation_status VARCHAR(24) NOT NULL DEFAULT 'approved'");
        }
        if (!$this->hasColumn($pdo, 'stories', 'removed_reason')) {
            $pdo->exec("ALTER TABLE stories ADD COLUMN removed_reason TEXT NULL");
        }
        if (!$this->hasColumn($pdo, 'stories', 'moderated_at')) {
            $pdo->exec("ALTER TABLE stories ADD COLUMN moderated_at DATETIME NULL");
        }
        if (!$this->hasColumn($pdo, 'chapters', 'moderation_status')) {
            $pdo->exec("ALTER TABLE chapters ADD COLUMN moderation_status VARCHAR(24) NOT NULL DEFAULT 'approved'");
        }
        if (!$this->hasColumn($pdo, 'chapters', 'removed_reason')) {
            $pdo->exec("ALTER TABLE chapters ADD COLUMN removed_reason TEXT NULL");
        }

        if (!$this->hasColumn($pdo, 'comments', 'removed_reason')) {
            $pdo->exec("ALTER TABLE comments ADD COLUMN removed_reason TEXT NULL");
        }
        if (!$this->hasColumn($pdo, 'reviews', 'is_moderated')) {
            $pdo->exec("ALTER TABLE reviews ADD COLUMN is_moderated TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$this->hasColumn($pdo, 'readers', 'warning_count')) {
            $pdo->exec("ALTER TABLE readers ADD COLUMN warning_count INT NOT NULL DEFAULT 0");
        }
        if (!$this->hasColumn($pdo, 'writers', 'warning_count')) {
            $pdo->exec("ALTER TABLE writers ADD COLUMN warning_count INT NOT NULL DEFAULT 0");
        }
        if (!$this->hasColumn($pdo, 'writers', 'is_featured')) {
            $pdo->exec("ALTER TABLE writers ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$this->hasColumn($pdo, 'collections', 'is_featured')) {
            $pdo->exec("ALTER TABLE collections ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$this->hasColumn($pdo, 'story_categories', 'is_featured')) {
            $pdo->exec("ALTER TABLE story_categories ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0");
        }

        $settings = [
            ['site_description', 'Serialised fiction from independent writers.', 'general', 'string', 1],
            ['site_logo_text', 'Inkwell', 'general', 'string', 1],
            ['terms_url', '/terms', 'general', 'string', 1],
            ['privacy_url', '/privacy', 'general', 'string', 1],
            ['publication_policy', 'direct', 'moderation', 'select', 1],
            ['content_ratings_enabled', 'all,teen,mature', 'moderation', 'string', 1],
            ['maintenance_mode', '0', 'general', 'bool', 1],
            ['maintenance_message', 'Inkwell is briefly offline for maintenance. Back soon.', 'general', 'string', 1],
            ['registration_open', '1', 'general', 'bool', 1],
            ['registration_requires_verification', '0', 'general', 'bool', 0],
            ['comments_enabled', '1', 'reviews', 'bool', 1],
            ['comments_require_approval', '0', 'reviews', 'bool', 0],
            ['homepage_sections', 'trending,popular_this_week,recently_updated,new_releases,recommended,completed,featured_writers', 'content', 'string', 0],
            ['featured_collections', '', 'content', 'string', 1],
            ['notification_template_new_chapter', 'New chapter: {chapter} in {story}', 'notifications', 'string', 0],
            ['notification_template_follow', '{reader} started following you', 'notifications', 'string', 0],
            ['notification_template_comment', '{reader} commented on {story}', 'notifications', 'string', 0],
        ];

        $find = $pdo->prepare('SELECT id FROM settings WHERE setting_key = :k LIMIT 1');
        $ins = $pdo->prepare(
            'INSERT INTO settings (uuid, setting_key, value, setting_group, type, is_public, created_at, updated_at)
             VALUES (:uuid, :k, :v, :g, :t, :p, :c1, :c2)'
        );

        foreach ($settings as [$key, $value, $group, $type, $public]) {
            $find->execute([':k' => $key]);
            if ($find->fetchColumn()) {
                continue;
            }
            $ins->execute([
                ':uuid' => $this->uuid4(),
                ':k' => $key,
                ':v' => $value,
                ':g' => $group,
                ':t' => $type,
                ':p' => $public,
                ':c1' => $now,
                ':c2' => $now,
            ]);
        }

        if (!$this->hasColumn($pdo, 'admins', 'last_action_at')) {
            $pdo->exec('ALTER TABLE admins ADD COLUMN last_action_at DATETIME NULL');
        }

        $superJson = json_encode([
            'role' => 'super_admin',
            'permissions' => [
                'dashboard.view', 'users.view', 'users.manage', 'users.sensitive', 'roles.manage',
                'content.view', 'content.manage', 'content.remove', 'taxonomy.manage',
                'reports.view', 'reports.manage', 'settings.view', 'settings.manage', 'audit.view',
            ],
        ], JSON_UNESCAPED_SLASHES);

        $stmt = $pdo->prepare('UPDATE admins SET permissions = :p WHERE permissions IS NULL OR permissions = "" OR permissions = :legacy');
        $stmt->execute([':p' => $superJson, ':legacy' => '["*"]']);

        $pdo->exec("UPDATE reports SET status = 'investigating' WHERE status = 'under_review'");
        $pdo->exec("UPDATE reports SET status = 'resolved' WHERE status = 'action_taken'");
    }

    private function hasTable(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t');
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function hasColumn(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c'
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
