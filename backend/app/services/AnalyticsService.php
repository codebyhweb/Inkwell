<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class AnalyticsService
{
    public static function overview(int $writerId, string $range = '30d'): array
    {
        $db = Application::$app->db->pdo;
        $days = self::rangeDays($range);
        $since = date('Y-m-d H:i:s', strtotime('- ' . $days . ' days'));

        $stmt = $db->prepare(
            'SELECT COUNT(*) AS stories,
                    COALESCE(SUM(s.views), 0) AS views,
                    COALESCE(SUM(s.likes), 0) AS likes,
                    COALESCE(SUM(s.chapter_count), 0) AS chapters,
                    COALESCE(AVG(NULLIF(s.avg_rating, 0)), 0) AS avg_rating,
                    COALESCE(SUM(s.rating_count), 0) AS ratings
             FROM stories s WHERE s.writer_id = :w'
        );
        $stmt->execute([':w' => $writerId]);
        $base = $stmt->fetch() ?: [];

        $stmt = $db->prepare("SELECT COUNT(*) FROM stories WHERE writer_id = :w AND status = 'published'");
        $stmt->execute([':w' => $writerId]);
        $published = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(DISTINCT h.reader_id) FROM reading_history h
             INNER JOIN stories s ON s.id = h.story_id WHERE s.writer_id = :w'
        );
        $stmt->execute([':w' => $writerId]);
        $uniqueReaders = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM reading_history h
             INNER JOIN stories s ON s.id = h.story_id
             WHERE s.writer_id = :w AND h.progress_percent >= 100'
        );
        $stmt->execute([':w' => $writerId]);
        $completions = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM comments c INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w AND c.is_moderated = 0'
        );
        $stmt->execute([':w' => $writerId]);
        $comments = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM reviews r INNER JOIN stories s ON s.id = r.story_id WHERE s.writer_id = :w'
        );
        $stmt->execute([':w' => $writerId]);
        $reviews = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM follows f
             INNER JOIN writers w ON w.id = f.following_writer_id
             WHERE f.following_writer_id = :w'
        );
        $stmt->execute([':w' => $writerId]);
        $followers = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM follows f
             INNER JOIN writers w ON w.id = f.following_writer_id
             WHERE f.following_writer_id = :w AND f.created_at >= :since'
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        $newFollowers = (int) $stmt->fetchColumn();

        $totalViews = (int) ($base['views'] ?? 0);
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM chapter_views v
             INNER JOIN chapters c ON c.id = v.chapter_id
             INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w AND v.viewed_at >= :since'
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        $recentViews = (int) $stmt->fetchColumn();

        return [
            'range' => $range,
            'days' => $days,
            'stories' => (int) ($base['stories'] ?? 0),
            'published' => $published,
            'chapters' => (int) ($base['chapters'] ?? 0),
            'views' => $totalViews,
            'views_in_range' => $recentViews,
            'likes' => (int) ($base['likes'] ?? 0),
            'unique_readers' => $uniqueReaders,
            'completions' => $completions,
            'completion_rate' => $uniqueReaders > 0 ? round($completions / $uniqueReaders * 100, 1) : 0.0,
            'comments' => $comments,
            'reviews' => $reviews,
            'ratings' => (int) ($base['ratings'] ?? 0),
            'avg_rating' => round((float) ($base['avg_rating'] ?? 0), 2),
            'followers' => $followers,
            'new_followers' => $newFollowers,
        ];
    }

    public static function chapterReadership(int $writerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT s.uuid AS story_uuid, s.title AS story_title,
                    c.chapter_number, c.title AS chapter_title, c.views, c.word_count,
                    c.comments_count, c.status,
                    (SELECT COUNT(*) FROM reading_history h
                     WHERE h.story_id = s.id AND h.chapter_id = c.id) AS readers
             FROM chapters c
             INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w
             ORDER BY s.title ASC, c.chapter_number ASC'
        );
        $stmt->execute([':w' => $writerId]);

        return array_map(fn($r) => [
            'story_uuid' => $r['story_uuid'],
            'story_title' => $r['story_title'],
            'chapter_number' => (int) $r['chapter_number'],
            'chapter_title' => $r['chapter_title'],
            'views' => (int) $r['views'],
            'readers' => (int) $r['readers'],
            'word_count' => (int) $r['word_count'],
            'comments' => (int) $r['comments_count'],
            'status' => $r['status'],
        ], $stmt->fetchAll());
    }

    public static function progression(int $writerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT s.uuid, s.title, s.chapter_count,
                    COUNT(h.id) AS readers,
                    COALESCE(AVG(h.progress_percent), 0) AS avg_progress,
                    SUM(CASE WHEN h.progress_percent >= 100 THEN 1 ELSE 0 END) AS finished,
                    SUM(CASE WHEN h.progress_percent < 100 THEN 1 ELSE 0 END) AS in_progress
             FROM stories s
             LEFT JOIN reading_history h ON h.story_id = s.id
             WHERE s.writer_id = :w
             GROUP BY s.id, s.uuid, s.title, s.chapter_count
             ORDER BY readers DESC, s.title ASC'
        );
        $stmt->execute([':w' => $writerId]);

        return array_map(function ($r) {
            $readers = (int) $r['readers'];
            $finished = (int) $r['finished'];
            return [
                'uuid' => $r['uuid'],
                'title' => $r['title'],
                'chapters' => (int) $r['chapter_count'],
                'readers' => $readers,
                'avg_progress' => round((float) $r['avg_progress'], 1),
                'finished' => $finished,
                'in_progress' => (int) $r['in_progress'],
                'completion_rate' => $readers > 0 ? round($finished / $readers * 100, 1) : 0.0,
            ];
        }, $stmt->fetchAll());
    }

    public static function trends(int $writerId, string $granularity = 'day', int $points = 14): array
    {
        $format = match ($granularity) {
            'week' => '%x-W%v',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };
        $days = match ($granularity) {
            'week' => $points * 7,
            'month' => $points * 30,
            default => $points,
        };
        $since = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));

        $db = Application::$app->db->pdo;

        $views = [];
        $stmt = $db->prepare(
            "SELECT DATE_FORMAT(v.viewed_at, '$format') AS bucket, COUNT(*) AS total
             FROM chapter_views v
             INNER JOIN chapters c ON c.id = v.chapter_id
             INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w AND v.viewed_at >= :since
             GROUP BY bucket ORDER BY bucket ASC"
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        foreach ($stmt->fetchAll() as $row) {
            $views[$row['bucket']] = (int) $row['total'];
        }

        $comments = [];
        $stmt = $db->prepare(
            "SELECT DATE_FORMAT(c.created_at, '$format') AS bucket, COUNT(*) AS total
             FROM comments c INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w AND c.created_at >= :since
             GROUP BY bucket ORDER BY bucket ASC"
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        foreach ($stmt->fetchAll() as $row) {
            $comments[$row['bucket']] = (int) $row['total'];
        }

        $readers = [];
        $stmt = $db->prepare(
            "SELECT DATE_FORMAT(h.last_read_at, '$format') AS bucket, COUNT(DISTINCT h.reader_id) AS total
             FROM reading_history h INNER JOIN stories s ON s.id = h.story_id
             WHERE s.writer_id = :w AND h.last_read_at >= :since
             GROUP BY bucket ORDER BY bucket ASC"
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        foreach ($stmt->fetchAll() as $row) {
            $readers[$row['bucket']] = (int) $row['total'];
        }

        $buckets = array_values(array_unique(array_merge(array_keys($views), array_keys($comments), array_keys($readers))));
        sort($buckets);

        return array_map(fn($b) => [
            'bucket' => $b,
            'views' => $views[$b] ?? 0,
            'comments' => $comments[$b] ?? 0,
            'readers' => $readers[$b] ?? 0,
        ], $buckets);
    }

    public static function followerGrowth(int $writerId, int $days = 14): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT DATE_FORMAT(f.created_at, '%Y-%m-%d') AS bucket, COUNT(*) AS total
             FROM follows f
             WHERE f.following_writer_id = :w AND f.created_at >= :since
             GROUP BY bucket ORDER BY bucket ASC"
        );
        $stmt->execute([':w' => $writerId, ':since' => $since]);
        return array_map(fn($r) => ['bucket' => $r['bucket'], 'total' => (int) $r['total']], $stmt->fetchAll());
    }

    public static function storyPerformance(int $writerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT s.uuid, s.title, s.status, s.views, s.chapter_count, s.avg_rating, s.rating_count,
                    s.completion_status, s.updated_at,
                    (SELECT COUNT(DISTINCT h.reader_id) FROM reading_history h WHERE h.story_id = s.id) AS unique_readers,
                    (SELECT COUNT(*) FROM comments c WHERE c.story_id = s.id AND c.is_moderated = 0) AS comments,
                    (SELECT COUNT(*) FROM reviews r WHERE r.story_id = s.id) AS reviews,
                    (SELECT COALESCE(AVG(h.progress_percent), 0) FROM reading_history h WHERE h.story_id = s.id) AS avg_progress
             FROM stories s
             WHERE s.writer_id = :w
             ORDER BY s.views DESC, s.title ASC'
        );
        $stmt->execute([':w' => $writerId]);

        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'title' => $r['title'],
            'status' => $r['status'],
            'completion_status' => $r['completion_status'],
            'views' => (int) $r['views'],
            'chapters' => (int) $r['chapter_count'],
            'unique_readers' => (int) $r['unique_readers'],
            'comments' => (int) $r['comments'],
            'reviews' => (int) $r['reviews'],
            'avg_rating' => round((float) $r['avg_rating'], 2),
            'rating_count' => (int) $r['rating_count'],
            'avg_progress' => round((float) $r['avg_progress'], 1),
            'updated_at' => $r['updated_at'],
        ], $stmt->fetchAll());
    }

    public static function recentReviews(int $writerId, int $limit = 8): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT r.rating, r.title, r.body, r.created_at, s.uuid AS story_uuid, s.title AS story_title,
                    COALESCE(NULLIF(rd.username, \'\'), \'Reader\') AS reader_name
             FROM reviews r
             INNER JOIN stories s ON s.id = r.story_id
             LEFT JOIN readers rd ON rd.id = r.owner_reader_id
             WHERE s.writer_id = :w
             ORDER BY r.created_at DESC, r.id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([':w' => $writerId]);

        return array_map(fn($r) => [
            'rating' => (int) $r['rating'],
            'title' => $r['title'],
            'body' => $r['body'],
            'created_at' => $r['created_at'],
            'story_uuid' => $r['story_uuid'],
            'story_title' => $r['story_title'],
            'reader_name' => $r['reader_name'],
        ], $stmt->fetchAll());
    }

    public static function recentComments(int $writerId, int $limit = 8): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT c.body, c.created_at, s.uuid AS story_uuid, s.title AS story_title,
                    COALESCE(NULLIF(rd.username, \'\'), \'Reader\') AS reader_name
             FROM comments c
             INNER JOIN stories s ON s.id = c.story_id
             LEFT JOIN readers rd ON rd.id = c.owner_reader_id
             WHERE s.writer_id = :w AND c.is_moderated = 0
             ORDER BY c.created_at DESC, c.id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([':w' => $writerId]);

        return array_map(fn($r) => [
            'body' => $r['body'],
            'created_at' => $r['created_at'],
            'story_uuid' => $r['story_uuid'],
            'story_title' => $r['story_title'],
            'reader_name' => $r['reader_name'],
        ], $stmt->fetchAll());
    }

    private static function rangeDays(string $range): int
    {
        return match ($range) {
            '7d' => 7,
            '90d' => 90,
            '365d' => 365,
            default => 30,
        };
    }
}
