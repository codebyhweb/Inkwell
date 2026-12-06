<?php

declare(strict_types=1);

use core\Application;

class m0021_seed_admin_data
{
    private const SETTINGS = [
        ['site_name', 'Inkwell', 'general', 'string', 1],
        ['site_tagline', 'Every Story Begins Here', 'general', 'string', 1],
        ['support_email', 'support@inkwell.test', 'general', 'string', 1],
        ['content_review_required', '1', 'moderation', 'bool', 0],
        ['auto_approve_writers', '0', 'moderation', 'bool', 0],
        ['max_chapters_free', '10', 'content', 'int', 0],
        ['enable_book_clubs', '1', 'features', 'bool', 1],
        ['enable_challenges', '1', 'features', 'bool', 1],
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        foreach (self::SETTINGS as [$key, $value, $group, $type, $public]) {
            $exists = $db->prepare('SELECT id FROM settings WHERE setting_key = :k LIMIT 1');
            $exists->execute([':k' => $key]);
            if ($exists->fetchColumn()) {
                continue;
            }
            $db->prepare(
                "INSERT INTO settings (uuid, setting_key, value, setting_group, type, is_public, created_at, updated_at)
                 VALUES (:uuid, :k, :v, :g, :t, :p, :created_at, :updated_at)"
            )->execute([
                ':uuid' => $this->uuid(),
                ':k' => $key,
                ':v' => $value,
                ':g' => $group,
                ':t' => $type,
                ':p' => $public,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $this->seedReports($db, $now);
    }

    private function seedReports(\PDO $db, string $now): void
    {
        if ((int) $db->query('SELECT COUNT(*) FROM reports')->fetchColumn() > 0) {
            return;
        }

        $reporter = (int) $db->query("SELECT id FROM readers WHERE email = 'linh@inkwell.test' LIMIT 1")->fetchColumn();
        $admin = (int) $db->query("SELECT id FROM admins ORDER BY id LIMIT 1")->fetchColumn();

        $story = function (string $title) use ($db): ?int {
            $stmt = $db->prepare('SELECT id FROM stories WHERE title = :t LIMIT 1');
            $stmt->execute([':t' => $title]);
            $id = $stmt->fetchColumn();
            return $id ? (int) $id : null;
        };

        $comment = function (string $fragment) use ($db): ?int {
            $stmt = $db->prepare('SELECT id FROM comments WHERE body LIKE :b LIMIT 1');
            $stmt->execute([':b' => '%' . $fragment . '%']);
            $id = $stmt->fetchColumn();
            return $id ? (int) $id : null;
        };

        $rows = [
            ['story', $story('City of Glasswork'), 'copyright', 'This looks like it was copied from a published novel. The opening paragraphs match almost word for word.', 'open', null],
            ['comment', $comment('theory'), 'harassment', 'Targeting another reader in the replies.', 'investigating', null],
            ['story', $story('The Silent Tide'), 'explicit_content', 'Content does not match the age rating it was published under.', 'open', null],
            ['comment', $comment('cry on the bus'), 'spam', 'Reported by multiple readers as off-topic.', 'resolved', $admin],
        ];

        $i = 0;
        foreach ($rows as [$type, $targetId, $reason, $details, $status, $handledBy]) {
            if (!$targetId) {
                continue;
            }
            $i++;
            $at = date('Y-m-d H:i:s', strtotime("-{$i} days"));
            $db->prepare(
                "INSERT INTO reports
                    (uuid, reporter_reader_id, reporter_writer_id, reporter_admin_id, target_type, target_id,
                     reason, details, status, handled_by, resolved_at, created_at, updated_at)
                 VALUES (:uuid, :rid, NULL, NULL, :tt, :tid, :reason, :details, :status, :handled, :resolved, :created_at, :updated_at)"
            )->execute([
                ':uuid' => $this->uuid(),
                ':rid' => $reporter ?: null,
                ':tt' => $type,
                ':tid' => $targetId,
                ':reason' => $reason,
                ':details' => $details,
                ':status' => $status,
                ':handled' => $handledBy,
                ':resolved' => $status === 'resolved' ? $at : null,
                ':created_at' => $at,
                ':updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DELETE FROM reports');
        $db->exec('DELETE FROM settings');
    }

    private function uuid(): string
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
