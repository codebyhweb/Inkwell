<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class LibraryService
{
    /** Toggle a story in the reader's favourites. Returns true when now favourited. */
    public static function toggleFavorite(int $readerId, int $storyId): bool
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM favorites WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1');
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $id = $stmt->fetchColumn();

        if ($id) {
            $db->prepare('DELETE FROM favorites WHERE id = :id')->execute([':id' => $id]);
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO favorites (uuid, owner_reader_id, owner_writer_id, owner_admin_id, story_id, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, :sid, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':sid' => $storyId,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return true;
    }

    public static function isFavorite(int $readerId, int $storyId): bool
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT 1 FROM favorites WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Toggle a chapter bookmark (separate from saving the whole story). */
    public static function toggleChapterBookmark(int $readerId, int $storyId, int $chapterId): bool
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT id FROM bookmarks WHERE owner_reader_id = :rid AND story_id = :sid AND chapter_id = :cid LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId, ':cid' => $chapterId]);
        $id = $stmt->fetchColumn();

        if ($id) {
            $db->prepare('DELETE FROM bookmarks WHERE id = :id')->execute([':id' => $id]);
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO bookmarks (uuid, owner_reader_id, owner_writer_id, owner_admin_id, story_id, chapter_id, note, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, :sid, :cid, NULL, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':sid' => $storyId,
            ':cid' => $chapterId,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return true;
    }

    /** Bookmarked chapters, newest first. */
    public static function bookmarkedChapters(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT b.uuid, b.created_at AS bookmarked_at,
                    s.uuid AS story_uuid, s.title AS story_title, s.cover,
                    c.uuid AS chapter_uuid, c.chapter_number, c.title AS chapter_title
             FROM bookmarks b
             INNER JOIN chapters c ON c.id = b.chapter_id
             INNER JOIN stories s ON s.id = b.story_id
             WHERE b.owner_reader_id = :rid AND b.chapter_id IS NOT NULL AND s.status = :st
             ORDER BY b.created_at DESC'
        );
        $stmt->execute([':rid' => $readerId, ':st' => 'published']);

        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'bookmarked_at' => $r['bookmarked_at'],
            'story_uuid' => $r['story_uuid'],
            'story_title' => $r['story_title'],
            'cover' => $r['cover'] ?: 'purple',
            'chapter_uuid' => $r['chapter_uuid'],
            'chapter_number' => (int) $r['chapter_number'],
            'chapter_title' => $r['chapter_title'],
        ], $stmt->fetchAll());
    }

    /** Favourite stories for the library tab. */
    public static function favorites(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            StoryService::cardSelect() . "
             INNER JOIN favorites f ON f.story_id = s.id AND f.owner_reader_id = :rid
             WHERE s.status = 'published'
             ORDER BY f.created_at DESC"
        );
        $stmt->execute([':rid' => $readerId]);

        return array_map([StoryService::class, 'cardShape'], $stmt->fetchAll());
    }

    /** All custom reading lists for a reader, with item counts. */
    public static function lists(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT c.uuid, c.name, c.description, c.visibility, c.created_at,
                    (SELECT COUNT(*) FROM collection_items ci WHERE ci.collection_id = c.id) AS item_count
             FROM collections c
             WHERE c.owner_reader_id = :rid
             ORDER BY c.created_at DESC'
        );
        $stmt->execute([':rid' => $readerId]);

        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'description' => $r['description'],
            'visibility' => $r['visibility'],
            'item_count' => (int) $r['item_count'],
        ], $stmt->fetchAll());
    }

    public static function createList(int $readerId, string $name, string $description = '', string $visibility = 'private'): array
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $db->prepare(
            "INSERT INTO collections (uuid, owner_reader_id, owner_writer_id, owner_admin_id, name, description, cover, visibility, created_at, updated_at)
             VALUES (:uuid, :rid, NULL, NULL, :name, :desc, NULL, :vis, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':name' => $name,
            ':desc' => $description,
            ':vis' => in_array($visibility, ['public', 'private'], true) ? $visibility : 'private',
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return self::lists($readerId);
    }

    public static function updateList(int $readerId, string $uuid, array $input): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id, name, description, visibility FROM collections WHERE uuid = :u AND owner_reader_id = :rid LIMIT 1');
        $stmt->execute([':u' => $uuid, ':rid' => $readerId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $name = array_key_exists('name', $input) ? trim((string) $input['name']) : (string) $row['name'];
        if ($name === '') {
            $name = (string) $row['name'];
        }

        $description = array_key_exists('description', $input)
            ? trim((string) $input['description'])
            : (string) ($row['description'] ?? '');

        $visibility = array_key_exists('visibility', $input)
            ? (string) $input['visibility']
            : (string) $row['visibility'];
        if (!in_array($visibility, ['public', 'private'], true)) {
            $visibility = (string) $row['visibility'];
        }

        $db->prepare(
            'UPDATE collections SET name = :n, description = :d, visibility = :v, updated_at = :u WHERE id = :id'
        )->execute([
            ':n' => mb_substr($name, 0, 120),
            ':d' => $description === '' ? null : mb_substr($description, 0, 500),
            ':v' => $visibility,
            ':u' => date('Y-m-d H:i:s'),
            ':id' => (int) $row['id'],
        ]);

        return self::listDetail($readerId, $uuid);
    }

    public static function deleteList(int $readerId, string $uuid): ?array
    {        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM collections WHERE uuid = :u AND owner_reader_id = :rid LIMIT 1');
        $stmt->execute([':u' => $uuid, ':rid' => $readerId]);
        $id = $stmt->fetchColumn();

        if (!$id) {
            return null;
        }

        $db->prepare('DELETE FROM collection_items WHERE collection_id = :id')->execute([':id' => $id]);
        $db->prepare('DELETE FROM collections WHERE id = :id')->execute([':id' => $id]);

        return self::lists($readerId);
    }

    public static function addToList(int $readerId, string $listUuid, int $storyId): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM collections WHERE uuid = :u AND owner_reader_id = :rid LIMIT 1');
        $stmt->execute([':u' => $listUuid, ':rid' => $readerId]);
        $listId = $stmt->fetchColumn();

        if (!$listId) {
            return null;
        }

        $exists = $db->prepare('SELECT id FROM collection_items WHERE collection_id = :cid AND story_id = :sid LIMIT 1');
        $exists->execute([':cid' => $listId, ':sid' => $storyId]);
        if (!$exists->fetchColumn()) {
            $now = date('Y-m-d H:i:s');
            $order = (int) $db->query(
                'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM collection_items WHERE collection_id = ' . (int) $listId
            )->fetchColumn();

            $db->prepare(
                "INSERT INTO collection_items (uuid, collection_id, story_id, sort_order, created_at, updated_at)
                 VALUES (:uuid, :cid, :sid, :ord, :created_at, :updated_at)"
            )->execute([
                ':uuid' => self::uuid4(),
                ':cid' => $listId,
                ':sid' => $storyId,
                ':ord' => $order,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        return self::listDetail($readerId, $listUuid);
    }

    public static function removeFromList(int $readerId, string $listUuid, int $storyId): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare('SELECT id FROM collections WHERE uuid = :u AND owner_reader_id = :rid LIMIT 1');
        $stmt->execute([':u' => $listUuid, ':rid' => $readerId]);
        $listId = $stmt->fetchColumn();

        if (!$listId) {
            return null;
        }

        $db->prepare('DELETE FROM collection_items WHERE collection_id = :cid AND story_id = :sid')
            ->execute([':cid' => $listId, ':sid' => $storyId]);

        return self::listDetail($readerId, $listUuid);
    }

    public static function listDetail(int $readerId, string $uuid): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT id, uuid, name, description, visibility FROM collections WHERE uuid = :u AND owner_reader_id = :rid LIMIT 1'
        );
        $stmt->execute([':u' => $uuid, ':rid' => $readerId]);
        $list = $stmt->fetch();

        if (!$list) {
            return null;
        }

        $items = $db->prepare(
            StoryService::cardSelect() . "
             INNER JOIN collection_items ci ON ci.story_id = s.id AND ci.collection_id = :cid
             WHERE s.status = 'published'
             ORDER BY ci.sort_order ASC, ci.id ASC"
        );
        $items->execute([':cid' => $list['id']]);

        return [
            'uuid' => $list['uuid'],
            'name' => $list['name'],
            'description' => $list['description'],
            'visibility' => $list['visibility'],
            'stories' => array_map([StoryService::class, 'cardShape'], $items->fetchAll()),
        ];
    }

    /**
     * Multi-device safe progress write.
     *
     * Progress only moves forward within a story, so a slow/offline device
     * cannot rewind a reader who has advanced elsewhere. A client timestamp is
     * recorded for diagnostics.
     */
    public static function syncProgress(int $readerId, int $storyId, int $chapterNumber, float $percent, ?string $device = null, ?int $clientUpdatedAt = null): array
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare('SELECT id, progress_percent FROM reading_history WHERE reader_id = :rid AND story_id = :sid LIMIT 1');
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $existing = $stmt->fetch();

        $current = $existing ? (float) $existing['progress_percent'] : 0.0;
        $incoming = max(0, min(100, $percent));
        $accepted = !$existing || $incoming >= $current;

        $db->prepare(
            "INSERT INTO reading_progress_log (uuid, reader_id, story_id, chapter_number, progress_percent, device, client_updated_at, created_at, updated_at)
             VALUES (:uuid, :rid, :sid, :ch, :pct, :device, :client_at, :created_at, :updated_at)"
        )->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':sid' => $storyId,
            ':ch' => $chapterNumber,
            ':pct' => $incoming,
            ':device' => $device,
            ':client_at' => $clientUpdatedAt,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return [
            'accepted' => $accepted,
            'progress' => $accepted ? $incoming : $current,
            'chapter_number' => $chapterNumber,
        ];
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
