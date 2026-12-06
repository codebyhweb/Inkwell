<?php

declare(strict_types=1);

use core\Application;

class m0016_seed_community_readers
{
    private const PASSWORD = 'password123';

    private const READERS = [
        ['linh.reads', 'linh@inkwell.test', 'Chasing quiet stories and strong coffee.'],
        ['bookish.tomas', 'tomas@inkwell.test', 'Fantasy, folklore, and anything with a good map.'],
        ['mira_pages', 'mira@inkwell.test', 'Poetry in the margins.'],
        ['dev.arden', 'arden@inkwell.test', 'I read one chapter before bed. Every night.'],
    ];

    private const DISCUSSIONS = [
        'The Lantern Keeper' => [
            ['linh.reads', 'I did not expect the ending of chapter three to hit that hard. That last line lives in my head rent free.', 3],
            ['bookish.tomas', 'The way the author writes the fog is genuinely unsettling. Perfect autumn read.', 1],
            ['mira_pages', 'Anyone else think the keeper is not who he claims to be? I have a theory.', 0],
        ],
        'Paper Cranes' => [
            ['mira_pages', 'Beautiful prose. I keep re-reading the second letter.', 1],
            ['linh.reads', 'This one made me cry on the bus. Ten out of ten.', 2],
        ],
        'City of Glasswork' => [
            ['dev.arden', 'The pacing in the middle chapters is superb.', 0],
            ['bookish.tomas', 'I would read a whole spin-off about the glassblowers.', 4],
        ],
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $readerId = function (string $username) use ($db): ?int {
            $stmt = $db->prepare('SELECT id FROM readers WHERE username = :u LIMIT 1');
            $stmt->execute([':u' => $username]);
            $id = $stmt->fetchColumn();
            return $id ? (int) $id : null;
        };

        foreach (self::READERS as [$username, $email, $bio]) {
            if ($readerId($username) !== null) {
                continue;
            }

            $exists = $db->prepare('SELECT id FROM readers WHERE email = :e LIMIT 1');
            $exists->execute([':e' => $email]);
            if ($exists->fetchColumn()) {
                continue;
            }

            $db->prepare(
                "INSERT INTO readers (uuid, username, email, password, bio, xp, level, coins, streak, total_reading_seconds, status, created_at, updated_at)
                 VALUES (:uuid, :u, :e, :p, :bio, 0, 1, 0, 0, 0, 'active', '$now', '$now')"
            )->execute([
                ':uuid' => $this->uuid(),
                ':u' => $username,
                ':e' => $email,
                ':p' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                ':bio' => $bio,
            ]);
        }

        $fallback = $readerId('amara');
        $x = 0;

        foreach (self::DISCUSSIONS as $title => $rows) {
            $stmt = $db->prepare('SELECT id FROM stories WHERE title = :t LIMIT 1');
            $stmt->execute([':t' => $title]);
            $storyId = $stmt->fetchColumn();
            if (!$storyId) {
                continue;
            }

            foreach ($rows as [$username, $body, $likes]) {
                $existing = $db->prepare('SELECT id FROM comments WHERE story_id = :sid AND body = :b LIMIT 1');
                $existing->execute([':sid' => $storyId, ':b' => $body]);
                $commentId = $existing->fetchColumn();

                $owner = $readerId($username) ?? $fallback;
                if (!$owner) {
                    continue;
                }

                if ($commentId) {
                    $db->prepare('UPDATE comments SET owner_reader_id = :rid, likes = :likes WHERE id = :id')
                        ->execute([':rid' => $owner, ':likes' => $likes, ':id' => $commentId]);
                } else {
                    $x++;
                    $db->prepare(
                        "INSERT INTO comments (uuid, owner_reader_id, story_id, chapter_id, parent_id, body, likes, is_pinned, is_moderated, created_at, updated_at)
                         VALUES (:uuid, :rid, :sid, NULL, NULL, :body, :likes, 0, 0, :created_at, :updated_at)"
                    )->execute([
                        ':uuid' => $this->uuid(),
                        ':rid' => $owner,
                        ':sid' => $storyId,
                        ':body' => $body,
                        ':likes' => $likes,
                        ':created_at' => date('Y-m-d H:i:s', strtotime("-{$x} hours")),
                        ':updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec("DELETE FROM readers WHERE email IN ('linh@inkwell.test', 'tomas@inkwell.test', 'mira@inkwell.test', 'arden@inkwell.test')");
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
