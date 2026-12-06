<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class ModerationService
{
    public const POLICY_DIRECT = 'direct';
    public const POLICY_REVIEW = 'review';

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

    public static function publicationPolicy(): string
    {
        $policy = self::setting('publication_policy', self::POLICY_DIRECT);
        if ($policy !== self::POLICY_DIRECT && $policy !== self::POLICY_REVIEW) {
            $policy = self::setting('content_review_required', '0') === '1' ? self::POLICY_REVIEW : self::POLICY_DIRECT;
        }
        return $policy === self::POLICY_REVIEW ? self::POLICY_REVIEW : self::POLICY_DIRECT;
    }

    public static function requiresReview(): bool
    {
        return self::publicationPolicy() === self::POLICY_REVIEW;
    }

    private static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    public static function record(
        string $targetType,
        int $targetId,
        string $decision,
        string $reason,
        ?int $adminId = null,
        ?string $actionTaken = null,
        ?string $targetLabel = null,
        ?int $reportId = null
    ): void {
        $now = date('Y-m-d H:i:s');
        Application::$app->db->pdo->prepare(
            'INSERT INTO moderation_records
                (uuid, admin_id, report_id, target_type, target_id, target_label, decision, reason, action_taken, created_at, updated_at)
             VALUES (:uuid, :aid, :rid, :tt, :tid, :label, :decision, :reason, :action, :c1, :c2)'
        )->execute([
            ':uuid' => self::uuid4(),
            ':aid' => $adminId,
            ':rid' => $reportId,
            ':tt' => $targetType,
            ':tid' => $targetId,
            ':label' => $targetLabel,
            ':decision' => $decision,
            ':reason' => $reason === '' ? null : $reason,
            ':action' => $actionTaken,
            ':c1' => $now,
            ':c2' => $now,
        ]);
    }

    public static function storyByUuid(string $uuid): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT s.*, w.pen_name, w.uuid AS writer_uuid
             FROM stories s LEFT JOIN writers w ON w.id = s.writer_id
             WHERE s.uuid = :u LIMIT 1'
        );
        $stmt->execute([':u' => $uuid]);
        return $stmt->fetch() ?: null;
    }

    public static function chapterByUuid(string $uuid): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT c.*, s.uuid AS story_uuid, s.title AS story_title
             FROM chapters c INNER JOIN stories s ON s.id = c.story_id
             WHERE c.uuid = :u LIMIT 1'
        );
        $stmt->execute([':u' => $uuid]);
        return $stmt->fetch() ?: null;
    }

    public static function moderateStory(string $uuid, string $decision, string $reason, int $adminId): ?array
    {
        $story = self::storyByUuid($uuid);
        if (!$story) {
            return null;
        }

        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');
        $status = $decision === 'approve' ? 'approved' : 'pending';
        $publish = $decision === 'approve';

        $pdo->prepare(
            'UPDATE stories SET moderation_status = :ms, moderated_at = :now, updated_at = :now2
                ' . ($publish ? ", status = 'published', visibility = 'published', published_at = COALESCE(published_at, :now3)" : '') . '
             WHERE id = :id'
        )->execute(array_filter([
            ':ms' => $status,
            ':now' => $now,
            ':now2' => $now,
            ':now3' => $publish ? $now : null,
            ':id' => (int) $story['id'],
        ], fn($v) => $v !== null));

        self::record('story', (int) $story['id'], $decision, $reason, $adminId, $decision === 'approve' ? 'publish' : 'hold', (string) $story['title']);

        return ['id' => (int) $story['id']];
    }

    public static function removeStory(string $uuid, string $reason, int $adminId, ?string $reportUuid = null): ?array
    {
        $story = self::storyByUuid($uuid);
        if (!$story) {
            return null;
        }

        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $pdo->prepare(
            'UPDATE stories SET moderation_status = :ms, removed_reason = :reason, moderated_at = :now,
                    status = :st, updated_at = :now2 WHERE id = :id'
        )->execute([
            ':ms' => 'removed',
            ':reason' => $reason,
            ':now' => $now,
            ':st' => 'draft',
            ':now2' => $now,
            ':id' => (int) $story['id'],
        ]);

        $reportId = null;
        if ($reportUuid !== null && $reportUuid !== '') {
            $find = $pdo->prepare('SELECT id FROM reports WHERE uuid = :u LIMIT 1');
            $find->execute([':u' => $reportUuid]);
            $reportId = (int) $find->fetchColumn() ?: null;
        }

        self::record('story', (int) $story['id'], 'remove', $reason, $adminId, 'content_removed', (string) $story['title'], $reportId);

        if ($reportId !== null) {
            $pdo->prepare(
                "UPDATE reports SET status = 'resolved', decision = 'action_taken', resolution_notes = :notes,
                        handled_by = :aid, handled_at = :now, resolved_at = :now2, updated_at = :now3 WHERE id = :id"
            )->execute([
                ':notes' => $reason,
                ':aid' => $adminId,
                ':now' => $now,
                ':now2' => $now,
                ':now3' => $now,
                ':id' => $reportId,
            ]);
        }

        return ['id' => (int) $story['id']];
    }

    public static function restoreStory(string $uuid, int $adminId): ?array
    {
        $story = self::storyByUuid($uuid);
        if (!$story) {
            return null;
        }

        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $pdo->prepare(
            "UPDATE stories SET moderation_status = 'approved', removed_reason = NULL, moderated_at = :now, updated_at = :now2 WHERE id = :id"
        )->execute([':now' => $now, ':now2' => $now, ':id' => (int) $story['id']]);

        self::record('story', (int) $story['id'], 'restore', 'Restored by administrator', $adminId, 'content_restored', (string) $story['title']);

        return ['id' => (int) $story['id']];
    }

    public static function removeChapter(string $chapterUuid, string $reason, int $adminId): ?int
    {
        $chapter = self::chapterByUuid($chapterUuid);
        if (!$chapter) {
            return null;
        }

        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $pdo->prepare(
            "UPDATE chapters SET moderation_status = 'removed', removed_reason = :reason, status = 'draft', updated_at = :now WHERE id = :id"
        )->execute([':reason' => $reason, ':now' => $now, ':id' => (int) $chapter['id']]);

        self::record('chapter', (int) $chapter['id'], 'remove', $reason, $adminId, 'chapter_removed', (string) $chapter['title']);

        return (int) $chapter['id'];
    }

    public static function moderateComment(string $uuid, string $adminId, string $reason, string $action): ?int
    {
        $pdo = Application::$app->db->pdo;
        $find = $pdo->prepare('SELECT id, body FROM comments WHERE uuid = :u LIMIT 1');
        $find->execute([':u' => $uuid]);
        $row = $find->fetch();
        if (!$row) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $hide = $action === 'remove';
        $pdo->prepare('UPDATE comments SET is_moderated = :m, removed_reason = :r, updated_at = :u WHERE id = :id')
            ->execute([':m' => $hide ? 1 : 0, ':r' => $hide ? $reason : null, ':u' => $now, ':id' => (int) $row['id']]);

        self::record('comment', (int) $row['id'], $action, $reason, (int) $adminId, $hide ? 'comment_removed' : 'comment_restored', mb_substr((string) $row['body'], 0, 80));

        return (int) $row['id'];
    }

    public static function moderateReview(string $uuid, string $adminId, string $reason, string $action): ?int
    {
        $pdo = Application::$app->db->pdo;
        $find = $pdo->prepare('SELECT id, body FROM reviews WHERE uuid = :u LIMIT 1');
        $find->execute([':u' => $uuid]);
        $row = $find->fetch();
        if (!$row) {
            return null;
        }

        $hide = $action === 'remove';
        $pdo->prepare('UPDATE reviews SET is_moderated = :m, updated_at = :u WHERE id = :id')
            ->execute([':m' => $hide ? 1 : 0, ':u' => date('Y-m-d H:i:s'), ':id' => (int) $row['id']]);

        self::record('review', (int) $row['id'], $action, $reason, (int) $adminId, $hide ? 'review_removed' : 'review_restored', mb_substr((string) $row['body'], 0, 80));

        return (int) $row['id'];
    }

    public static function warn(string $targetType, int $targetId, string $reason, int $adminId, string $label = ''): void
    {
        $column = $targetType === 'writer' ? 'writers' : 'readers';
        $pdo = Application::$app->db->pdo;

        $pdo->prepare("UPDATE $column SET warning_count = warning_count + 1, updated_at = :u WHERE id = :id")
            ->execute([':u' => date('Y-m-d H:i:s'), ':id' => $targetId]);

        self::record($targetType, $targetId, 'warning', $reason, $adminId, 'warning_issued', $label);
    }

    public static function applyReportDecision(string $reportUuid, string $decision, string $notes, int $adminId, string $actionTaken = ''): ?array
    {
        $pdo = Application::$app->db->pdo;
        $find = $pdo->prepare('SELECT * FROM reports WHERE uuid = :u LIMIT 1');
        $find->execute([':u' => $reportUuid]);
        $report = $find->fetch();
        if (!$report) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $map = [
            'under_review' => ['status' => 'investigating', 'resolved' => null],
            'action_taken' => ['status' => 'resolved', 'resolved' => $now],
            'dismissed' => ['status' => 'dismissed', 'resolved' => $now],
            'open' => ['status' => 'open', 'resolved' => null],
        ];

        if (!isset($map[$decision])) {
            return null;
        }

        $target = $map[$decision];

        $pdo->prepare(
            'UPDATE reports SET status = :s, decision = :d, resolution_notes = :n, handled_by = :aid,
                    handled_at = :now, resolved_at = :r, updated_at = :now2 WHERE id = :id'
        )->execute([
            ':s' => $target['status'],
            ':d' => $decision,
            ':n' => $notes === '' ? null : $notes,
            ':aid' => $adminId,
            ':now' => $now,
            ':r' => $target['resolved'],
            ':now2' => $now,
            ':id' => (int) $report['id'],
        ]);

        self::record(
            (string) $report['target_type'],
            (int) ($report['target_id'] ?? 0),
            $decision,
            $notes,
            $adminId,
            $actionTaken === '' ? null : $actionTaken,
            (string) ($report['target_type'] . ' #' . $report['target_id']),
            (int) $report['id']
        );

        return ['id' => (int) $report['id'], 'target_type' => $report['target_type'], 'target_id' => (int) $report['target_id']];
    }
}
