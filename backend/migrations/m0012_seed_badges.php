<?php

declare(strict_types=1);

use core\Application;

/**
 * m0012_seed_badges — seed core badges and grant the demo reader a set of them
 * so the Badges page has real, working data.
 */
class m0012_seed_badges
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $badges = [
            ['first-chapter', 'First Chapter', 'Read your very first chapter.', 'book', 'common'],
            ['bookworm', 'Bookworm', 'Read 10 chapters across any stories.', 'book', 'common'],
            ['thirty-day-streak', '30-Day Streak', 'Keep a reading streak for 30 days.', 'flame', 'rare'],
            ['hundred-books', '100 Books', 'Finish 100 stories.', 'library', 'legendary'],
            ['night-owl', 'Night Owl', 'Read between midnight and 4 AM.', 'moon', 'rare'],
            ['top-reader', 'Top 1% Reader', 'Rank among the top 1% of readers.', 'crown', 'legendary'],
            ['marathon-reader', 'Marathon Reader', 'Read for 5 hours in one day.', 'clock', 'rare'],
            ['trendsetter', 'Trendsetter', 'Be among the first to read a trending story.', 'trending', 'epic'],
        ];

        $ids = [];
        $ins = $db->prepare(
            "INSERT INTO badges (uuid, name, slug, description, icon, rarity, created_at, updated_at)
             VALUES (:uuid, :name, :slug, :desc, :icon, :rarity, '$now', '$now')"
        );
        foreach ($badges as [$slug, $name, $desc, $icon, $rarity]) {
            $ins->execute([
                ':uuid' => self::uuid4(),
                ':name' => $name,
                ':slug' => $slug,
                ':desc' => $desc,
                ':icon' => $icon,
                ':rarity' => $rarity,
            ]);
            $ids[$slug] = (int) $db->lastInsertId();
        }

        // Grant the demo reader (id 1) a set of earned badges.
        $grant = ['first-chapter', 'bookworm', 'thirty-day-streak', 'night-owl', 'top-reader'];
        $ub = $db->prepare(
            "INSERT INTO user_badges (uuid, owner_reader_id, badge_id, is_featured, created_at, updated_at)
             VALUES (:uuid, 1, :bid, 0, '$now', '$now')"
        );
        foreach ($grant as $slug) {
            if (!isset($ids[$slug])) {
                continue;
            }
            $ub->execute([':uuid' => self::uuid4(), ':bid' => $ids[$slug]]);
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DELETE FROM user_badges');
        $db->exec('DELETE FROM badges');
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
