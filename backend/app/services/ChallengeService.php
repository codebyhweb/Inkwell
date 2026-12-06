<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class ChallengeService
{
    public static function forReader(int $readerId): array
    {
        $db = Application::$app->db->pdo;

        $rows = $db->query('SELECT * FROM challenges ORDER BY is_featured DESC, ends_at ASC, id ASC')->fetchAll();

        $joined = $db->prepare('SELECT challenge_id, progress, is_completed, completed_at FROM challenge_participants WHERE reader_id = :rid');
        $joined->execute([':rid' => $readerId]);
        $mine = [];
        foreach ($joined->fetchAll() as $j) {
            $mine[(int) $j['challenge_id']] = $j;
        }

        $stats = self::metrics($readerId);

        return array_map(function (array $c) use ($mine, $stats) {
            $id = (int) $c['id'];
            $metric = (string) $c['metric'];
            $target = max(1, (int) $c['target']);
            $current = min($target, (int) ($stats[$metric] ?? 0));
            $participant = $mine[$id] ?? null;
            $joinedRow = $participant !== null;

            return [
                'uuid' => $c['uuid'],
                'title' => $c['title'],
                'description' => $c['description'],
                'metric' => $metric,
                'target' => $target,
                'unit' => $c['unit'],
                'icon' => $c['icon'] ?: 'book',
                'starts_at' => $c['starts_at'],
                'ends_at' => $c['ends_at'],
                'participants_count' => (int) $c['participants_count'] + ($joinedRow ? 1 : 0),
                'is_featured' => (bool) $c['is_featured'],
                'joined' => $joinedRow,
                'progress' => $joinedRow ? $current : 0,
                'percent' => $joinedRow ? (int) round(($current / $target) * 100) : 0,
                'completed' => $joinedRow && $current >= $target,
                'completed_at' => $participant['completed_at'] ?? null,
                'days_left' => self::daysLeft((string) $c['ends_at']),
            ];
        }, $rows);
    }

    public static function join(int $readerId, string $uuid): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM challenges WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $challengeId = $stmt->fetchColumn();
        if (!$challengeId) {
            return null;
        }

        $has = $db->prepare('SELECT id FROM challenge_participants WHERE challenge_id = :cid AND reader_id = :rid LIMIT 1');
        $has->execute([':cid' => $challengeId, ':rid' => $readerId]);
        if (!$has->fetchColumn()) {
            $now = date('Y-m-d H:i:s');
            $db->prepare(
                "INSERT INTO challenge_participants (uuid, challenge_id, reader_id, progress, is_completed, completed_at, created_at, updated_at)
                 VALUES (:uuid, :cid, :rid, 0, 0, NULL, '$now', '$now')"
            )->execute([
                ':uuid' => self::uuid4(),
                ':cid' => $challengeId,
                ':rid' => $readerId,
            ]);
            $db->prepare('UPDATE challenges SET participants_count = participants_count + 1 WHERE id = :id')
                ->execute([':id' => $challengeId]);
        }

        return self::forReader($readerId);
    }

    private static function metrics(int $readerId): array
    {
        $db = Application::$app->db->pdo;

        $books = $db->prepare('SELECT COUNT(*) FROM reading_history WHERE reader_id = :rid AND progress_percent >= 100');
        $books->execute([':rid' => $readerId]);

        $stories = $db->prepare('SELECT COUNT(DISTINCT story_id) FROM reading_history WHERE reader_id = :rid');
        $stories->execute([':rid' => $readerId]);

        $genres = $db->prepare(
            'SELECT COUNT(DISTINCT s.category_id)
             FROM reading_history h
             INNER JOIN stories s ON s.id = h.story_id
             WHERE h.reader_id = :rid'
        );
        $genres->execute([':rid' => $readerId]);

        $seconds = $db->prepare('SELECT COALESCE(SUM(read_time_seconds), 0) FROM reading_history WHERE reader_id = :rid');
        $seconds->execute([':rid' => $readerId]);

        $streak = $db->prepare('SELECT streak FROM readers WHERE id = :rid LIMIT 1');
        $streak->execute([':rid' => $readerId]);

        $chapters = $db->prepare(
            'SELECT COALESCE(SUM(GREATEST(1, CEIL(h.progress_percent / 100 * m.max_chapter))), 0)
             FROM reading_history h
             INNER JOIN (
                 SELECT story_id, MAX(chapter_number) AS max_chapter FROM chapters GROUP BY story_id
             ) m ON m.story_id = h.story_id
             WHERE h.reader_id = :rid'
        );
        $chapters->execute([':rid' => $readerId]);

        return [
            'books_completed' => (int) $books->fetchColumn(),
            'chapters_read' => (int) $chapters->fetchColumn(),
            'genres_read' => (int) $genres->fetchColumn(),
            'reading_minutes' => (int) floor(((int) $seconds->fetchColumn()) / 60),
            'streak_days' => (int) $streak->fetchColumn(),
        ];
    }

    private static function daysLeft(string $endsAt): int
    {
        $end = strtotime($endsAt);
        if (!$end) {
            return 0;
        }
        return max(0, (int) ceil(($end - time()) / 86400));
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
