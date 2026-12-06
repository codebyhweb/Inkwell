<?php

declare(strict_types=1);

use core\Application;

class m0029_reviews_notifications
{
    public function up(): void
    {
        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $this->addUnique($pdo, 'ratings', 'uniq_rating_reader_story', 'owner_reader_id, story_id');
        $this->addUnique($pdo, 'reviews', 'uniq_review_reader_story', 'owner_reader_id, story_id');

        $settings = [
            ['review_require_reading', '0', 'reviews', 'bool', 0],
            ['review_min_progress', '20', 'reviews', 'number', 0],
            ['review_min_chapters', '1', 'reviews', 'number', 0],
            ['review_allow_self', '0', 'reviews', 'bool', 0],
            ['comments_rate_limit', '10', 'reviews', 'number', 0],
            ['comment_max_length', '2000', 'reviews', 'number', 1],
            ['notifications_email_enabled', '0', 'notifications', 'bool', 0],
            ['notifications_push_enabled', '0', 'notifications', 'bool', 0],
            ['monetization_enabled', '0', 'monetization', 'bool', 1],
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

        foreach (['notify_new_chapters', 'notify_follows', 'notify_achievements'] as $col) {
            $pdo->exec("UPDATE readers SET $col = 1 WHERE $col IS NULL");
            $pdo->exec("UPDATE writers SET $col = 1 WHERE $col IS NULL");
        }
    }

    private function addUnique(PDO $pdo, string $table, string $index, string $columns): void
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = :t AND index_name = :i'
        );
        $stmt->execute([':t' => $table, ':i' => $index]);
        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }
        $pdo->exec("ALTER TABLE $table ADD UNIQUE KEY $index ($columns)");
    }

    private function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
