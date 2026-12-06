<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class ProfileService
{
    /** Public writer profile. Never exposes private analytics. */
    public static function writer(string $uuid): ?array
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT * FROM writers WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $w = $stmt->fetch();
        if (!$w) {
            return null;
        }
        if ((string) $w['status'] !== 'active') {
            return null;
        }

        $wid = (int) $w['id'];

        $agg = $db->prepare(
            "SELECT COUNT(*) AS story_count, COALESCE(SUM(views), 0) AS total_views,
                    COALESCE(AVG(NULLIF(avg_rating, 0)), 0) AS avg_rating,
                    COALESCE(SUM(likes), 0) AS total_likes,
                    COALESCE(SUM(chapter_count), 0) AS total_chapters,
                    COALESCE(SUM(word_count), 0) AS total_words
             FROM stories WHERE writer_id = :w AND status = 'published'"
        );
        $agg->execute([':w' => $wid]);
        $stats = $agg->fetch() ?: [];

        $followers = $db->prepare('SELECT COUNT(*) FROM follows WHERE following_writer_id = :w');
        $followers->execute([':w' => $wid]);
        $followersCount = (int) $followers->fetchColumn();

        $stories = $db->prepare(
            StoryService::cardSelect() . "
            WHERE s.writer_id = :w AND s.status = 'published'
            ORDER BY s.trending_score DESC, s.views DESC LIMIT 60"
        );
        $stories->execute([':w' => $wid]);
        $rows = array_map([StoryService::class, 'cardShape'], $stories->fetchAll());

        $reviews = $db->prepare(
            "SELECT r.rating, r.title, r.body, r.created_at, s.uuid AS story_uuid, s.title AS story_title,
                    COALESCE(NULLIF(rd.username, ''), 'Reader') AS reader_name
             FROM reviews r
             INNER JOIN stories s ON s.id = r.story_id
             LEFT JOIN readers rd ON rd.id = r.owner_reader_id
             WHERE s.writer_id = :w
             ORDER BY r.created_at DESC LIMIT 5"
        );
        $reviews->execute([':w' => $wid]);

        $history = self::publicReadingHistory((int) $w['id'], 'writer', 0);

        return [
            'type' => 'writer',
            'uuid' => $w['uuid'],
            'display_name' => $w['display_name'] ?: $w['pen_name'],
            'handle' => $w['pen_name'],
            'avatar' => $w['avatar'],
            'bio' => $w['bio'],
            'website' => $w['website'],
            'social_links' => array_values(array_filter([
                $w['website'] ? ['label' => 'Website', 'url' => $w['website']] : null,
            ])),
            'genre_focus' => $w['genre_focus'],
            'verified' => (bool) $w['verified'],
            'public_profile' => (int) ($w['privacy_public_profile'] ?? 1) === 1,
            'member_since' => $w['created_at'],
            'stats' => [
                'stories_published' => (int) ($stats['story_count'] ?? 0),
                'chapters_published' => (int) ($stats['total_chapters'] ?? 0),
                'words_published' => (int) ($stats['total_words'] ?? 0),
                'followers' => $followersCount,
                'following' => 0,
                'total_reads' => (int) ($stats['total_views'] ?? 0),
                'avg_rating' => round((float) ($stats['avg_rating'] ?? 0), 2),
                'total_likes' => (int) ($stats['total_likes'] ?? 0),
            ],
            'stories' => $rows,
            'reviews' => array_map(fn($r) => [
                'rating' => (int) $r['rating'],
                'title' => $r['title'],
                'body' => $r['body'],
                'created_at' => $r['created_at'],
                'story_uuid' => $r['story_uuid'],
                'story_title' => $r['story_title'],
                'reader_name' => $r['reader_name'],
            ], $reviews->fetchAll()),
            'reading_lists' => [],
            'reading_history' => $history,
        ];
    }

    /** Public reader profile. Reading history only appears when the reader opted in. */
    public static function reader(string $uuid, ?int $viewerId = null): ?array
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT * FROM readers WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $r = $stmt->fetch();
        if (!$r) {
            return null;
        }
        if ((string) $r['status'] !== 'active') {
            return null;
        }

        $rid = (int) $r['id'];
        $isSelf = $viewerId !== null && $viewerId === $rid;
        $publicProfile = (int) ($r['privacy_public_profile'] ?? 1) === 1;
        $showReading = (int) ($r['privacy_show_reading'] ?? 0) === 1;

        if (!$publicProfile && !$isSelf) {
            return null;
        }

        $statsStmt = $db->prepare(
            'SELECT COUNT(*) AS books_read, COALESCE(SUM(read_time_seconds), 0) AS seconds
             FROM reading_history WHERE reader_id = :r'
        );
        $statsStmt->execute([':r' => $rid]);
        $stats = $statsStmt->fetch() ?: [];

        $followers = $db->prepare('SELECT COUNT(*) FROM follows WHERE following_reader_id = :r');
        $followers->execute([':r' => $rid]);

        $following = $db->prepare('SELECT COUNT(*) FROM follows WHERE follower_reader_id = :r');
        $following->execute([':r' => $rid]);

        $badges = $db->prepare(
            'SELECT b.name, b.icon, b.rarity FROM user_badges ub
             INNER JOIN badges b ON b.id = ub.badge_id
             WHERE ub.owner_reader_id = :r ORDER BY ub.created_at DESC LIMIT 12'
        );
        $badges->execute([':r' => $rid]);

        $lists = [];
        if ($showReading || $isSelf) {
            $listStmt = $db->prepare(
                "SELECT c.uuid, c.name, c.description, c.visibility,
                        (SELECT COUNT(*) FROM collection_items i WHERE i.collection_id = c.id) AS item_count
                 FROM collections c WHERE c.owner_reader_id = :r AND c.visibility = 'public'
                 ORDER BY c.name ASC"
            );
            $listStmt->execute([':r' => $rid]);
            $lists = array_map(fn($l) => [
                'uuid' => $l['uuid'],
                'name' => $l['name'],
                'description' => $l['description'],
                'item_count' => (int) $l['item_count'],
            ], $listStmt->fetchAll());
        }

        return [
            'type' => 'reader',
            'uuid' => $r['uuid'],
            'display_name' => $r['username'],
            'handle' => $r['username'],
            'avatar' => $r['avatar'],
            'bio' => $r['bio'],
            'level' => (int) $r['level'],
            'xp' => (int) $r['xp'],
            'streak' => (int) $r['streak'],
            'public_profile' => $publicProfile,
            'shares_reading' => $showReading,
            'member_since' => $r['created_at'],
            'stats' => [
                'books_read' => (int) ($stats['books_read'] ?? 0),
                'reading_seconds' => (int) ($stats['seconds'] ?? 0),
                'followers' => (int) $followers->fetchColumn(),
                'following' => (int) $following->fetchColumn(),
            ],
            'badges' => array_map(fn($b) => [
                'name' => $b['name'],
                'icon' => $b['icon'],
                'rarity' => $b['rarity'],
            ], $badges->fetchAll()),
            'reading_lists' => $lists,
            'reading_history' => self::publicReadingHistory($rid, 'reader', $showReading ? 1 : 0, $isSelf),
        ];
    }

    private static function publicReadingHistory(int $readerId, string $type, int $allowed, bool $isSelf = false): array
    {
        if ($type !== 'reader') {
            return [];
        }
        if ($allowed !== 1 && !$isSelf) {
            return [];
        }

        $stmt = Application::$app->db->pdo->prepare(
            'SELECT s.title, s.uuid, h.progress_percent, h.last_read_at
             FROM reading_history h
             INNER JOIN stories s ON s.id = h.story_id
             WHERE h.reader_id = :r
             ORDER BY h.last_read_at DESC LIMIT 12'
        );
        $stmt->execute([':r' => $readerId]);

        return array_map(fn($h) => [
            'title' => $h['title'],
            'story_uuid' => $h['uuid'],
            'progress' => (int) $h['progress_percent'],
            'last_read_at' => $h['last_read_at'],
        ], $stmt->fetchAll());
    }
}
