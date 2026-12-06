<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

class ClubService
{
    public static function listFor(int $readerId): array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT bc.uuid, bc.name, bc.slug, bc.description, bc.cover, bc.members_count, bc.is_featured,
                    bc.current_story_id, sc.name AS category_name,
                    s.uuid AS story_uuid, s.title AS story_title, s.cover AS story_cover,
                    (SELECT COUNT(*) FROM book_club_posts p WHERE p.club_id = bc.id) AS posts_count,
                    (SELECT COUNT(*) FROM book_club_members m WHERE m.club_id = bc.id AND m.reader_id = :rid) AS joined
             FROM book_clubs bc
             LEFT JOIN story_categories sc ON sc.id = bc.category_id
             LEFT JOIN stories s ON s.id = bc.current_story_id
             WHERE bc.visibility = :vis
             ORDER BY bc.is_featured DESC, bc.members_count DESC'
        );
        $stmt->execute([':rid' => $readerId, ':vis' => 'public']);

        return array_map(fn($r) => self::shape($r), $stmt->fetchAll());
    }

    public static function find(string $uuid, int $readerId): ?array
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT bc.uuid, bc.name, bc.slug, bc.description, bc.cover, bc.members_count, bc.is_featured,
                    bc.current_story_id, sc.name AS category_name,
                    s.uuid AS story_uuid, s.title AS story_title, s.cover AS story_cover,
                    (SELECT COUNT(*) FROM book_club_posts p WHERE p.club_id = bc.id) AS posts_count,
                    (SELECT COUNT(*) FROM book_club_members m WHERE m.club_id = bc.id AND m.reader_id = :rid) AS joined
             FROM book_clubs bc
             LEFT JOIN story_categories sc ON sc.id = bc.category_id
             LEFT JOIN stories s ON s.id = bc.current_story_id
             WHERE bc.uuid = :uuid LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':uuid' => $uuid]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $club = self::shape($row);
        $club['posts'] = self::posts((int) self::idFor($uuid));
        return $club;
    }

    public static function toggleJoin(int $readerId, string $uuid): ?array
    {
        $db = Application::$app->db->pdo;

        $clubId = self::idFor($uuid);
        if (!$clubId) {
            return null;
        }

        $has = $db->prepare('SELECT id FROM book_club_members WHERE club_id = :cid AND reader_id = :rid LIMIT 1');
        $has->execute([':cid' => $clubId, ':rid' => $readerId]);
        $memberId = $has->fetchColumn();

        if ($memberId) {
            $db->prepare('DELETE FROM book_club_members WHERE id = :id')->execute([':id' => $memberId]);
            $db->prepare('UPDATE book_clubs SET members_count = GREATEST(0, members_count - 1) WHERE id = :id')
                ->execute([':id' => $clubId]);
        } else {
            $now = date('Y-m-d H:i:s');
            $db->prepare(
                "INSERT INTO book_club_members (uuid, club_id, reader_id, role, created_at, updated_at)
                 VALUES (:uuid, :cid, :rid, 'member', '$now', '$now')"
            )->execute([':uuid' => self::uuid4(), ':cid' => $clubId, ':rid' => $readerId]);
            $db->prepare('UPDATE book_clubs SET members_count = members_count + 1 WHERE id = :id')
                ->execute([':id' => $clubId]);
        }

        return self::find($uuid, $readerId);
    }

    public static function addPost(int $readerId, string $uuid, string $body): ?array
    {
        $db = Application::$app->db->pdo;

        $clubId = self::idFor($uuid);
        if (!$clubId) {
            return null;
        }

        $has = $db->prepare('SELECT id FROM book_club_members WHERE club_id = :cid AND reader_id = :rid LIMIT 1');
        $has->execute([':cid' => $clubId, ':rid' => $readerId]);
        if (!$has->fetchColumn()) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "INSERT INTO book_club_posts (uuid, club_id, reader_id, body, likes, created_at, updated_at)
             VALUES (:uuid, :cid, :rid, :body, 0, '$now', '$now')"
        )->execute([':uuid' => self::uuid4(), ':cid' => $clubId, ':rid' => $readerId, ':body' => $body]);

        return self::find($uuid, $readerId);
    }

    private static function posts(int $clubId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT p.uuid, p.body, p.likes, p.created_at, rd.username AS reader_name, rd.avatar AS reader_avatar
             FROM book_club_posts p
             LEFT JOIN readers rd ON rd.id = p.reader_id
             WHERE p.club_id = :cid
             ORDER BY p.created_at DESC'
        );
        $stmt->execute([':cid' => $clubId]);

        return array_map(fn($p) => [
            'uuid' => $p['uuid'],
            'body' => $p['body'],
            'likes' => (int) $p['likes'],
            'reader_name' => $p['reader_name'] ?? 'Reader',
            'reader_avatar' => $p['reader_avatar'],
            'created_at' => $p['created_at'],
        ], $stmt->fetchAll());
    }

    private static function idFor(string $uuid): ?int
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT id FROM book_clubs WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    }

    private static function shape(array $r): array
    {
        return [
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'slug' => $r['slug'],
            'description' => $r['description'],
            'cover' => $r['cover'],
            'category_name' => $r['category_name'],
            'members_count' => (int) $r['members_count'],
            'posts_count' => (int) $r['posts_count'],
            'is_featured' => (bool) $r['is_featured'],
            'joined' => (int) $r['joined'] > 0,
            'current_story' => $r['story_uuid'] ? [
                'uuid' => $r['story_uuid'],
                'title' => $r['story_title'],
                'cover' => $r['story_cover'],
            ] : null,
        ];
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
