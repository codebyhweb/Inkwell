<?php

declare(strict_types=1);

use core\Application;

class m0020_seed_book_clubs
{
    private const CLUBS = [
        [
            'name' => 'The Slow Burn Society',
            'slug' => 'slow-burn-society',
            'description' => 'We read one book a month and take it slowly. Quiet stories, long conversations.',
            'story' => 'The Lantern Keeper',
            'category' => 'Fantasy',
            'members' => 148,
            'featured' => 1,
            'posts' => [
                ['linh.reads', 'Opening thread for this month. What did everyone make of the first three chapters?', 6],
                ['mira_pages', 'The pacing is so deliberate. Nothing happens for pages and yet I cannot stop reading.', 4],
                ['bookish.tomas', 'I keep noticing new things on a second pass. The fog descriptions especially.', 2],
            ],
        ],
        [
            'name' => 'Paper Cranes Readers',
            'slug' => 'paper-cranes-readers',
            'description' => 'Spoiler-friendly discussion for readers who finish early. We do not wait for anyone.',
            'story' => 'Paper Cranes',
            'category' => 'Literary',
            'members' => 92,
            'featured' => 1,
            'posts' => [
                ['mira_pages', 'Chapter nine completely reframes the opening. I had to go back and reread it.', 8],
                ['dev.arden', 'I finished it in one sitting and immediately regretted not making it last.', 3],
            ],
        ],
        [
            'name' => 'Night Shift Chapter Club',
            'slug' => 'night-shift-chapter-club',
            'description' => 'For people who read after midnight. Weekly threads, no judgement about the hour.',
            'story' => 'City of Glasswork',
            'category' => 'Fantasy',
            'members' => 61,
            'featured' => 0,
            'posts' => [
                ['dev.arden', 'Read three chapters at 2am. Big mistake, could not sleep after.', 5],
            ],
        ],
        [
            'name' => 'First Lines',
            'slug' => 'first-lines',
            'description' => 'We judge books by their opening sentence. Monthly short-story picks.',
            'story' => 'Paper Cranes',
            'category' => 'Literary',
            'members' => 37,
            'featured' => 0,
            'posts' => [],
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

        foreach (self::CLUBS as $club) {
            $exists = $db->prepare('SELECT id FROM book_clubs WHERE slug = :s LIMIT 1');
            $exists->execute([':s' => $club['slug']]);
            $clubId = $exists->fetchColumn();

            if (!$clubId) {
                $story = $db->prepare('SELECT id FROM stories WHERE title = :t LIMIT 1');
                $story->execute([':t' => $club['story']]);
                $storyId = $story->fetchColumn() ?: null;

                $cat = $db->prepare('SELECT id FROM story_categories WHERE name = :n LIMIT 1');
                $cat->execute([':n' => $club['category']]);
                $categoryId = $cat->fetchColumn() ?: null;

                $db->prepare(
                    "INSERT INTO book_clubs
                        (uuid, name, slug, description, cover, category_id, current_story_id, owner_writer_id, members_count, visibility, is_featured, created_at, updated_at)
                     VALUES
                        (:uuid, :name, :slug, :description, NULL, :category_id, :story_id, NULL, :members, 'public', :featured, '$now', '$now')"
                )->execute([
                    ':uuid' => $this->uuid(),
                    ':name' => $club['name'],
                    ':slug' => $club['slug'],
                    ':description' => $club['description'],
                    ':category_id' => $categoryId,
                    ':story_id' => $storyId,
                    ':members' => $club['members'],
                    ':featured' => $club['featured'],
                ]);
                $clubId = (int) $db->lastInsertId();
            }

            $clubId = (int) $clubId;

            foreach (['linh.reads', 'mira_pages', 'bookish.tomas', 'dev.arden'] as $username) {
                $rid = $readerId($username);
                if (!$rid) {
                    continue;
                }
                $has = $db->prepare('SELECT id FROM book_club_members WHERE club_id = :cid AND reader_id = :rid LIMIT 1');
                $has->execute([':cid' => $clubId, ':rid' => $rid]);
                if ($has->fetchColumn()) {
                    continue;
                }
                $db->prepare(
                    "INSERT INTO book_club_members (uuid, club_id, reader_id, role, created_at, updated_at)
                     VALUES (:uuid, :cid, :rid, 'member', '$now', '$now')"
                )->execute([':uuid' => $this->uuid(), ':cid' => $clubId, ':rid' => $rid]);
            }

            foreach ($club['posts'] as $i => [$username, $body, $likes]) {
                $rid = $readerId($username);
                if (!$rid) {
                    continue;
                }
                $has = $db->prepare('SELECT id FROM book_club_posts WHERE club_id = :cid AND body = :b LIMIT 1');
                $has->execute([':cid' => $clubId, ':b' => $body]);
                if ($has->fetchColumn()) {
                    continue;
                }
                $at = date('Y-m-d H:i:s', strtotime('-' . ($i + 1) . ' days'));
                $db->prepare(
                    "INSERT INTO book_club_posts (uuid, club_id, reader_id, body, likes, created_at, updated_at)
                     VALUES (:uuid, :cid, :rid, :body, :likes, :created_at, :updated_at)"
                )->execute([
                    ':uuid' => $this->uuid(),
                    ':cid' => $clubId,
                    ':rid' => $rid,
                    ':body' => $body,
                    ':likes' => $likes,
                    ':created_at' => $at,
                    ':updated_at' => $at,
                ]);
            }
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DELETE FROM book_club_posts');
        $db->exec('DELETE FROM book_club_members');
        $db->exec('DELETE FROM book_clubs');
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
