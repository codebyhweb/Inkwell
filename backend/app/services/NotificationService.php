<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class NotificationService
{
    public const NEW_CHAPTER = 'new_chapter';
    public const FOLLOW = 'follow';
    public const COMMENT = 'comment';
    public const COMMENT_REPLY = 'comment_reply';
    public const STORY_ANNOUNCEMENT = 'story_announcement';
    public const ACCOUNT = 'account';
    public const MODERATION = 'moderation';
    public const BADGE = 'badge_earned';

    public const OPTIONAL = [self::NEW_CHAPTER, self::FOLLOW, self::STORY_ANNOUNCEMENT, self::BADGE];
    public const ALWAYS = [self::ACCOUNT, self::MODERATION, self::COMMENT, self::COMMENT_REPLY];

    private static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    public static function toReader(
        int $readerId,
        string $type,
        string $title,
        string $body = '',
        ?string $url = null,
        array $extra = [],
        ?int $actorWriterId = null
    ): void {
        if (!self::readerWants($readerId, $type)) {
            return;
        }

        $data = array_merge(['title' => $title, 'body' => $body], $extra);
        $now = date('Y-m-d H:i:s');

        Application::$app->db->pdo->prepare(
            "INSERT INTO notifications
                (uuid, recipient_reader_id, recipient_writer_id, recipient_admin_id,
                 actor_reader_id, actor_writer_id, actor_admin_id, type, data, url, is_read, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, NULL, :aw, NULL, :type, :data, :url, 0, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':aw' => $actorWriterId,
            ':type' => $type,
            ':data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':url' => $url,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public static function toWriter(
        int $writerId,
        string $type,
        string $title,
        string $body = '',
        ?string $url = null,
        array $extra = [],
        ?int $actorReaderId = null
    ): void {
        $data = array_merge(['title' => $title, 'body' => $body], $extra);
        $now = date('Y-m-d H:i:s');

        Application::$app->db->pdo->prepare(
            "INSERT INTO notifications
                (uuid, recipient_reader_id, recipient_writer_id, recipient_admin_id,
                 actor_reader_id, actor_writer_id, actor_admin_id, type, data, url, is_read, created_at, updated_at)
             VALUES (:uuid, NULL, :wid, NULL, :ar, NULL, NULL, :type, :data, :url, 0, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':wid' => $writerId,
            ':ar' => $actorReaderId,
            ':type' => $type,
            ':data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':url' => $url,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public static function toAdmin(int $adminId, string $type, string $title, string $body = '', ?string $url = null): void
    {
        $now = date('Y-m-d H:i:s');
        Application::$app->db->pdo->prepare(
            "INSERT INTO notifications
                (uuid, recipient_reader_id, recipient_writer_id, recipient_admin_id,
                 actor_reader_id, actor_writer_id, actor_admin_id, type, data, url, is_read, created_at, updated_at)
             VALUES (:uuid, NULL, NULL, :aid, NULL, NULL, NULL, :type, :data, :url, 0, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':aid' => $adminId,
            ':type' => $type,
            ':data' => json_encode(['title' => $title, 'body' => $body], JSON_UNESCAPED_UNICODE),
            ':url' => $url,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public static function readerWants(int $readerId, string $type): bool
    {
        if (in_array($type, self::ALWAYS, true)) {
            return true;
        }
        if (!in_array($type, self::OPTIONAL, true)) {
            return true;
        }

        $stmt = Application::$app->db->pdo->prepare(
            'SELECT notify_new_chapters, notify_follows, notify_achievements FROM readers WHERE id = :id'
        );
        $stmt->execute([':id' => $readerId]);
        $prefs = $stmt->fetch();
        if (!$prefs) {
            return false;
        }

        return match ($type) {
            self::NEW_CHAPTER => (int) $prefs['notify_new_chapters'] === 1,
            self::FOLLOW => (int) $prefs['notify_follows'] === 1,
            self::BADGE, self::STORY_ANNOUNCEMENT => (int) $prefs['notify_achievements'] === 1,
            default => true,
        };
    }

    public static function followerIds(int $writerId, int $limit = 500): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT follower_reader_id FROM follows
             WHERE following_writer_id = :w AND follower_reader_id IS NOT NULL
             ORDER BY created_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([':w' => $writerId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function notifyFollowersOfChapter(int $writerId, int $storyId, int $chapterNumber, string $storyTitle, string $chapterTitle, string $storyUuid): int
    {
        $sent = 0;
        foreach (self::followerIds($writerId) as $readerId) {
            self::toReader(
                $readerId,
                self::NEW_CHAPTER,
                'New chapter: ' . $chapterTitle,
                $storyTitle . ' — chapter ' . $chapterNumber . ' is live.',
                '/story/' . $storyUuid . '/chapter/' . $chapterNumber,
                ['story_uuid' => $storyUuid, 'chapter_number' => $chapterNumber, 'story_title' => $storyTitle],
                $writerId
            );
            $sent++;
        }
        return $sent;
    }

    public static function storyteller(int $writerId, int $storyId, string $storyTitle, string $storyUuid, string $message): int
    {
        $sent = 0;
        foreach (self::followerIds($writerId) as $readerId) {
            self::toReader(
                $readerId,
                self::STORY_ANNOUNCEMENT,
                'Announcement: ' . $storyTitle,
                $message,
                '/story/' . $storyUuid,
                ['story_uuid' => $storyUuid, 'story_title' => $storyTitle],
                $writerId
            );
            $sent++;
        }
        return $sent;
    }

    public static function unreadCount(int $readerId): int
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE recipient_reader_id = :rid AND is_read = 0'
        );
        $stmt->execute([':rid' => $readerId]);
        return (int) $stmt->fetchColumn();
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::NEW_CHAPTER => 'New chapter',
            self::FOLLOW => 'New follower',
            self::COMMENT => 'New comment',
            self::COMMENT_REPLY => 'Reply',
            self::STORY_ANNOUNCEMENT => 'Announcement',
            self::ACCOUNT => 'Account',
            self::MODERATION => 'Moderation',
            self::BADGE => 'Achievement',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }
}
