<?php

declare(strict_types=1);

use core\Application;

class m0015_seed_comments
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;

        $readerId = (int) $db->query("SELECT id FROM readers WHERE email = 'amara@readora.test' LIMIT 1")->fetchColumn();
        if (!$readerId) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $story = function (string $title) use ($db): ?array {
            $stmt = $db->prepare('SELECT id, uuid FROM stories WHERE title = :t LIMIT 1');
            $stmt->execute([':t' => $title]);
            $row = $stmt->fetch();
            return $row ?: null;
        };

        $seed = [
            ['The Lantern Keeper', [
                ['I did not expect the ending of chapter three to hit that hard. That last line lives in my head rent free.', 3],
                ['The way the author writes the fog is genuinely unsettling. Perfect autumn read.', 1],
                ['Anyone else think the keeper is not who he claims to be? I have a theory.', 0],
            ]],
            ['Paper Cranes', [
                ['Beautiful prose. I keep re-reading the second letter.', 1],
                ['This one made me cry on the bus. Ten out of ten.', 2],
            ]],
            ['City of Glasswork', [
                ['The pacing in the middle chapters is superb.', 0],
                ['I would read a whole spin-off about the glassblowers.', 4],
            ]],
        ];

        foreach ($seed as [$title, $rows]) {
            $entry = $story($title);
            if (!$entry) {
                continue;
            }

            foreach ($rows as [$body, $likes]) {
                $exists = $db->prepare('SELECT id FROM comments WHERE story_id = :sid AND body = :b LIMIT 1');
                $exists->execute([':sid' => $entry['id'], ':b' => $body]);
                if ($exists->fetchColumn()) {
                    continue;
                }

                $db->prepare(
                    "INSERT INTO comments (uuid, owner_reader_id, story_id, chapter_id, parent_id, body, likes, is_pinned, is_moderated, created_at, updated_at)
                     VALUES (:uuid, :rid, :sid, NULL, NULL, :body, :likes, 0, 0, :created_at, :updated_at)"
                )->execute([
                    ':uuid' => sprintf(
                        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                        mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                    ),
                    ':rid' => $readerId,
                    ':sid' => $entry['id'],
                    ':body' => $body,
                    ':likes' => $likes,
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Application::$app->db->pdo->exec('DELETE FROM comments');
    }
}
