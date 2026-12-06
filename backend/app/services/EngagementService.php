<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class EngagementService
{
    /** Toggle follow/unfollow of a writer by a reader. Returns true when now following. */
    public static function toggleFollow(int $readerId, string $writerUuid): ?bool
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM writers WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $writerUuid]);
        $writerId = $stmt->fetchColumn();
        if (!$writerId) {
            return null;
        }

        if ((int) $writerId === 0) {
            return null;
        }

        $existing = $db->prepare(
            'SELECT id FROM follows WHERE follower_reader_id = :rid AND following_writer_id = :wid LIMIT 1'
        );
        $existing->execute([':rid' => $readerId, ':wid' => $writerId]);
        $followId = $existing->fetchColumn();

        $now = date('Y-m-d H:i:s');

        if ($followId) {
            $db->prepare('DELETE FROM follows WHERE id = :id')->execute([':id' => $followId]);
            $db->prepare('UPDATE writers SET followers_count = GREATEST(0, followers_count - 1) WHERE id = :id')
                ->execute([':id' => $writerId]);
            return false;
        }

        $db->prepare(
            "INSERT INTO follows (uuid, follower_reader_id, follower_writer_id, follower_admin_id, following_writer_id, following_reader_id, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, :wid, NULL, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':wid' => $writerId,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $db->prepare('UPDATE writers SET followers_count = followers_count + 1 WHERE id = :id')
            ->execute([':id' => $writerId]);

        $nameStmt = $db->prepare('SELECT username FROM readers WHERE id = :id');
        $nameStmt->execute([':id' => $readerId]);
        $readerName = (string) ($nameStmt->fetchColumn() ?: 'A reader');

        NotificationService::toWriter(
            (int) $writerId,
            NotificationService::FOLLOW,
            $readerName . ' started following you',
            'You have a new follower.',
            '/studio',
            [],
            $readerId
        );

        return true;
    }

    public static function isFollowing(int $readerId, string $writerUuid): bool
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT 1 FROM follows f
             INNER JOIN writers w ON w.id = f.following_writer_id
             WHERE f.follower_reader_id = :rid AND w.uuid = :u LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':u' => $writerUuid]);
        return (bool) $stmt->fetchColumn();
    }

    /** File a report. Returns false when the story does not exist. */
    public static function reportStory(int $readerId, string $storyUuid, string $reason, string $details): bool
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM stories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $storyUuid]);
        $storyId = $stmt->fetchColumn();
        if (!$storyId) {
            return false;
        }

        $dupe = $db->prepare(
            "SELECT id FROM reports WHERE reporter_reader_id = :rid AND target_type = 'story'
             AND target_id = :tid AND status IN ('open', 'investigating') LIMIT 1"
        );
        $dupe->execute([':rid' => $readerId, ':tid' => $storyId]);
        if ($dupe->fetchColumn()) {
            return true;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO reports (uuid, reporter_reader_id, reporter_writer_id, reporter_admin_id,
                target_type, target_id, reason, details, status, handled_by, resolved_at, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, 'story', :tid, :reason, :details, 'open', NULL, NULL, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':tid' => $storyId,
            ':reason' => $reason,
            ':details' => $details,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return true;
    }

    /**
     * Count a view, but only once per reader per story per day. Anonymous or
     * repeated hits are ignored so reading counts cannot be inflated.
     */
    public static function registerStoryView(int $storyId, ?int $readerId): void
    {
        $db = Application::$app->db->pdo;

        if ($readerId === null) {
            return;
        }

        $today = date('Y-m-d 00:00:00');
        $stmt = $db->prepare(
            'SELECT id FROM chapter_views
             WHERE reader_id = :rid AND chapter_id IN (SELECT id FROM chapters WHERE story_id = :sid)
               AND viewed_at >= :today LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId, ':today' => $today]);

        if ($stmt->fetchColumn()) {
            return;
        }

        $chapterStmt = $db->prepare('SELECT id FROM chapters WHERE story_id = :sid ORDER BY chapter_number ASC LIMIT 1');
        $chapterStmt->execute([':sid' => $storyId]);
        $chapterId = $chapterStmt->fetchColumn();

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO chapter_views (uuid, chapter_id, reader_id, writer_id, admin_id, ip, user_agent, duration_seconds, viewed_at, created_at, updated_at)
             VALUES (:uuid, :cid, :rid, NULL, NULL, :ip, NULL, 0, :viewed_at, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':cid' => $chapterId ?: null,
            ':rid' => $readerId,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':viewed_at' => $now,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $db->prepare('UPDATE stories SET views = views + 1 WHERE id = :id')->execute([':id' => $storyId]);
    }

    /** Related stories: same genre first, then highest rated. */
    public static function relatedStories(int $storyId, int $limit = 6): array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            "SELECT s.uuid
             FROM stories s
             WHERE s.status = 'published' AND s.id <> :sid
               AND (
                 s.category_id IN (SELECT category_id FROM story_genre_map WHERE story_id = :sid2)
                 OR EXISTS (
                    SELECT 1 FROM story_genre_map gm
                    WHERE gm.story_id = s.id AND gm.category_id IN (
                        SELECT category_id FROM story_genre_map WHERE story_id = :sid3
                    )
                 )
               )
             ORDER BY s.avg_rating DESC, s.views DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute([':sid' => $storyId, ':sid2' => $storyId, ':sid3' => $storyId]);
        $uuids = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        if ($uuids === []) {
            return [];
        }

        $placeholders = [];
        $bind = [];
        foreach ($uuids as $i => $uuid) {
            $placeholders[] = ':r' . $i;
            $bind[':r' . $i] = $uuid;
        }

        $rows = $db->prepare(
            StoryService::cardSelect() . ' WHERE s.uuid IN (' . implode(', ', $placeholders) . ')'
        );
        $rows->execute($bind);

        return array_map([StoryService::class, 'cardShape'], $rows->fetchAll());
    }

    private static function uuid4(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
