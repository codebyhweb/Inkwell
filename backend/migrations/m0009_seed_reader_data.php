<?php

declare(strict_types=1);

use core\Application;

/**
 * m0009_seed_reader_data
 * ----------------------
 * Seeds reading history + bookmarks for the demo reader (amara) so the
 * Home "Continue Reading" rail and Library tabs have real data.
 */
class m0009_seed_reader_data
{
    public function up(): void
    {
        $db = Application::$app->db;

        $readerId = $this->findId($db, 'readers', 'email', 'amara@inkwell.test');
        if (!$readerId) {
            return;
        }

        $library = [
            ['The Lantern Keeper', 68],
            ['Neon Divide', 32],
            ['Saltwater Hearts', 90],
            ['Emberfall', 12],
            ['Paper Cranes', 100],
            ['The Ninth Door', 45],
        ];

        $now = date('Y-m-d H:i:s');
        $days = 0;
        foreach ($library as [$title, $progress]) {
            $story = $this->findStory($db, $title);
            if (!$story) {
                continue;
            }
            $days++;
            $at = date('Y-m-d H:i:s', strtotime("-{$days} days 9:00"));
            $chapterId = $this->firstChapterId($db, (int) $story['id']);

            $stmt = $db->pdo->prepare(
                "INSERT INTO reading_history
                    (uuid, reader_id, story_id, chapter_id, last_position, progress_percent, read_time_seconds, last_read_at, created_at, updated_at)
                 VALUES
                    (:uuid, :rid, :sid, :cid, :pos, :p, :t, '$at', '$at', '$at')"
            );
            $stmt->execute([
                ':uuid' => $this->uuid(),
                ':rid' => $readerId,
                ':sid' => $story['id'],
                ':cid' => $chapterId ?: null,
                ':pos' => (int) (($progress / 100) * ((int) $story['word_count'] ?: 1000)),
                ':p' => $progress,
                ':t' => (int) ($progress * 120),
            ]);
        }

        // A couple of bookmarks so the Library "Saved" tab has content.
        foreach (['The Ninth Door', 'Quiet the Storm'] as $title) {
            $story = $this->findStory($db, $title);
            if (!$story) {
                continue;
            }
            $check = $db->pdo->prepare('SELECT id FROM bookmarks WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1');
            $check->execute([':rid' => $readerId, ':sid' => $story['id']]);
            if ($check->fetch()) {
                continue;
            }
            $ins = $db->pdo->prepare(
                "INSERT INTO bookmarks (uuid, owner_reader_id, story_id, chapter_id, created_at, updated_at)
                 VALUES (:uuid, :rid, :sid, NULL, '$now', '$now')"
            );
            $ins->execute([':uuid' => $this->uuid(), ':rid' => $readerId, ':sid' => $story['id']]);
        }
    }

    public function down(): void
    {
        $db = Application::$app->db;
        $db->pdo->exec('DELETE FROM reading_history');
        $db->pdo->exec('DELETE FROM bookmarks');
    }

    private function findId($db, string $table, string $col, $value): int
    {
        $stmt = $db->pdo->prepare("SELECT id FROM `$table` WHERE `$col` = :v LIMIT 1");
        $stmt->execute([':v' => $value]);
        return (int) $stmt->fetchColumn();
    }

    private function findStory($db, string $title): ?array
    {
        $stmt = $db->pdo->prepare('SELECT id, word_count FROM stories WHERE title = :t LIMIT 1');
        $stmt->execute([':t' => $title]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function firstChapterId($db, int $storyId): int
    {
        $stmt = $db->pdo->prepare('SELECT id FROM chapters WHERE story_id = :sid ORDER BY chapter_number ASC LIMIT 1');
        $stmt->execute([':sid' => $storyId]);
        return (int) $stmt->fetchColumn();
    }

    private function uuid(): string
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
