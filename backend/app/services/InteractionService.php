<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class InteractionService
{
    private static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    public static function setting(string $key, string $default = ''): string
    {
        try {
            $stmt = Application::$app->db->pdo->prepare('SELECT value FROM settings WHERE setting_key = :k LIMIT 1');
            $stmt->execute([':k' => $key]);
            $value = $stmt->fetchColumn();
            return $value === false || $value === null ? $default : (string) $value;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function eligibilityRule(): array
    {
        return [
            'require_reading' => self::setting('review_require_reading', '0') === '1',
            'min_progress' => (int) self::setting('review_min_progress', '20'),
            'min_chapters' => (int) self::setting('review_min_chapters', '1'),
            'allow_self_review' => self::setting('review_allow_self', '0') === '1',
        ];
    }

    /** Returns null when allowed, or a human-readable reason when not. */
    public static function ratingBlocker(int $readerId, int $storyId): ?string
    {
        $rule = self::eligibilityRule();
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT writer_id FROM stories WHERE id = :sid');
        $stmt->execute([':sid' => $storyId]);
        $writerId = (int) $stmt->fetchColumn();

        if (!$rule['allow_self_review']) {
            $self = $db->prepare('SELECT 1 FROM writers WHERE id = :wid AND email = (SELECT email FROM readers WHERE id = :rid) LIMIT 1');
            $self->execute([':wid' => $writerId, ':rid' => $readerId]);
            if ($self->fetchColumn()) {
                return 'You cannot review a story you publish yourself.';
            }
        }

        $stmt = $db->prepare('SELECT progress_percent, chapter_id FROM reading_history WHERE reader_id = :r AND story_id = :s LIMIT 1');
        $stmt->execute([':r' => $readerId, ':s' => $storyId]);
        $history = $stmt->fetch();

        if ($rule['require_reading']) {
            if (!$history) {
                return 'Read a little of this story before rating it.';
            }
            if ((int) $history['progress_percent'] < $rule['min_progress']) {
                return 'Read at least ' . $rule['min_progress'] . '% of this story before rating it.';
            }
        }

        if ($rule['min_chapters'] > 0) {
            $stmt = $db->prepare('SELECT COUNT(*) FROM reading_history WHERE reader_id = :r AND story_id = :s');
            $stmt->execute([':r' => $readerId, ':s' => $storyId]);
            if (!$history && !$stmt->fetchColumn()) {
                return 'Open this story at least once before rating it.';
            }
        }

        return null;
    }

    public static function storyCommentThreads(int $storyId, ?int $readerId = null): array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            "SELECT c.id, c.uuid, c.body, c.likes, c.is_pinned, c.created_at, c.updated_at, c.chapter_id, c.owner_reader_id,
                    rd.username AS reader_name, rd.avatar AS reader_avatar
             FROM comments c
             LEFT JOIN readers rd ON rd.id = c.owner_reader_id
             WHERE c.story_id = :sid AND c.is_moderated = 0
             ORDER BY c.is_pinned DESC, c.created_at DESC"
        );
        $stmt->execute([':sid' => $storyId]);
        $rows = $stmt->fetchAll();

        if ($rows === []) {
            return [];
        }

        $ids = array_map(fn($r) => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $replyStmt = $db->prepare(
            "SELECT r.id, r.uuid, r.body, r.likes, r.created_at, r.updated_at, r.comment_id, r.owner_reader_id,
                    rd.username AS reader_name, rd.avatar AS reader_avatar
             FROM comment_replies r
             LEFT JOIN readers rd ON rd.id = r.owner_reader_id
             WHERE r.comment_id IN ($placeholders) AND r.is_moderated = 0
             ORDER BY r.created_at ASC"
        );
        $replyStmt->execute($ids);
        $replies = [];
        foreach ($replyStmt->fetchAll() as $r) {
            $replies[(int) $r['comment_id']][] = [
                'id' => (int) $r['id'],
                'uuid' => $r['uuid'],
                'body' => $r['body'],
                'likes' => (int) $r['likes'],
                'created_at' => $r['created_at'],
                'reader_name' => $r['reader_name'] ?? 'Reader',
                'reader_avatar' => $r['reader_avatar'],
                'mine' => $readerId !== null && (int) $r['owner_reader_id'] === $readerId,
            ];
        }

        $reactionMap = self::reactionMap($readerId, $ids);

        return array_map(function ($r) use ($replies, $reactionMap, $readerId) {
            $id = (int) $r['id'];
            return [
                'id' => $id,
                'uuid' => $r['uuid'],
                'body' => $r['body'],
                'likes' => (int) $r['likes'],
                'is_pinned' => (bool) $r['is_pinned'],
                'chapter_id' => $r['chapter_id'] === null ? null : (int) $r['chapter_id'],
                'reader_name' => $r['reader_name'] ?? 'Reader',
                'reader_avatar' => $r['reader_avatar'],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at'],
                'mine' => $readerId !== null && (int) $r['owner_reader_id'] === $readerId,
                'my_reaction' => $reactionMap[$id] ?? null,
                'replies' => $replies[$id] ?? [],
            ];
        }, $rows);
    }

    private static function reactionMap(?int $readerId, array $commentIds): array
    {
        if ($readerId === null || $commentIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT target_id, reaction FROM reactions
             WHERE owner_reader_id = ? AND target_type = 'comment' AND target_id IN ($placeholders)"
        );
        $stmt->execute(array_merge([$readerId], $commentIds));
        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(int) $r['target_id']] = $r['reaction'];
        }
        return $map;
    }

    public static function addReply(int $readerId, int $commentId, string $body): ?string
    {
        $db = Application::$app->db->pdo;
        $body = trim($body);
        if ($body === '') {
            return 'Write something before replying.';
        }
        if (mb_strlen($body) > 2000) {
            return 'Replies are limited to 2000 characters.';
        }

        $parent = StoryService::commentAuthor($commentId);
        if (!$parent) {
            return 'That comment no longer exists.';
        }

        $recent = self::rateCheck($readerId, 'reply', 20, 10);
        if ($recent !== null) {
            return $recent;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO comment_replies (uuid, owner_reader_id, comment_id, parent_id, body, likes, is_moderated, created_at, updated_at)
             VALUES (:uuid, :rid, :cid, NULL, :body, 0, 0, '$now', '$now')"
        )->execute([':uuid' => self::uuid4(), ':rid' => $readerId, ':cid' => $commentId, ':body' => $body]);

        $nameStmt = $db->prepare('SELECT username FROM readers WHERE id = :id');
        $nameStmt->execute([':id' => $readerId]);
        $readerName = (string) ($nameStmt->fetchColumn() ?: 'A reader');

        $parentAuthor = (int) ($parent['owner_reader_id'] ?? 0);
        if ($parentAuthor > 0 && $parentAuthor !== $readerId) {
            NotificationService::toReader(
                $parentAuthor,
                NotificationService::COMMENT_REPLY,
                $readerName . ' replied to your comment',
                mb_substr($body, 0, 180),
                '/story/' . $parent['story_uuid']
            );
        }

        NotificationService::toWriter(
            (int) $parent['writer_id'],
            NotificationService::COMMENT_REPLY,
            $readerName . ' replied on ' . $parent['story_title'],
            mb_substr($body, 0, 180),
            '/studio/stories/' . $parent['story_uuid'],
            ['story_uuid' => $parent['story_uuid']],
            $readerId
        );

        return null;
    }

    public static function toggleReaction(int $readerId, string $targetType, int $targetId, string $reaction = 'like'): string
    {
        $db = Application::$app->db->pdo;
        $allowed = ['like', 'love', 'insightful'];
        $reaction = in_array($reaction, $allowed, true) ? $reaction : 'like';

        $stmt = $db->prepare(
            "SELECT id, reaction FROM reactions WHERE owner_reader_id = :rid AND target_type = :tt AND target_id = :tid LIMIT 1"
        );
        $stmt->execute([':rid' => $readerId, ':tt' => $targetType, ':tid' => $targetId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare('DELETE FROM reactions WHERE id = :id')->execute([':id' => $existing['id']]);
            return '';
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO reactions (uuid, owner_reader_id, target_type, target_id, reaction, created_at, updated_at)
             VALUES (:uuid, :rid, :tt, :tid, :reaction, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':tt' => $targetType,
            ':tid' => $targetId,
            ':reaction' => $reaction,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return $reaction;
    }

    public static function reactionCount(string $targetType, int $targetId): int
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT COUNT(*) FROM reactions WHERE target_type = :tt AND target_id = :tid'
        );
        $stmt->execute([':tt' => $targetType, ':tid' => $targetId]);
        return (int) $stmt->fetchColumn();
    }

    public static function editComment(int $readerId, string $uuid, string $body): ?string
    {
        $db = Application::$app->db->pdo;
        $body = trim($body);
        if ($body === '') {
            return 'A comment cannot be empty.';
        }
        if (mb_strlen($body) > 2000) {
            return 'Comments are limited to 2000 characters.';
        }

        $stmt = $db->prepare('SELECT id, owner_reader_id FROM comments WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();
        if (!$row) {
            return 'Comment not found.';
        }
        if ((int) $row['owner_reader_id'] !== $readerId) {
            return 'You can only edit your own comments.';
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare('UPDATE comments SET body = :b, updated_at = :u WHERE id = :id')
            ->execute([':b' => $body, ':u' => $now, ':id' => (int) $row['id']]);
        return null;
    }

    public static function deleteComment(int $readerId, string $uuid): ?string
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT id, owner_reader_id FROM comments WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();
        if (!$row) {
            return 'Comment not found.';
        }
        if ((int) $row['owner_reader_id'] !== $readerId) {
            return 'You can only delete your own comments.';
        }

        $db->prepare('DELETE FROM comment_replies WHERE comment_id = :id')->execute([':id' => (int) $row['id']]);
        $db->prepare('DELETE FROM comments WHERE id = :id')->execute([':id' => (int) $row['id']]);
        return null;
    }

    public static function deleteReply(int $readerId, string $uuid): ?string
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT id, owner_reader_id FROM comment_replies WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();
        if (!$row) {
            return 'Reply not found.';
        }
        if ((int) $row['owner_reader_id'] !== $readerId) {
            return 'You can only delete your own replies.';
        }
        $db->prepare('DELETE FROM comment_replies WHERE id = :id')->execute([':id' => (int) $row['id']]);
        return null;
    }

    private static function rateCheck(int $readerId, string $bucket, int $max, int $minutes): ?string
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . $minutes . ' minutes'));
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT COUNT(*) FROM comment_replies WHERE owner_reader_id = :rid AND created_at >= :since'
        );
        $stmt->execute([':rid' => $readerId, ':since' => $since]);
        if ((int) $stmt->fetchColumn() >= $max) {
            return 'You are replying too quickly. Please wait a few minutes.';
        }
        return null;
    }

    public static function spikeGuard(int $readerId, int $storyId): bool
    {
        $since = date('Y-m-d H:i:s', strtotime('-1 hour'));
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT COUNT(*) FROM comments WHERE owner_reader_id = :rid AND story_id = :sid AND created_at >= :since'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId, ':since' => $since]);
        return (int) $stmt->fetchColumn() >= 10;
    }
}
