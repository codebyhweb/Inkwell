<?php

declare(strict_types=1);

use core\Application;

/**
 * m0011_seed_writers
 * ------------------
 * Adds 3 extra writers, each with 10 stories spread across ALL genres
 * (30 new stories, every category represented).
 */
class m0011_seed_writers
{
    public function up(): void
    {
        $db = Application::$app->db;

        $cats = $db->pdo->query(
            'SELECT id, slug FROM story_categories WHERE is_active = 1 ORDER BY sort_order ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $catCount = count($cats);
        if ($catCount === 0) {
            return;
        }

        $gradients = ['purple', 'coral', 'blue', 'green', 'rose', 'dark', 'amber', 'teal'];

        $writers = [
            ['Ayo Balogun', 'ayobalogun@readora.test', 'A weaver of fantasy, sci-fi and epic worlds.'],
            ['Zara Okafor', 'zaraokafor@readora.test', 'Romance, drama and stories of the heart.'],
            ['Kai Mensah', 'kaimensah@readora.test', 'Mystery, thriller and midnight horror.'],
        ];

        $writerIds = [];
        foreach ($writers as $i => [$pen, $email, $bio]) {
            $writerIds[$i] = $this->insert($db, 'writers', [
                'uuid' => $this->uuid(),
                'pen_name' => $pen,
                'email' => $email,
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'bio' => $bio,
                'verified' => 1,
                'status' => 'active',
                'payout_enabled' => 1,
                'total_earnings' => 120 + $i * 75,
                'followers_count' => 200 + $i * 90,
            ]);
        }

        $titles = [
            'Echoes of the Fall', 'The Silent Tide', 'Crown of Embers', 'Beneath the Glass Moon',
            'The Last Cartographer', 'Wings of Ash', 'A Garden of Shadows', "The Clockmaker's Daughter",
            'River of Stars', 'The Hollow Crown', 'Salt and Smoke', 'The Winter Orchard',
            'Bones of the City', 'The Paper Kingdom', 'A Storm of Starlings', 'The Amber Thread',
            'Night of the Crescent', 'The Iron Garden', 'Fires of the North', 'The Glass Heart',
            'A Song for the Lost', 'The Veil Between', 'The Copper Throne', 'Shadow of the Sunbird',
            'The Drowned Cathedral', 'A Promise of Thunder', 'The Marmalade Letters', 'House of Mirrors',
            'The Quiet War', 'Ember & Ivy',
        ];

        $k = 0;
        foreach ($writerIds as $wi => $writerId) {
            for ($j = 0; $j < 10; $j++) {
                $cat = $cats[$k % $catCount];
                $title = $titles[$k % count($titles)];
                $views = 12000 + (($k * 7919) % 90000);
                $rating = 3.8 + (($k * 37) % 12) / 10;
                $premium = ($k % 3) === 0;
                $minutes = 9 + (($k * 7) % 6);

                $storyId = $this->insert($db, 'stories', [
                    'uuid' => $this->uuid(),
                    'writer_id' => $writerId,
                    'category_id' => (int) $cat['id'],
                    'language_id' => 1,
                    'title' => $title,
                    'subtitle' => "A story in the {$cat['slug']} genre by " . $writers[$wi][0] . '.',
                    'description' => "When the world changed, only the bold survived. A sweeping {$cat['slug']} tale of loss, courage and second chances.",
                    'cover' => $gradients[$k % count($gradients)],
                    'status' => 'published',
                    'completion_status' => ($k % 4) === 0 ? 'completed' : 'ongoing',
                    'is_premium' => $premium ? 1 : 0,
                    'age_rating' => ($k % 5) === 0 ? 'mature' : 'teen',
                    'views' => $views,
                    'likes' => (int) ($views * 0.09),
                    'avg_rating' => round($rating, 1),
                    'rating_count' => (int) ($views * 0.01),
                    'word_count' => 3 * $minutes * 250,
                    'chapter_count' => 3,
                    'bookmark_count' => (int) ($views * 0.006),
                    'is_featured' => 0,
                    'trending_score' => round($views / 1000 + $rating * 10, 2),
                    'published_at' => date('Y-m-d H:i:s', strtotime("-{$k} days")),
                ]);

                $chapterTitles = [['The Beginning', 0], ['Turning Tides', 1], ['New Horizons', 2]];
                $num = 1;
                foreach ($chapterTitles as [$chTitle, $offset]) {
                    $chMinutes = $minutes + $offset;
                    $this->insert($db, 'chapters', [
                        'uuid' => $this->uuid(),
                        'story_id' => $storyId,
                        'chapter_number' => $num,
                        'title' => $chTitle,
                        'content' => "Chapter $num of $title.\n\n" . str_repeat(
                            'The world held its breath, and then everything changed. ',
                            42
                        ),
                        'word_count' => $chMinutes * 250,
                        'reading_time_seconds' => $chMinutes * 60,
                        'status' => 'published',
                        'is_premium' => $premium && $num > 1 ? 1 : 0,
                        'views' => (int) ($views / $num),
                        'likes' => (int) ($views * 0.04),
                        'comments_count' => (int) ($views * 0.005),
                        'published_at' => date('Y-m-d H:i:s', strtotime("-{$k} days -{$num} weeks")),
                    ]);
                    $num++;
                }

                $k++;
            }
        }
    }

    public function down(): void
    {
        $db = Application::$app->db;
        $emails = ['ayobalogun@readora.test', 'zaraokafor@readora.test', 'kaimensah@readora.test'];
        foreach ($emails as $email) {
            $stmt = $db->pdo->prepare('SELECT id FROM writers WHERE email = :e LIMIT 1');
            $stmt->execute([':e' => $email]);
            $id = (int) $stmt->fetchColumn();
            if ($id) {
                $db->pdo->exec('DELETE FROM stories WHERE writer_id = ' . $id);
                $db->pdo->exec('DELETE FROM writers WHERE id = ' . $id);
            }
        }
    }

    private function insert($db, string $table, array $data): int
    {
        $cols = implode(', ', array_map(fn($c) => "`$c`", array_keys($data)));
        $phs = implode(', ', array_map(fn($c) => ":$c", array_keys($data)));
        $stmt = $db->pdo->prepare("INSERT INTO `$table` ($cols) VALUES ($phs)");
        foreach ($data as $k => $v) {
            $stmt->bindValue(":$k", $v);
        }
        $stmt->execute();
        return (int) $db->pdo->lastInsertId();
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
