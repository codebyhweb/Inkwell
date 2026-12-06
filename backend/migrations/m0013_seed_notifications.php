<?php

declare(strict_types=1);

use core\Application;

/**
 * m0013_seed_notifications
 * -------------------------
 * Seeds a handful of realistic notifications for the demo reader (amara) so
 * the Notifications page has real, working data.
 */
class m0013_seed_notifications
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;

        $readerId = (int) $db->query("SELECT id FROM readers WHERE email = 'amara@inkwell.test' LIMIT 1")->fetchColumn();
        if (!$readerId) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // Look up writer ids for the actor column.
        $writerId = function (string $penName) use ($db): ?int {
            $stmt = $db->prepare('SELECT id FROM writers WHERE pen_name = :p LIMIT 1');
            $stmt->execute([':p' => $penName]);
            $id = $stmt->fetchColumn();
            return $id ? (int) $id : null;
        };

        $storyUuid = function (string $title) use ($db): ?string {
            $stmt = $db->prepare('SELECT uuid FROM stories WHERE title = :t LIMIT 1');
            $stmt->execute([':t' => $title]);
            $uuid = $stmt->fetchColumn();
            return $uuid ?: null;
        };

        $lantern = $storyUuid('The Lantern Keeper');
        $neon = $storyUuid('Neon Divide');
        $mara = $writerId('Mara Vale');
        $castellan = $writerId('R. Castellan');

        $seed = [
            [
                'type' => 'new_chapter',
                'actor_writer_id' => $mara,
                'data' => ['story_title' => 'The Lantern Keeper', 'story_uuid' => $lantern, 'chapter_number' => 7],
                'url' => $lantern ? "/stories/$lantern/chapter/7" : null,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours')),
            ],
            [
                'type' => 'follow',
                'actor_writer_id' => $castellan,
                'data' => ['writer_name' => 'R. Castellan'],
                'url' => null,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day 11:30')),
            ],
            [
                'type' => 'badge_earned',
                'actor_writer_id' => null,
                'data' => ['badge_name' => 'Night Owl', 'badge_slug' => 'night-owl', 'rarity' => 'rare'],
                'url' => null,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days 3:00')),
            ],
            [
                'type' => 'new_chapter',
                'actor_writer_id' => $castellan,
                'data' => ['story_title' => 'Neon Divide', 'story_uuid' => $neon, 'chapter_number' => 5],
                'url' => $neon ? "/stories/$neon/chapter/5" : null,
                'is_read' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 days 18:20')),
            ],
            [
                'type' => 'welcome',
                'actor_writer_id' => null,
                'data' => ['message' => 'Welcome to Inkwell — your next favorite story is waiting.'],
                'url' => null,
                'is_read' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-6 days 9:00')),
            ],
        ];

        $ins = $db->prepare(
            "INSERT INTO notifications
                (uuid, recipient_reader_id, actor_writer_id, actor_reader_id, actor_admin_id,
                 type, data, url, is_read, read_at, created_at, updated_at)
             VALUES
                (:uuid, :rid, :aw, NULL, NULL, :type, :data, :url, :is_read, :read_at, :created_at, :updated_at)"
        );

        foreach ($seed as $n) {
            $created = $n['created_at'];
            $isRead = (int) $n['is_read'];
            $ins->execute([
                ':uuid' => self::uuid4(),
                ':rid' => $readerId,
                ':aw' => $n['actor_writer_id'],
                ':type' => $n['type'],
                ':data' => json_encode($n['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ':url' => $n['url'],
                ':is_read' => $isRead,
                ':read_at' => $isRead ? $created : null,
                ':created_at' => $created,
                ':updated_at' => $created,
            ]);
        }
    }

    public function down(): void
    {
        Application::$app->db->pdo->exec('DELETE FROM notifications');
    }

    private static function uuid4(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }
}
