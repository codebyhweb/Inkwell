<?php

declare(strict_types=1);

use core\Application;

/**
 * m0008_seed
 * ----------
 * Seeds reference data + demo content so the API and app have something to show:
 *   - languages, categories (genres), tags
 *   - demo admin / writers / reader (password: password123)
 *   - 8 demo stories matching the frontend mockup, with chapters
 */
class m0008_seed
{
    private const DEMO_PASSWORD = 'password123';

    public function up(): void
    {
        $db = Application::$app->db;

        $this->seedLanguages($db);
        $categoryIds = $this->seedCategories($db);
        $this->seedTags($db);
        $this->seedAdmins($db);
        $writerIds = $this->seedWriters($db);
        $readerId = $this->seedReader($db);

        $this->seedStories($db, $categoryIds, $writerIds);
    }

    public function down(): void
    {
        $db = Application::$app->db;
        foreach (['chapters', 'stories', 'story_tag_map', 'story_tags', 'story_categories', 'languages', 'readers', 'writers', 'admins'] as $table) {
            $db->pdo->exec("DELETE FROM `$table`");
        }
    }

    // ------------------------------------------------------------------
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

    private function idBySlug($db, string $table, string $slug): int
    {
        $stmt = $db->pdo->prepare("SELECT id FROM `$table` WHERE slug = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        return (int) $stmt->fetchColumn();
    }

    private function seedLanguages($db): void
    {
        $languages = [
            ['English', 'en', 'English'],
            ['Spanish', 'es', 'Español'],
            ['French', 'fr', 'Français'],
            ['Yoruba', 'yo', 'Yorùbá'],
            ['Hausa', 'ha', 'Hausa'],
            ['Igbo', 'ig', 'Igbo'],
        ];
        foreach ($languages as [$name, $code, $native]) {
            $this->insert($db, 'languages', [
                'uuid' => $this->uuid(),
                'name' => $name,
                'code' => $code,
                'native_name' => $native,
                'is_active' => 1,
            ]);
        }
    }

    private function seedCategories($db): array
    {
        $genres = [
            'Romance', 'Fantasy', 'Horror', 'Thriller', 'Mystery', 'Action', 'Adventure',
            'Sci-Fi', 'Historical', 'Crime', 'Comedy', 'Drama', 'Teen Fiction', 'Young Adult',
            'Poetry', 'Fan Fiction', "Children's", 'Spiritual', 'African Stories',
            'Nigerian Stories', 'LGBTQ+', 'Educational', 'Self Help',
        ];
        $ids = [];
        $order = 1;
        foreach ($genres as $genre) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $genre), '-'));
            $id = $this->insert($db, 'story_categories', [
                'uuid' => $this->uuid(),
                'name' => $genre,
                'slug' => $slug,
                'description' => "Stories in the $genre genre.",
                'sort_order' => $order,
                'is_active' => 1,
            ]);
            $ids[$slug] = $id;
            $order++;
        }
        return $ids;
    }

    private function seedTags($db): void
    {
        $tags = [
            'enemies-to-lovers', 'slowburn', 'found-family', 'dragons', 'dystopia',
            'academia', 'cozy', 'plot-twist', 'angst', 'magic-system', 'friends-to-lovers',
            'second-chance', 'dark-fantasy', 'time-travel', 'urban-fantasy',
        ];
        foreach ($tags as $tag) {
            $this->insert($db, 'story_tags', [
                'uuid' => $this->uuid(),
                'name' => $tag,
                'slug' => $tag,
                'usage_count' => 0,
            ]);
        }
    }

    private function seedAdmins($db): void
    {
        $this->insert($db, 'admins', [
            'uuid' => $this->uuid(),
            'name' => 'Inkwell Admin',
            'email' => 'admin@inkwell.test',
            'password' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT),
            'permissions' => json_encode(['*']),
            'status' => 'active',
        ]);
    }

    private function seedWriters($db): array
    {
        $writers = [
            ['R. Castellan', 'Neon Divide'],
            ['Dev Okoro', 'Saltwater Hearts'],
            ['A. Brecht', 'The Ninth Door'],
            ['Nomi Adeyemi', 'Emberfall'],
            ['Yuki Tan', 'Paper Cranes'],
            ['Mara Vale', 'The Lantern Keeper'],
            ['Ines Lund', 'Quiet the Storm'],
            ['L. Marsh', 'City of Glasswork'],
        ];

        $ids = [];
        foreach ($writers as $i => [$penName, $work]) {
            $email = strtolower(str_replace(['.', ' '], '', $penName)) . '@inkwell.test';
            $id = $this->insert($db, 'writers', [
                'uuid' => $this->uuid(),
                'pen_name' => $penName,
                'email' => $email,
                'password' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT),
                'bio' => "$penName is a storyteller on Inkwell, known for $work.",
                'verified' => $i < 4 ? 1 : 0,
                'status' => 'active',
                'payout_enabled' => 1,
                'total_earnings' => ($i + 1) * 42.5,
                'followers_count' => 500 + $i * 130,
            ]);
            $ids[$penName] = $id;
        }
        return $ids;
    }

    private function seedReader($db): int
    {
        return $this->insert($db, 'readers', [
            'uuid' => $this->uuid(),
            'username' => 'amara',
            'email' => 'amara@inkwell.test',
            'password' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT),
            'bio' => 'Fantasy & romance reader. 100+ books and counting. 📚',
            'xp' => 2740,
            'level' => 12,
            'coins' => 340,
            'streak' => 27,
            'total_reading_seconds' => 1144800, // ~318h
            'status' => 'active',
        ]);
    }

    private function seedStories($db, array $cat, array $writers): void
    {
        $stories = [
            [
                'title' => 'Neon Divide', 'writer' => 'R. Castellan', 'genre' => 'sci-fi', 'cover' => 'blue',
                'views' => 210000, 'rating' => 4.7, 'ratings' => 5214, 'premium' => 0, 'age' => 'teen',
                'completed' => 0, 'featured' => 0, 'blurb' => 'Two rival pilots race to split the last remaining sun.',
            ],
            [
                'title' => 'Saltwater Hearts', 'writer' => 'Dev Okoro', 'genre' => 'romance', 'cover' => 'coral',
                'views' => 89000, 'rating' => 4.6, 'ratings' => 3102, 'premium' => 1, 'age' => 'teen',
                'completed' => 0, 'featured' => 0, 'blurb' => 'A lighthouse keeper and a stranger who washes ashore.',
            ],
            [
                'title' => 'The Ninth Door', 'writer' => 'A. Brecht', 'genre' => 'mystery', 'cover' => 'dark',
                'views' => 76000, 'rating' => 4.5, 'ratings' => 2877, 'premium' => 0, 'age' => 'teen',
                'completed' => 0, 'featured' => 0, 'blurb' => 'Every house on the street hides one door too many.',
            ],
            [
                'title' => 'Emberfall', 'writer' => 'Nomi Adeyemi', 'genre' => 'fantasy', 'cover' => 'amber',
                'views' => 154000, 'rating' => 4.9, 'ratings' => 7401, 'premium' => 1, 'age' => 'teen',
                'completed' => 0, 'featured' => 0, 'blurb' => 'A girl who can hear fire plots the fall of an empire.',
            ],
            [
                'title' => 'Paper Cranes', 'writer' => 'Yuki Tan', 'genre' => 'young-adult', 'cover' => 'teal',
                'views' => 52000, 'rating' => 4.4, 'ratings' => 1988, 'premium' => 0, 'age' => 'all',
                'completed' => 0, 'featured' => 0, 'blurb' => 'One thousand cranes, one quiet promise.',
            ],
            [
                'title' => 'The Lantern Keeper', 'writer' => 'Mara Vale', 'genre' => 'fantasy', 'cover' => 'purple',
                'views' => 128000, 'rating' => 4.8, 'ratings' => 6330, 'premium' => 1, 'age' => 'teen',
                'completed' => 1, 'featured' => 0, 'blurb' => 'She keeps the lights so the dead stay asleep.',
            ],
            [
                'title' => 'Quiet the Storm', 'writer' => 'Ines Lund', 'genre' => 'drama', 'cover' => 'green',
                'views' => 63000, 'rating' => 4.6, 'ratings' => 2405, 'premium' => 0, 'age' => 'all',
                'completed' => 1, 'featured' => 1, 'blurb' => 'A violinist loses her hearing on the eve of her debut.',
            ],
            [
                'title' => 'City of Glasswork', 'writer' => 'L. Marsh', 'genre' => 'adventure', 'cover' => 'rose',
                'views' => 91000, 'rating' => 4.7, 'ratings' => 3551, 'premium' => 1, 'age' => 'teen',
                'completed' => 0, 'featured' => 1, 'blurb' => 'The capital is built on the backs of clockwork giants.',
            ],
        ];

        $titlesByStory = [
            'The Lantern Keeper' => [
                ['The Drowning Light', 12], ["Grandmother's Keep", 15],
                ['What the Tide Kept', 11], ['A Visitor of Salt', 14],
            ],
            'Neon Divide' => [
                ['First Light', 11], ['The Race Begins', 13], ['Below the Grid', 12], ['A Hollow Sun', 15],
            ],
            'Emberfall' => [
                ['The Girl Who Heard Fire', 14], ['Ashes of the Court', 16], ['A Crown of Cinders', 13],
            ],
        ];

        foreach ($stories as $s) {
            $writerId = $writers[$s['writer']] ?? 0;
            $catId = $cat[$s['genre']] ?? null;

            $chapterCount = isset($titlesByStory[$s['title']]) ? count($titlesByStory[$s['title']]) : 3;
            $totalMinutes = 0;
            if (isset($titlesByStory[$s['title']])) {
                foreach ($titlesByStory[$s['title']] as $ch) {
                    $totalMinutes += $ch[1];
                }
            } else {
                $totalMinutes = $chapterCount * 12;
            }

            $storyId = $this->insert($db, 'stories', [
                'uuid' => $this->uuid(),
                'writer_id' => $writerId,
                'category_id' => $catId,
                'language_id' => 1,
                'title' => $s['title'],
                'subtitle' => $s['blurb'],
                'description' => $s['blurb'] . ' Now a Inkwell original, with new chapters every week.',
                'cover' => $s['cover'],
                'status' => 'published',
                'completion_status' => $s['completed'] ? 'completed' : 'ongoing',
                'is_premium' => $s['premium'],
                'age_rating' => $s['age'],
                'views' => $s['views'],
                'likes' => (int) ($s['ratings'] * 2.4),
                'avg_rating' => $s['rating'],
                'rating_count' => $s['ratings'],
                'word_count' => $totalMinutes * 250,
                'chapter_count' => $chapterCount,
                'bookmark_count' => (int) ($s['ratings'] * 0.8),
                'is_featured' => $s['featured'],
                'trending_score' => $s['views'] / 1000 + $s['rating'] * 10,
                'published_at' => date('Y-m-d H:i:s', strtotime("-{$s['ratings']} hours")),
            ]);

            $chapterDefs = $titlesByStory[$s['title']] ?? [
                ['The Beginning', 11], ['Turning Points', 12], ['New Horizons', 13],
            ];
            $num = 1;
            foreach ($chapterDefs as [$chTitle, $minutes]) {
                $this->insert($db, 'chapters', [
                    'uuid' => $this->uuid(),
                    'story_id' => $storyId,
                    'chapter_number' => $num,
                    'title' => $chTitle,
                    'content' => "Chapter $num of {$s['title']}.\n\n" . str_repeat(
                        'The world was quiet, and then it was not. ',
                        40
                    ),
                    'word_count' => $minutes * 250,
                    'reading_time_seconds' => $minutes * 60,
                    'status' => 'published',
                    'is_premium' => $s['premium'] && $num > 1 ? 1 : 0,
                    'views' => (int) ($s['views'] / max(1, $num)),
                    'likes' => (int) ($s['ratings'] * 0.4),
                    'comments_count' => (int) ($s['ratings'] * 0.05),
                    'published_at' => date('Y-m-d H:i:s', strtotime("-{$num} weeks")),
                ]);
                $num++;
            }
        }
    }
}
