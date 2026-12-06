<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class AccountService
{
    public static function actorTable(string $type): ?string
    {
        return match ($type) {
            'reader' => 'readers',
            'writer' => 'writers',
            default => null,
        };
    }

    public static function issueVerification(int $id, string $type): string
    {
        $token = bin2hex(random_bytes(24));
        self::update($id, $type, ['verification_token' => $token]);
        return $token;
    }

    public static function verify(string $token): ?array
    {
        $db = Application::$app->db->pdo;

        foreach (['readers' => 'reader', 'writers' => 'writer'] as $table => $type) {
            $stmt = $db->prepare("SELECT id FROM $table WHERE verification_token = :t LIMIT 1");
            $stmt->execute([':t' => $token]);
            $id = $stmt->fetchColumn();

            if ($id) {
                $db->prepare("UPDATE $table SET email_verified_at = :now, verification_token = NULL, updated_at = :now2 WHERE id = :id")
                    ->execute([':now' => date('Y-m-d H:i:s'), ':now2' => date('Y-m-d H:i:s'), ':id' => $id]);

                return ['id' => (int) $id, 'type' => $type];
            }
        }

        return null;
    }

    public static function displayName(string $email): string
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT username FROM readers WHERE email = :e LIMIT 1');
        $stmt->execute([':e' => $email]);
        $name = $stmt->fetchColumn();
        if ($name) {
            return (string) $name;
        }

        $stmt = $db->prepare('SELECT pen_name FROM writers WHERE email = :e LIMIT 1');
        $stmt->execute([':e' => $email]);
        $name = $stmt->fetchColumn();

        return $name ? (string) $name : 'there';
    }

    public static function requestReset(string $email): ?string
    {
        $db = Application::$app->db->pdo;

        foreach (['readers' => 'reader', 'writers' => 'writer'] as $table => $type) {
            $stmt = $db->prepare("SELECT id FROM $table WHERE email = :e LIMIT 1");
            $stmt->execute([':e' => $email]);
            $id = $stmt->fetchColumn();

            if ($id) {
                $token = bin2hex(random_bytes(24));
                $db->prepare("UPDATE $table SET reset_token = :t, reset_expires_at = :exp, updated_at = :now WHERE id = :id")
                    ->execute([
                        ':t' => $token,
                        ':exp' => date('Y-m-d H:i:s', time() + 3600),
                        ':now' => date('Y-m-d H:i:s'),
                        ':id' => $id,
                    ]);

                return $token;
            }
        }

        return null;
    }

    public static function resetPassword(string $token, string $password): ?array
    {
        $db = Application::$app->db->pdo;

        foreach (['readers' => 'reader', 'writers' => 'writer'] as $table => $type) {
            $stmt = $db->prepare("SELECT id, reset_expires_at FROM $table WHERE reset_token = :t LIMIT 1");
            $stmt->execute([':t' => $token]);
            $row = $stmt->fetch();

            if (!$row) {
                continue;
            }

            if (!$row['reset_expires_at'] || strtotime((string) $row['reset_expires_at']) < time()) {
                return ['error' => 'This reset link has expired'];
            }

            $db->prepare("UPDATE $table SET password = :p, reset_token = NULL, reset_expires_at = NULL,
                          api_token = NULL, token_expires_at = NULL, updated_at = :now WHERE id = :id")
                ->execute([
                    ':p' => password_hash($password, PASSWORD_DEFAULT),
                    ':now' => date('Y-m-d H:i:s'),
                    ':id' => $row['id'],
                ]);

            return ['id' => (int) $row['id'], 'type' => $type];
        }

        return null;
    }

    public static function settings(int $id, string $type): array
    {
        $table = self::actorTable($type);
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT notify_new_chapters, notify_follows, notify_achievements,
                    privacy_public_profile, privacy_show_reading, email_verified_at, deletion_requested_at
             FROM $table WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return [];
        }

        return [
            'notify_new_chapters' => (bool) $row['notify_new_chapters'],
            'notify_follows' => (bool) $row['notify_follows'],
            'notify_achievements' => (bool) $row['notify_achievements'],
            'privacy_public_profile' => (bool) $row['privacy_public_profile'],
            'privacy_show_reading' => (bool) $row['privacy_show_reading'],
            'email_verified' => $row['email_verified_at'] !== null,
            'deletion_requested_at' => $row['deletion_requested_at'],
        ];
    }

    public static function saveSettings(int $id, string $type, array $input): array
    {
        $allowed = ['notify_new_chapters', 'notify_follows', 'notify_achievements', 'privacy_public_profile', 'privacy_show_reading'];
        $updates = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $input)) {
                $updates[$key] = $input[$key] ? 1 : 0;
            }
        }

        if ($updates !== []) {
            self::update($id, $type, $updates);
        }

        return self::settings($id, $type);
    }

    public static function readerPrefs(int $id, string $type): array
    {
        $defaults = [
            'theme' => 'light',
            'font' => 'Lora',
            'font_size' => 19,
            'line_height' => 1.9,
            'margin' => 'comfortable',
            'distraction_free' => false,
        ];

        if ($type !== 'reader') {
            return $defaults;
        }

        $stmt = Application::$app->db->pdo->prepare('SELECT reader_prefs FROM readers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $raw = $stmt->fetchColumn();

        if (!$raw) {
            return $defaults;
        }

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    public static function saveReaderPrefs(int $id, string $type, array $input): array
    {
        if ($type !== 'reader') {
            return self::readerPrefs($id, $type);
        }

        $current = self::readerPrefs($id, $type);
        $allowed = ['theme', 'font', 'font_size', 'line_height', 'margin', 'distraction_free'];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $input)) {
                $current[$key] = $input[$key];
            }
        }

        $current['font_size'] = max(14, min(30, (int) $current['font_size']));
        $current['line_height'] = max(1.3, min(2.4, (float) $current['line_height']));
        if (!in_array($current['theme'], ['light', 'sepia', 'dark'], true)) {
            $current['theme'] = 'light';
        }
        if (!in_array($current['margin'], ['compact', 'comfortable', 'wide'], true)) {
            $current['margin'] = 'comfortable';
        }

        Application::$app->db->pdo->prepare('UPDATE readers SET reader_prefs = :p, updated_at = :now WHERE id = :id')
            ->execute([
                ':p' => json_encode($current),
                ':now' => date('Y-m-d H:i:s'),
                ':id' => $id,
            ]);

        return $current;
    }

    public static function deactivate(int $id, string $type): void
    {        self::update($id, $type, ['status' => 'deactivated', 'api_token' => null, 'token_expires_at' => null]);
    }

    public static function requestDeletion(int $id, string $type): void
    {
        self::update($id, $type, [
            'deletion_requested_at' => date('Y-m-d H:i:s'),
            'status' => 'pending_deletion',
            'api_token' => null,
            'token_expires_at' => null,
        ]);
    }

    public static function changePassword(int $id, string $type, string $current, string $next): bool
    {
        $table = self::actorTable($type);
        $stmt = Application::$app->db->pdo->prepare("SELECT password FROM $table WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, (string) $hash)) {
            return false;
        }

        self::update($id, $type, ['password' => password_hash($next, PASSWORD_DEFAULT)]);
        return true;
    }

    public static function block(int $blockerId, string $targetType, int $targetId): bool
    {
        $db = Application::$app->db->pdo;

        $targetTable = $targetType === 'writer' ? 'writers' : 'readers';
        $exists = $db->prepare("SELECT id FROM $targetTable WHERE id = :id LIMIT 1");
        $exists->execute([':id' => $targetId]);
        if (!$exists->fetchColumn()) {
            return false;
        }

        $col = $targetType === 'writer' ? 'blocked_writer_id' : 'blocked_reader_id';
        $other = $targetType === 'writer' ? 'blocked_reader_id' : 'blocked_writer_id';

        $stmt = $db->prepare("SELECT id FROM blocked_users WHERE blocker_id = :b AND $col = :t LIMIT 1");
        $stmt->execute([':b' => $blockerId, ':t' => $targetId]);
        if ($stmt->fetchColumn()) {
            return true;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO blocked_users (uuid, blocker_id, $col, $other, created_at, updated_at)
             VALUES (:uuid, :b, :t, NULL, :created_at, :updated_at)"
        )->execute([
            ':uuid' => sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            ),
            ':b' => $blockerId,
            ':t' => $targetId,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return true;
    }

    public static function unblock(int $blockerId, string $targetType, int $targetId): void
    {
        $col = $targetType === 'writer' ? 'blocked_writer_id' : 'blocked_reader_id';
        Application::$app->db->pdo
            ->prepare("DELETE FROM blocked_users WHERE blocker_id = :b AND $col = :t")
            ->execute([':b' => $blockerId, ':t' => $targetId]);
    }

    public static function blockedList(int $blockerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT bu.uuid, bu.blocked_reader_id, bu.blocked_writer_id,
                    COALESCE(rd.username, wr.pen_name) AS name,
                    COALESCE(rd.avatar, wr.avatar) AS avatar,
                    CASE WHEN bu.blocked_writer_id IS NOT NULL THEN 'writer' ELSE 'reader' END AS type
             FROM blocked_users bu
             LEFT JOIN readers rd ON rd.id = bu.blocked_reader_id
             LEFT JOIN writers wr ON wr.id = bu.blocked_writer_id
             WHERE bu.blocker_id = :b
             ORDER BY bu.id DESC"
        );
        $stmt->execute([':b' => $blockerId]);

        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'name' => $r['name'] ?? 'Unknown',
            'avatar' => $r['avatar'],
            'type' => $r['type'],
            'target_id' => (int) ($r['blocked_writer_id'] ?? $r['blocked_reader_id']),
        ], $stmt->fetchAll());
    }

    public static function isBlocked(int $blockerId, int $targetId, string $targetType): bool
    {
        $col = $targetType === 'writer' ? 'blocked_writer_id' : 'blocked_reader_id';
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT id FROM blocked_users WHERE blocker_id = :b AND $col = :t LIMIT 1"
        );
        $stmt->execute([':b' => $blockerId, ':t' => $targetId]);
        return (bool) $stmt->fetchColumn();
    }

    private static function update(int $id, string $type, array $values): void
    {
        $table = self::actorTable($type);
        if (!$table || $values === []) {
            return;
        }

        $sets = [];
        $params = [':id' => $id, ':updated_at' => date('Y-m-d H:i:s')];

        foreach ($values as $col => $value) {
            $sets[] = "`$col` = :$col";
            $params[":$col"] = $value;
        }

        $sets[] = 'updated_at = :updated_at';

        Application::$app->db->pdo
            ->prepare("UPDATE $table SET " . implode(', ', $sets) . ' WHERE id = :id')
            ->execute($params);
    }
}
