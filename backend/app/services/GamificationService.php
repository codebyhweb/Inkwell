<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class GamificationService
{
    public const DEFAULT_DAILY_GOAL_MINUTES = 20;
    public const DEFAULT_DAILY_GOAL_CHAPTERS = 1;

    private static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    public static function goal(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT reader_prefs FROM readers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $readerId]);
        $raw = $stmt->fetchColumn();
        $prefs = $raw ? (json_decode((string) $raw, true) ?: []) : [];

        $minutes = (int) ($prefs['daily_goal_minutes'] ?? self::DEFAULT_DAILY_GOAL_MINUTES);
        $chapters = (int) ($prefs['daily_goal_chapters'] ?? self::DEFAULT_DAILY_GOAL_CHAPTERS);

        return [
            'daily_goal_minutes' => max(5, min(600, $minutes)),
            'daily_goal_chapters' => max(0, min(50, $chapters)),
            'reminders' => (bool) ($prefs['goal_reminders'] ?? false),
        ];
    }

    public static function saveGoal(int $readerId, array $input): array
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT reader_prefs FROM readers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $readerId]);
        $raw = $stmt->fetchColumn();
        $prefs = $raw ? (json_decode((string) $raw, true) ?: []) : [];

        if (array_key_exists('daily_goal_minutes', $input)) {
            $prefs['daily_goal_minutes'] = max(5, min(600, (int) $input['daily_goal_minutes']));
        }
        if (array_key_exists('daily_goal_chapters', $input)) {
            $prefs['daily_goal_chapters'] = max(0, min(50, (int) $input['daily_goal_chapters']));
        }
        if (array_key_exists('reminders', $input)) {
            $prefs['goal_reminders'] = (bool) $input['reminders'];
        }

        $db->prepare('UPDATE readers SET reader_prefs = :p, updated_at = :u WHERE id = :id')->execute([
            ':p' => json_encode($prefs, JSON_UNESCAPED_UNICODE),
            ':u' => date('Y-m-d H:i:s'),
            ':id' => $readerId,
        ]);

        return self::goal($readerId);
    }

    /** Minutes read today plus chapters finished today, against the goal. */
    public static function today(int $readerId): array
    {
        $db = Application::$app->db->pdo;
        $goal = self::goal($readerId);
        $todayStart = date('Y-m-d 00:00:00');

        $stmt = $db->prepare(
            'SELECT COALESCE(SUM(read_time_seconds), 0) AS seconds, COUNT(*) AS sessions
             FROM reading_history WHERE reader_id = :r AND last_read_at >= :since'
        );
        $stmt->execute([':r' => $readerId, ':since' => $todayStart]);
        $row = $stmt->fetch() ?: ['seconds' => 0, 'sessions' => 0];

        $minutes = (int) floor(((int) $row['seconds']) / 60);

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM reading_progress_log
             WHERE reader_id = :r AND progress_percent >= 100 AND created_at >= :since'
        );
        $stmt->execute([':r' => $readerId, ':since' => $todayStart]);
        $completedToday = (int) $stmt->fetchColumn();

        $minutesPct = $goal['daily_goal_minutes'] > 0
            ? min(100, (int) round($minutes / $goal['daily_goal_minutes'] * 100))
            : 100;

        return [
            'minutes_read' => $minutes,
            'chapters_completed' => $completedToday,
            'sessions' => (int) $row['sessions'],
            'goal_minutes' => $goal['daily_goal_minutes'],
            'goal_chapters' => $goal['daily_goal_chapters'],
            'minutes_progress' => $minutesPct,
            'goal_met' => $minutesPct >= 100,
        ];
    }

    /** Records activity for the day and advances the streak exactly once per day. */
    public static function touchStreak(int $readerId): array
    {
        $db = Application::$app->db->pdo;
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $stmt = $db->prepare('SELECT * FROM reading_streaks WHERE reader_id = :r LIMIT 1');
        $stmt->execute([':r' => $readerId]);
        $row = $stmt->fetch();
        $now = date('Y-m-d H:i:s');

        if (!$row) {
            $db->prepare(
                "INSERT INTO reading_streaks (uuid, reader_id, current_streak, longest_streak, last_active_day, created_at, updated_at)
                 VALUES (:uuid, :r, 1, 1, :day, :c1, :c2)"
            )->execute([':uuid' => self::uuid4(), ':r' => $readerId, ':day' => $today, ':c1' => $now, ':c2' => $now]);
            self::syncReaderStreak($readerId, 1);
            return ['current_streak' => 1, 'longest_streak' => 1, 'advanced' => true];
        }

        $last = (string) ($row['last_active_day'] ?? '');
        $current = (int) $row['current_streak'];
        $longest = (int) $row['longest_streak'];

        if ($last === $today) {
            return ['current_streak' => $current, 'longest_streak' => $longest, 'advanced' => false];
        }

        $current = $last === $yesterday ? $current + 1 : 1;
        $longest = max($longest, $current);

        $db->prepare('UPDATE reading_streaks SET current_streak = :c, longest_streak = :l, last_active_day = :d, updated_at = :u WHERE id = :id')
            ->execute([':c' => $current, ':l' => $longest, ':d' => $today, ':u' => $now, ':id' => (int) $row['id']]);

        self::syncReaderStreak($readerId, $current);

        return ['current_streak' => $current, 'longest_streak' => $longest, 'advanced' => true];
    }

    private static function syncReaderStreak(int $readerId, int $current): void
    {
        try {
            Application::$app->db->pdo
                ->prepare('UPDATE readers SET streak = :s WHERE id = :id')
                ->execute([':s' => $current, ':id' => $readerId]);
        } catch (\Throwable $e) {
        }
    }

    public static function streak(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT current_streak, longest_streak, last_active_day FROM reading_streaks WHERE reader_id = :r LIMIT 1'
        );
        $stmt->execute([':r' => $readerId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['current_streak' => 0, 'longest_streak' => 0, 'last_active_day' => null, 'active_today' => false];
        }

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $last = (string) $row['last_active_day'];
        $current = (int) $row['current_streak'];

        if ($last !== $today && $last !== $yesterday) {
            $current = 0;
        }

        return [
            'current_streak' => $current,
            'longest_streak' => max((int) $row['longest_streak'], $current),
            'last_active_day' => $row['last_active_day'],
            'active_today' => $last === $today,
        ];
    }

    public static function milestones(int $readerId): array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT COUNT(*) AS books, COALESCE(SUM(read_time_seconds), 0) AS seconds
             FROM reading_history WHERE reader_id = :r'
        );
        $stmt->execute([':r' => $readerId]);
        $stats = $stmt->fetch() ?: ['books' => 0, 'seconds' => 0];

        $books = (int) $stats['books'];
        $hours = (int) floor(((int) $stats['seconds']) / 3600);
        $streak = self::streak($readerId);
        $longest = (int) $streak['longest_streak'];

        $defs = [
            ['key' => 'first_book', 'label' => 'First book finished', 'target' => 1, 'value' => $books, 'unit' => 'books'],
            ['key' => 'ten_books', 'label' => '10 books read', 'target' => 10, 'value' => $books, 'unit' => 'books'],
            ['key' => 'fifty_books', 'label' => '50 books read', 'target' => 50, 'value' => $books, 'unit' => 'books'],
            ['key' => 'hundred_books', 'label' => '100 books read', 'target' => 100, 'value' => $books, 'unit' => 'books'],
            ['key' => 'ten_hours', 'label' => '10 hours reading', 'target' => 10, 'value' => $hours, 'unit' => 'hours'],
            ['key' => 'hundred_hours', 'label' => '100 hours reading', 'target' => 100, 'value' => $hours, 'unit' => 'hours'],
            ['key' => 'week_streak', 'label' => '7-day streak', 'target' => 7, 'value' => $longest, 'unit' => 'days'],
            ['key' => 'month_streak', 'label' => '30-day streak', 'target' => 30, 'value' => $longest, 'unit' => 'days'],
        ];

        return array_map(function ($d) {
            $pct = $d['target'] > 0 ? min(100, (int) round($d['value'] / $d['target'] * 100)) : 100;
            return $d + ['progress' => $pct, 'earned' => $d['value'] >= $d['target']];
        }, $defs);
    }

    public static function badges(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT b.name, b.slug, b.description, b.icon, b.rarity, ub.created_at AS earned_at
             FROM badges b
             LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.owner_reader_id = :r
             ORDER BY (ub.id IS NULL) ASC, b.rarity DESC, b.name ASC'
        );
        $stmt->execute([':r' => $readerId]);

        return array_map(fn($b) => [
            'name' => $b['name'],
            'slug' => $b['slug'],
            'description' => $b['description'],
            'icon' => $b['icon'],
            'rarity' => $b['rarity'],
            'earned' => $b['earned_at'] !== null,
            'earned_at' => $b['earned_at'],
        ], $stmt->fetchAll());
    }

    public static function summary(int $readerId): array
    {
        $today = self::today($readerId);
        $streak = self::streak($readerId);
        $milestones = self::milestones($readerId);

        $next = null;
        foreach ($milestones as $m) {
            if (!$m['earned']) {
                $next = $m;
                break;
            }
        }

        $earned = array_values(array_filter($milestones, fn($m) => $m['earned']));

        return [
            'today' => $today,
            'streak' => $streak,
            'milestones' => $milestones,
            'next_milestone' => $next,
            'earned_count' => count($earned),
            'goal' => self::goal($readerId),
        ];
    }

    public static function completionCelebration(int $readerId, string $storyUuid): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT s.id, s.title, s.uuid, s.chapter_count FROM stories s WHERE s.uuid = :u LIMIT 1'
        );
        $stmt->execute([':u' => $storyUuid]);
        $story = $stmt->fetch();
        if (!$story) {
            return null;
        }

        $stmt = $db->prepare(
            'SELECT progress_percent, read_time_seconds FROM reading_history WHERE reader_id = :r AND story_id = :s LIMIT 1'
        );
        $stmt->execute([':r' => $readerId, ':s' => (int) $story['id']]);
        $history = $stmt->fetch();
        if (!$history || (int) $history['progress_percent'] < 100) {
            return null;
        }

        $total = $db->prepare('SELECT COUNT(*) FROM reading_history WHERE reader_id = :r AND progress_percent >= 100');
        $total->execute([':r' => $readerId]);

        $streak = self::streak($readerId);

        return [
            'story_uuid' => $story['uuid'],
            'story_title' => $story['title'],
            'chapters' => (int) $story['chapter_count'],
            'minutes' => (int) floor(((int) $history['read_time_seconds']) / 60),
            'books_completed' => (int) $total->fetchColumn(),
            'streak' => $streak['current_streak'],
        ];
    }
}
