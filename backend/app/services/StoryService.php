<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

/**
 * StoryService — queries that join stories with writers + categories and shape
 * the payloads the mobile app expects (trending / picks / search / detail).
 */
class StoryService
{
    /** Public alias so other services can reuse the story-card select. */
    public static function cardSelect(): string
    {
        return self::baseSelect();
    }

    private static function baseSelect(string $extra = ''): string
    {
        return "SELECT s.*, w.pen_name, w.uuid AS writer_uuid, w.avatar AS writer_avatar, c.name AS category_name,
            COALESCE((SELECT SUM(\n                CASE WHEN ch.word_count > 0 THEN ROUND(ch.word_count / 250 * 60)\n                ELSE ch.reading_time_seconds END\n            ) FROM chapters ch WHERE ch.story_id = s.id), 0) AS reading_time_seconds"
            . ($extra !== '' ? ', ' . $extra : '')
            . "
            FROM stories s
            LEFT JOIN writers w ON w.id = s.writer_id
            LEFT JOIN story_categories c ON c.id = s.category_id";
    }

    /**
     * Reading seconds for a chapter — auto-calculated from word count at ~250
     * words per minute, falling back to the stored value when unknown.
     */
    private static function readingSeconds(int $wordCount, int $stored): int
    {
        if ($wordCount > 0) {
            return max(60, (int) round($wordCount / 250 * 60));
        }
        return $stored;
    }

    /** Shape a DB row into the story-card payload used by the app. */
    public static function cardShape(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'uuid' => $row['uuid'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'] ?? '',
            'author' => $row['pen_name'] ?? 'Unknown',
            'writer_id' => (int) ($row['writer_id'] ?? 0),
            'writer_uuid' => $row['writer_uuid'] ?? '',
            'writer_avatar' => $row['writer_avatar'] ?? null,
            'genre' => $row['category_name'] ?? 'General',
            'rating' => round((float) $row['avg_rating'], 1),
            'rating_count' => (int) $row['rating_count'],
            'views' => (int) $row['views'],
            'likes' => (int) $row['likes'],
            'reading_time' => self::formatDuration((int) $row['reading_time_seconds']),
            'cover' => $row['cover'] ?: 'purple',
            'status' => $row['status'],
            'completion_status' => $row['completion_status'],
            'is_premium' => (bool) $row['is_premium'],
            'is_featured' => (bool) $row['is_featured'],
            'published_at' => $row['published_at'],
            'updated_at' => $row['updated_at'] ?? null,
            'age_rating' => $row['age_rating'] ?? 'all',
            'language_id' => $row['language_id'] !== null ? (int) $row['language_id'] : null,
            'word_count' => (int) $row['word_count'],
            'chapter_count' => (int) $row['chapter_count'],
        ];
    }

    public static function formatDuration(int $seconds): string
    {
        if ($seconds >= 3600) {
            $h = round($seconds / 3600, 1);
            return ((int) $h === $h ? (int) $h : $h) . 'h';
        }
        return max(1, (int) round($seconds / 60)) . ' min';
    }

    public static function trending(int $limit = 8): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published'
            ORDER BY s.trending_score DESC, s.views DESC LIMIT " . (int) $limit);
    }

    public static function featured(int $limit = 6): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published' AND s.is_featured = 1
            ORDER BY s.avg_rating DESC LIMIT " . (int) $limit);
    }

    public static function popularThisWeek(int $limit = 8): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-7 days'));

        return self::rows(self::baseSelect("(SELECT COUNT(*) FROM chapter_views cv WHERE cv.chapter_id IN
                (SELECT id FROM chapters WHERE story_id = s.id) AND cv.viewed_at >= '$since') AS week_views")
            . " WHERE s.status = 'published'
                ORDER BY week_views DESC, s.views DESC LIMIT " . (int) $limit);
    }

    public static function recentlyUpdated(int $limit = 8): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published'
            ORDER BY s.updated_at DESC, s.id DESC LIMIT " . (int) $limit);
    }

    public static function newReleases(int $limit = 8): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published'
            ORDER BY s.published_at DESC, s.id DESC LIMIT " . (int) $limit);
    }

    public static function completedStories(int $limit = 8): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published' AND s.completion_status = 'completed'
            ORDER BY s.avg_rating DESC, s.views DESC LIMIT " . (int) $limit);
    }

    public static function recentlyAdded(int $limit = 8): array
    {
        return self::rows(self::baseSelect() . " WHERE s.status = 'published'
            ORDER BY s.created_at DESC, s.id DESC LIMIT " . (int) $limit);
    }

    /** Recommended: matches the reader's interests, then their read genres, then popular. */
    public static function recommended(int $readerId, int $limit = 8): array
    {
        if ($readerId <= 0) {
            return [];
        }

        $sql = self::baseSelect() . "
            WHERE s.status = 'published'
              AND (s.category_id IN (SELECT category_id FROM reader_interests WHERE reader_id = :i1)
                   OR s.category_id IN (
                        SELECT s2.category_id FROM reading_history h
                        INNER JOIN stories s2 ON s2.id = h.story_id
                        WHERE h.reader_id = :i2 AND s2.category_id IS NOT NULL
                   ))
              AND s.id NOT IN (SELECT story_id FROM reading_history WHERE reader_id = :i3 AND progress_percent >= 100)
            ORDER BY s.avg_rating DESC, s.views DESC LIMIT " . (int) $limit;

        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute([':i1' => $readerId, ':i2' => $readerId, ':i3' => $readerId]);

        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return self::trending($limit);
        }
        return array_map([self::class, 'cardShape'], $rows);
    }

    public static function featuredWriters(int $limit = 6): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT w.uuid, w.pen_name, w.avatar, w.bio, w.verified, w.followers_count,
                    (SELECT COUNT(*) FROM stories s WHERE s.writer_id = w.id AND s.status = 'published') AS story_count
             FROM writers w
             WHERE w.status = 'active'
             ORDER BY w.followers_count DESC, story_count DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute();

        return array_map(fn($w) => [
            'uuid' => $w['uuid'],
            'pen_name' => $w['pen_name'],
            'avatar' => $w['avatar'],
            'bio' => $w['bio'],
            'verified' => (bool) $w['verified'],
            'followers_count' => (int) $w['followers_count'],
            'story_count' => (int) $w['story_count'],
        ], $stmt->fetchAll());
    }

    /** Popular genres ordered by published story count. */
    public static function popularGenres(int $limit = 8): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT sc.id, sc.uuid, sc.name, sc.slug, COUNT(s.id) AS story_count
             FROM story_categories sc
             INNER JOIN stories s ON s.category_id = sc.id AND s.status = 'published'
             GROUP BY sc.id, sc.uuid, sc.name, sc.slug
             ORDER BY story_count DESC, sc.name ASC
             LIMIT " . (int) $limit
        );
        $stmt->execute();

        return array_map(fn($c) => [
            'id' => (int) $c['id'],
            'uuid' => $c['uuid'],
            'name' => $c['name'],
            'slug' => $c['slug'],
            'story_count' => (int) $c['story_count'],
        ], $stmt->fetchAll());
    }

    public static function continueReading(int $readerId, int $limit = 6): array
    {
        $sql = self::baseSelect('rh.progress_percent, rh.last_read_at, rh.updated_at, chh.chapter_number') . "
            INNER JOIN reading_history rh ON rh.story_id = s.id AND rh.reader_id = :rid
            LEFT JOIN chapters chh ON chh.id = rh.chapter_id
            WHERE s.status = 'published' AND rh.progress_percent < 100
            ORDER BY rh.updated_at DESC LIMIT " . (int) $limit;
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute([':rid' => $readerId]);
        return array_map(
            fn($r) => self::cardShape($r) + [
                'progress' => (float) $r['progress_percent'],
                'chapter_number' => (int) ($r['chapter_number'] ?? 0),
            ],
            $stmt->fetchAll()
        );
    }

    public static function isBookmarked(int $readerId, int $storyId): bool
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT id FROM bookmarks WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        return (bool) $stmt->fetch();
    }

    public static function categories(): array
    {
        $stmt = Application::$app->db->pdo->query(
            "SELECT sc.id, sc.uuid, sc.name, sc.slug, sc.sort_order,
                    (SELECT COUNT(DISTINCT s.id) FROM stories s
                     WHERE s.status = 'published'
                       AND (s.category_id = sc.id
                            OR EXISTS (SELECT 1 FROM story_genre_map gm WHERE gm.story_id = s.id AND gm.category_id = sc.id))
                    ) AS story_count
             FROM story_categories sc
             WHERE sc.is_active = 1
             ORDER BY sc.sort_order ASC, sc.name ASC"
        );

        return array_map(fn($r) => [
            'id' => (int) $r['id'],
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'slug' => $r['slug'],
            'story_count' => (int) $r['story_count'],
        ], $stmt->fetchAll());
    }

    public static function tags(): array
    {
        $stmt = Application::$app->db->pdo->query('SELECT id, uuid, name, slug, usage_count FROM story_tags ORDER BY name ASC');
        return array_map(fn($r) => [
            'id' => (int) $r['id'],
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'slug' => $r['slug'],
            'usage_count' => (int) $r['usage_count'],
        ], $stmt->fetchAll());
    }

    public static function languages(): array
    {
        $stmt = Application::$app->db->pdo->query(
            "SELECT l.id, l.name, l.code,
                    (SELECT COUNT(*) FROM stories s WHERE s.language_id = l.id AND s.status = 'published') AS story_count
             FROM languages l ORDER BY l.name ASC"
        );

        return array_map(fn($r) => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'code' => $r['code'],
            'story_count' => (int) $r['story_count'],
        ], $stmt->fetchAll());
    }

    public static function storyGenres(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT sc.id, sc.uuid, sc.name, sc.slug
             FROM story_genre_map gm
             INNER JOIN story_categories sc ON sc.id = gm.category_id
             WHERE gm.story_id = :sid
             ORDER BY gm.sort_order ASC, sc.name ASC"
        );
        $stmt->execute([':sid' => $storyId]);

        return array_map(fn($r) => [
            'id' => (int) $r['id'],
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'slug' => $r['slug'],
        ], $stmt->fetchAll());
    }

    public static function storyTags(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT t.id, t.uuid, t.name, t.slug
             FROM story_tag_map tm
             INNER JOIN story_tags t ON t.id = tm.tag_id
             WHERE tm.story_id = :sid
             ORDER BY t.name ASC"
        );
        $stmt->execute([':sid' => $storyId]);

        return array_map(fn($r) => [
            'id' => (int) $r['id'],
            'uuid' => $r['uuid'],
            'name' => $r['name'],
            'slug' => $r['slug'],
        ], $stmt->fetchAll());
    }

    /**
     * Search + discovery.
     *
     * Supports: q (title, author, subtitle, description, genre, tag),
     * genre (single or array of slugs), tag, language (code), completion
     * (ongoing|completed|hiatus), premium (0|1), min_rating, age_limit,
     * and sort: trending | latest | updated | reads | rating.
     */
    public static function search(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = min(50, max(1, (int) ($params['limit'] ?? 12)));
        $offset = ($page - 1) * $limit;

        $where = ["s.status = 'published'"];
        $bind = [];

        if (!empty($params['q'])) {
            $like = '%' . trim((string) $params['q']) . '%';
            $where[] = '(s.title LIKE :q1 OR s.subtitle LIKE :q2 OR s.description LIKE :q3
                         OR w.pen_name LIKE :q4 OR c.name LIKE :q5
                         OR EXISTS (SELECT 1 FROM story_tag_map tmq
                                    INNER JOIN story_tags tq ON tq.id = tmq.tag_id
                                    WHERE tmq.story_id = s.id AND tq.name LIKE :q6)
                         OR EXISTS (SELECT 1 FROM story_genre_map gq
                                    INNER JOIN story_categories gqc ON gqc.id = gq.category_id
                                    WHERE gq.story_id = s.id AND gqc.name LIKE :q7))';
            foreach ([':q1', ':q2', ':q3', ':q4', ':q5', ':q6', ':q7'] as $key) {
                $bind[$key] = $like;
            }
        }

        $genres = $params['genre'] ?? $params['category'] ?? null;
        if (is_array($genres)) {
            $slugs = array_values(array_filter(array_map('trim', $genres), fn($v) => $v !== ''));
            if ($slugs !== []) {
                $primary = [];
                $mapped = [];
                foreach ($slugs as $i => $slug) {
                    $primary[] = ':gp' . $i;
                    $mapped[] = ':gm' . $i;
                    $bind[':gp' . $i] = $slug;
                    $bind[':gm' . $i] = $slug;
                }
                $where[] = '(c.slug IN (' . implode(', ', $primary) . ') OR EXISTS (
                    SELECT 1 FROM story_genre_map gm
                    INNER JOIN story_categories gc ON gc.id = gm.category_id
                    WHERE gm.story_id = s.id AND gc.slug IN (' . implode(', ', $mapped) . ')))';
            }
        } elseif (is_string($genres) && $genres !== '') {
            $where[] = '(c.slug = :gs1 OR EXISTS (
                SELECT 1 FROM story_genre_map gm
                INNER JOIN story_categories gc ON gc.id = gm.category_id
                WHERE gm.story_id = s.id AND gc.slug = :gs2))';
            $bind[':gs1'] = $genres;
            $bind[':gs2'] = $genres;
        }

        if (!empty($params['tag'])) {
            $where[] = 'EXISTS (SELECT 1 FROM story_tag_map tm JOIN story_tags t ON t.id = tm.tag_id WHERE tm.story_id = s.id AND t.slug = :tag)';
            $bind[':tag'] = $params['tag'];
        }

        if (!empty($params['language'])) {
            $where[] = 's.language_id = (SELECT id FROM languages WHERE code = :lang LIMIT 1)';
            $bind[':lang'] = $params['language'];
        }

        $completion = $params['completion'] ?? null;
        if ($completion === null && !empty($params['completed'])) {
            $completion = 'completed';
        }
        if (in_array($completion, ['ongoing', 'completed', 'hiatus'], true)) {
            $where[] = 's.completion_status = :comp';
            $bind[':comp'] = $completion;
        }

        if (array_key_exists('premium', $params) && $params['premium'] !== '' && $params['premium'] !== null) {
            $where[] = 's.is_premium = :prem';
            $bind[':prem'] = $params['premium'] ? 1 : 0;
        }

        if (!empty($params['min_rating'])) {
            $where[] = 's.avg_rating >= :minr';
            $bind[':minr'] = (float) $params['min_rating'];
        }

        $ageLimit = (string) ($params['age_limit'] ?? '');
        if (in_array($ageLimit, ['all', 'teen', 'mature'], true)) {
            $allowed = $ageLimit === 'all'
                ? ['all', 'teen']
                : ($ageLimit === 'teen' ? ['all', 'teen'] : ['all', 'teen', 'mature']);
            $keys = [];
            foreach ($allowed as $i => $value) {
                $keys[] = ':age' . $i;
                $bind[':age' . $i] = $value;
            }
            $where[] = 's.age_rating IN (' . implode(', ', $keys) . ')';
        }

        $order = match ($params['sort'] ?? 'trending') {
            'latest', 'newest' => 's.published_at DESC, s.id DESC',
            'updated' => 's.updated_at DESC, s.id DESC',
            'reads', 'popular' => 's.views DESC, s.id DESC',
            'rating' => 's.avg_rating DESC, s.rating_count DESC',
            default => 's.trending_score DESC, s.views DESC',
        };

        $whereSql = implode(' AND ', $where);
        $sql = self::baseSelect() . " WHERE $whereSql ORDER BY $order LIMIT $limit OFFSET $offset";
        $countSql = "SELECT COUNT(*) FROM stories s
            LEFT JOIN writers w ON w.id = s.writer_id
            LEFT JOIN story_categories c ON c.id = s.category_id
            WHERE $whereSql";

        $db = Application::$app->db->pdo;
        $stmt = $db->prepare($sql);
        $cStmt = $db->prepare($countSql);
        foreach ($bind as $k => $v) {
            $stmt->bindValue($k, $v);
            $cStmt->bindValue($k, $v);
        }
        $stmt->execute();
        $cStmt->execute();
        $total = (int) $cStmt->fetchColumn();

        return [
            'items' => array_map([self::class, 'cardShape'], $stmt->fetchAll()),
            'meta' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => (int) ceil($total / $limit),
            ],
        ];
    }

    public static function findDetail(string $uuid): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(self::baseSelect() . ' WHERE s.uuid = :uuid LIMIT 1');
        $stmt->execute([':uuid' => $uuid]);
        $row = $stmt->fetch();
        return $row ? self::cardShape($row) : null;
    }

    public static function chapters(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT uuid, chapter_number, title, word_count, reading_time_seconds, is_premium,
                    views, likes, comments_count, published_at
             FROM chapters
             WHERE story_id = :sid AND status = 'published'
             ORDER BY chapter_number ASC"
        );
        $stmt->execute([':sid' => $storyId]);
        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'chapter_number' => (int) $r['chapter_number'],
            'title' => $r['title'],
            'word_count' => (int) $r['word_count'],
            'reading_time' => self::formatDuration(self::readingSeconds((int) $r['word_count'], (int) $r['reading_time_seconds'])),
            'is_premium' => (bool) $r['is_premium'],
            'views' => (int) $r['views'],
            'likes' => (int) $r['likes'],
            'comments_count' => (int) $r['comments_count'],
            'published_at' => $r['published_at'],
        ], $stmt->fetchAll());
    }

    public static function incrementView(int $storyId): void
    {
        Application::$app->db->pdo->exec("UPDATE stories SET views = views + 1 WHERE id = " . (int) $storyId);
    }

    // ---------------------------------------------------------------- Reader

    /** Full chapter content by story + chapter number (used by the Reader). */
    public static function chapterByNumber(int $storyId, int $number): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT * FROM chapters
             WHERE story_id = :sid AND chapter_number = :n AND status = 'published' LIMIT 1"
        );
        $stmt->execute([':sid' => $storyId, ':n' => $number]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'uuid' => $row['uuid'],
            'chapter_number' => (int) $row['chapter_number'],
            'title' => $row['title'],
            'content' => $row['content'],
            'word_count' => (int) $row['word_count'],
            'reading_time' => self::formatDuration(self::readingSeconds((int) $row['word_count'], (int) $row['reading_time_seconds'])),
            'is_premium' => (bool) $row['is_premium'],
            'views' => (int) $row['views'],
            'likes' => (int) $row['likes'],
            'comments_count' => (int) $row['comments_count'],
            'published_at' => $row['published_at'],
        ];
    }

    public static function incrementChapterView(int $chapterId): void
    {
        Application::$app->db->pdo->exec("UPDATE chapters SET views = views + 1 WHERE id = " . (int) $chapterId);
    }

    /** Reader library: in-progress, finished, saved, favourites, chapter bookmarks, lists. */
    public static function libraryForReader(int $readerId): array
    {
        return [
            'reading' => self::historyItems($readerId, '<', 100),
            'done' => self::historyItems($readerId, '>=', 100),
            'saved' => self::savedItems($readerId),
            'favorites' => \app\services\LibraryService::favorites($readerId),
            'chapter_bookmarks' => \app\services\LibraryService::bookmarkedChapters($readerId),
            'lists' => \app\services\LibraryService::lists($readerId),
        ];
    }

    private static function historyItems(int $readerId, string $op, int $value): array
    {
        $sql = self::baseSelect('rh.progress_percent, rh.last_read_at, rh.updated_at') . "
            INNER JOIN reading_history rh ON rh.story_id = s.id AND rh.reader_id = :rid
            WHERE s.status = 'published' AND rh.progress_percent $op :p
            ORDER BY rh.updated_at DESC";
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute([':rid' => $readerId, ':p' => $value]);
        return array_map(
            fn($r) => self::cardShape($r) + [
                'progress' => (float) $r['progress_percent'],
                'last_read_at' => $r['last_read_at'],
            ],
            $stmt->fetchAll()
        );
    }

    private static function savedItems(int $readerId): array
    {
        $sql = "SELECT s.*, w.pen_name, c.name AS category_name,
                (SELECT SUM(
                    CASE WHEN ch.word_count > 0 THEN ROUND(ch.word_count / 250 * 60)
                    ELSE ch.reading_time_seconds END)
                 FROM chapters ch WHERE ch.story_id = s.id) AS reading_time_seconds,
                b.created_at AS saved_at
            FROM bookmarks b
            INNER JOIN stories s ON s.id = b.story_id
            LEFT JOIN writers w ON w.id = s.writer_id
            LEFT JOIN story_categories c ON c.id = s.category_id
            WHERE b.owner_reader_id = :rid AND s.status = 'published'
            ORDER BY b.created_at DESC";
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute([':rid' => $readerId]);
        return array_map(
            fn($r) => self::cardShape($r) + ['saved_at' => $r['saved_at']],
            $stmt->fetchAll()
        );
    }

    /** Record reading progress (upsert per reader+story). */
    public static function recordProgress(
        int $readerId,
        int $storyId,
        int $chapterNumber,
        int $position,
        float $progress,
        int $durationSeconds = 0
    ): void {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare("SELECT id FROM chapters WHERE story_id = :sid AND chapter_number = :n AND status = 'published' LIMIT 1");
        $stmt->execute([':sid' => $storyId, ':n' => $chapterNumber]);
        $chapterId = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT id FROM reading_history WHERE reader_id = :rid AND story_id = :sid LIMIT 1");
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $upd = $db->prepare(
                "UPDATE reading_history
                 SET chapter_id = :cid, last_position = :pos, progress_percent = :p,
                     read_time_seconds = read_time_seconds + :t, last_read_at = '$now', updated_at = '$now'
                 WHERE id = :id"
            );
            $upd->execute([
                ':cid' => $chapterId ?: null,
                ':pos' => $position,
                ':p' => $progress,
                ':t' => $durationSeconds,
                ':id' => $existing['id'],
            ]);
        } else {
            $ins = $db->prepare(
                "INSERT INTO reading_history
                    (uuid, reader_id, story_id, chapter_id, last_position, progress_percent, read_time_seconds, last_read_at, created_at, updated_at)
                 VALUES
                    (:uuid, :rid, :sid, :cid, :pos, :p, :t, '$now', '$now', '$now')"
            );
            $ins->execute([
                ':uuid' => self::uuid4(),
                ':rid' => $readerId,
                ':sid' => $storyId,
                ':cid' => $chapterId ?: null,
                ':pos' => $position,
                ':p' => $progress,
                ':t' => $durationSeconds,
            ]);
        }

        if ($chapterId) {
            self::incrementChapterView($chapterId);
        }
    }

    /** Toggle a story bookmark for a reader. Returns true if now bookmarked. */
    public static function toggleBookmark(int $readerId, int $storyId): bool
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare("SELECT id FROM bookmarks WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1");
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $del = $db->prepare("DELETE FROM bookmarks WHERE id = :id");
            $del->execute([':id' => $existing['id']]);
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $ins = $db->prepare(
            "INSERT INTO bookmarks (uuid, owner_reader_id, story_id, chapter_id, created_at, updated_at)
             VALUES (:uuid, :rid, :sid, NULL, '$now', '$now')"
        );
        $ins->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':sid' => $storyId,
        ]);
        return true;
    }

    // ----------------------------------------------------- Writer profile

    /** Public writer profile + their published stories + aggregate stats. */
    public static function writerProfile(string $uuid): ?array
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT * FROM writers WHERE uuid = :uuid LIMIT 1');
        $stmt->execute([':uuid' => $uuid]);
        $w = $stmt->fetch();
        if (!$w) {
            return null;
        }

        $agg = $db->prepare(
            "SELECT COUNT(*) AS story_count,
                    COALESCE(SUM(views), 0) AS total_views,
                    COALESCE(AVG(avg_rating), 0) AS avg_rating,
                    COALESCE(SUM(likes), 0) AS total_likes
             FROM stories
             WHERE writer_id = :wid AND status = 'published'"
        );
        $agg->execute([':wid' => $w['id']]);
        $stats = $agg->fetch();

        $stories = $db->prepare(self::baseSelect() . "
            WHERE s.writer_id = :wid AND s.status = 'published'
            ORDER BY s.trending_score DESC, s.views DESC LIMIT 60");
        $stories->execute([':wid' => $w['id']]);
        $storyRows = array_map([self::class, 'cardShape'], $stories->fetchAll());

        return [
            'writer' => [
                'uuid' => $w['uuid'],
                'pen_name' => $w['pen_name'],
                'display_name' => $w['display_name'],
                'avatar' => $w['avatar'],
                'bio' => $w['bio'],
                'website' => $w['website'],
                'genre_focus' => $w['genre_focus'],
                'verified' => (bool) $w['verified'],
                'followers_count' => (int) $w['followers_count'],
                'created_at' => $w['created_at'],
            ],
            'stats' => [
                'story_count' => (int) $stats['story_count'],
                'total_views' => (int) $stats['total_views'],
                'avg_rating' => round((float) $stats['avg_rating'], 1),
                'total_likes' => (int) $stats['total_likes'],
            ],
            'stories' => $storyRows,
        ];
    }

    // ---------------------------------------------------------- Reviews

    public static function reviews(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT r.uuid, r.title, r.body, r.rating, r.helpful_count, r.created_at,
                    rd.username AS reader_name, rd.avatar AS reader_avatar
             FROM reviews r
             LEFT JOIN readers rd ON rd.id = r.owner_reader_id
             WHERE r.story_id = :sid
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([':sid' => $storyId]);
        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'title' => $r['title'],
            'body' => $r['body'],
            'rating' => (int) $r['rating'],
            'helpful_count' => (int) $r['helpful_count'],
            'reader_name' => $r['reader_name'] ?? 'Reader',
            'reader_avatar' => $r['reader_avatar'],
            'created_at' => $r['created_at'],
        ], $stmt->fetchAll());
    }

    /** The current reader's own review (if any). */
    public static function myReview(int $readerId, int $storyId): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT uuid, title, body, rating FROM reviews
             WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1'
        );
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $r = $stmt->fetch();
        return $r ? [
            'uuid' => $r['uuid'],
            'title' => $r['title'],
            'body' => $r['body'],
            'rating' => (int) $r['rating'],
        ] : null;
    }

    /** Insert/update a review + rating, then recompute the story aggregate. */
    public static function addReview(int $readerId, int $storyId, int $rating, ?string $title, string $body): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare('SELECT id FROM reviews WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1');
        $stmt->execute([':rid' => $readerId, ':sid' => $storyId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $upd = $db->prepare("UPDATE reviews SET title = :t, body = :b, rating = :r, updated_at = '$now' WHERE id = :id");
            $upd->execute([':t' => $title, ':b' => $body, ':r' => $rating, ':id' => $existing['id']]);
        } else {
            $ins = $db->prepare(
                "INSERT INTO reviews (uuid, owner_reader_id, story_id, title, body, rating, helpful_count, created_at, updated_at)
                 VALUES (:uuid, :rid, :sid, :t, :b, :r, 0, '$now', '$now')"
            );
            $ins->execute([
                ':uuid' => self::uuid4(),
                ':rid' => $readerId,
                ':sid' => $storyId,
                ':t' => $title,
                ':b' => $body,
                ':r' => $rating,
            ]);
        }

        // Upsert the 1-5 star rating so aggregates stay consistent.
        $rs = $db->prepare('SELECT id FROM ratings WHERE owner_reader_id = :rid AND story_id = :sid LIMIT 1');
        $rs->execute([':rid' => $readerId, ':sid' => $storyId]);
        $rt = $rs->fetch();
        if ($rt) {
            $db->prepare('UPDATE ratings SET value = :v WHERE id = :id')->execute([':v' => $rating, ':id' => $rt['id']]);
        } else {
            $db->prepare(
                "INSERT INTO ratings (uuid, owner_reader_id, story_id, value, created_at, updated_at)
                 VALUES (:uuid, :rid, :sid, :v, '$now', '$now')"
            )->execute([':uuid' => self::uuid4(), ':rid' => $readerId, ':sid' => $storyId, ':v' => $rating]);
        }

        $db->exec(
            "UPDATE stories s
             SET avg_rating = (SELECT AVG(value) FROM ratings WHERE story_id = s.id),
                 rating_count = (SELECT COUNT(*) FROM ratings WHERE story_id = s.id)
             WHERE s.id = " . (int) $storyId
        );

        $owner = $db->prepare('SELECT s.writer_id, s.title, s.uuid FROM stories s WHERE s.id = :sid');
        $owner->execute([':sid' => $storyId]);
        $row = $owner->fetch();
        if ($row && !$existing) {
            $name = $db->prepare('SELECT username FROM readers WHERE id = :id');
            $name->execute([':id' => $readerId]);
            $readerName = (string) ($name->fetchColumn() ?: 'A reader');

            NotificationService::toWriter(
                (int) $row['writer_id'],
                NotificationService::COMMENT,
                $readerName . ' reviewed ' . $row['title'],
                $rating . ' stars' . ($body !== '' ? ' — ' . mb_substr($body, 0, 160) : ''),
                '/studio/stories/' . $row['uuid'],
                ['story_uuid' => $row['uuid'], 'rating' => $rating],
                $readerId
            );
        }
    }

    // ---------------------------------------------------------- Comments

    public static function comments(int $storyId, ?int $chapterId = null): array
    {
        $sql = "SELECT c.uuid, c.body, c.likes, c.is_pinned, c.created_at, c.chapter_id,
                       rd.username AS reader_name, rd.avatar AS reader_avatar
                FROM comments c
                LEFT JOIN readers rd ON rd.id = c.owner_reader_id
                WHERE c.story_id = :sid AND c.is_moderated = 0";
        $params = [':sid' => $storyId];

        if ($chapterId !== null) {
            $sql .= ' AND (c.chapter_id = :cid OR c.chapter_id IS NULL)';
            $params[':cid'] = $chapterId;
        }

        $sql .= ' ORDER BY c.is_pinned DESC, c.created_at DESC';

        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn($r) => [
            'uuid' => $r['uuid'],
            'body' => $r['body'],
            'likes' => (int) $r['likes'],
            'is_pinned' => (bool) $r['is_pinned'],
            'chapter_id' => $r['chapter_id'] === null ? null : (int) $r['chapter_id'],
            'reader_name' => $r['reader_name'] ?? 'Reader',
            'reader_avatar' => $r['reader_avatar'],
            'created_at' => $r['created_at'],
        ], $stmt->fetchAll());
    }

    public static function addComment(int $readerId, int $storyId, ?int $chapterId, string $body): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = Application::$app->db->pdo->prepare(
            "INSERT INTO comments (uuid, owner_reader_id, story_id, chapter_id, parent_id, body, likes, is_pinned, is_moderated, created_at, updated_at)
             VALUES (:uuid, :rid, :sid, :cid, NULL, :body, 0, 0, 0, '$now', '$now')"
        );
        $stmt->execute([
            ':uuid' => self::uuid4(),
            ':rid' => $readerId,
            ':sid' => $storyId,
            ':cid' => $chapterId,
            ':body' => $body,
        ]);

        $owner = Application::$app->db->pdo->prepare('SELECT s.writer_id, s.title, s.uuid FROM stories s WHERE s.id = :sid');
        $owner->execute([':sid' => $storyId]);
        $row = $owner->fetch();
        if ($row) {
            $name = Application::$app->db->pdo->prepare('SELECT username FROM readers WHERE id = :id');
            $name->execute([':id' => $readerId]);
            $readerName = (string) ($name->fetchColumn() ?: 'A reader');

            NotificationService::toWriter(
                (int) $row['writer_id'],
                NotificationService::COMMENT,
                $readerName . ' commented on ' . $row['title'],
                mb_substr($body, 0, 180),
                '/studio/stories/' . $row['uuid'],
                ['story_uuid' => $row['uuid']],
                $readerId
            );
        }
    }

    public static function commentAuthor(int $commentId): ?array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT c.id, c.owner_reader_id, c.story_id, c.chapter_id, c.uuid, s.uuid AS story_uuid, s.title AS story_title,
                    s.writer_id
             FROM comments c INNER JOIN stories s ON s.id = c.story_id WHERE c.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $commentId]);
        $r = $stmt->fetch();
        return $r ?: null;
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

    // ------------------------------------------------------------ Interests

    public static function getInterestIds(int $readerId): array
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT category_id FROM reader_interests WHERE reader_id = :rid');
        $stmt->execute([':rid' => $readerId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** All categories with a `selected` flag for the given reader. */
    public static function interestsForReader(int $readerId): array
    {
        $selected = self::getInterestIds($readerId);
        return array_map(
            fn($c) => $c + ['selected' => in_array($c['id'], $selected, true)],
            self::categories()
        );
    }

    public static function saveInterests(int $readerId, array $categoryIds): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $del = $db->prepare('DELETE FROM reader_interests WHERE reader_id = :rid');
        $del->execute([':rid' => $readerId]);

        $ins = $db->prepare(
            "INSERT INTO reader_interests (uuid, reader_id, category_id, created_at, updated_at)
             VALUES (:uuid, :rid, :cid, '$now', '$now')"
        );
        foreach (array_unique(array_map('intval', $categoryIds)) as $cid) {
            if ($cid <= 0) {
                continue;
            }
            $ins->execute([':uuid' => self::uuid4(), ':rid' => $readerId, ':cid' => $cid]);
        }
    }

    /** Stories matching the reader's interest genres (fallback: trending). */
    public static function recommendations(int $readerId, int $limit = 8): array
    {
        $ids = self::getInterestIds($readerId);
        if (empty($ids)) {
            return self::trending($limit);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = self::baseSelect() . "
            WHERE s.status = 'published' AND s.category_id IN ($placeholders)
            ORDER BY s.trending_score DESC, s.views DESC LIMIT " . (int) $limit;
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute($ids);
        return array_map([self::class, 'cardShape'], $stmt->fetchAll());
    }

    // ------------------------------------------------- Reader profile stats

    /** Books read, reading time, day streak and words read for the Profile page. */
    public static function readerStats(int $readerId): array
    {
        $db = Application::$app->db->pdo;

        $books = $db->prepare('SELECT COUNT(DISTINCT story_id) FROM reading_history WHERE reader_id = :rid');
        $books->execute([':rid' => $readerId]);
        $booksRead = (int) $books->fetchColumn();

        $words = $db->prepare(
            'SELECT COALESCE(SUM(s.word_count), 0)
             FROM (SELECT DISTINCT story_id FROM reading_history WHERE reader_id = :rid) h
             INNER JOIN stories s ON s.id = h.story_id'
        );
        $words->execute([':rid' => $readerId]);
        $wordsRead = (int) $words->fetchColumn();

        $reader = $db->prepare('SELECT streak, total_reading_seconds FROM readers WHERE id = :rid LIMIT 1');
        $reader->execute([':rid' => $readerId]);
        $r = $reader->fetch();

        $followers = $db->prepare('SELECT COUNT(*) FROM follows WHERE following_reader_id = :rid');
        $followers->execute([':rid' => $readerId]);
        $following = $db->prepare('SELECT COUNT(*) FROM follows WHERE follower_reader_id = :rid');
        $following->execute([':rid' => $readerId]);

        return [
            'books_read' => $booksRead,
            'reading_seconds' => (int) ($r['total_reading_seconds'] ?? 0),
            'day_streak' => (int) ($r['streak'] ?? 0),
            'words_read' => $wordsRead,
            'followers_count' => (int) $followers->fetchColumn(),
            'following_count' => (int) $following->fetchColumn(),
        ];
    }

    /** All badges with an `earned` flag for the given reader. */
    public static function readerBadges(int $readerId): array
    {
        $db = Application::$app->db->pdo;
        $rows = $db->query('SELECT * FROM badges ORDER BY id ASC')->fetchAll();

        $earned = $db->prepare('SELECT badge_id FROM user_badges WHERE owner_reader_id = :rid');
        $earned->execute([':rid' => $readerId]);
        $earnedIds = array_map('intval', $earned->fetchAll(\PDO::FETCH_COLUMN));

        return array_map(fn($b) => [
            'id' => (int) $b['id'],
            'uuid' => $b['uuid'],
            'name' => $b['name'],
            'slug' => $b['slug'],
            'description' => $b['description'],
            'icon' => $b['icon'] ?: 'star',
            'rarity' => $b['rarity'],
            'earned' => in_array((int) $b['id'], $earnedIds, true),
        ], $rows);
    }

    // -------------------------------------------------------- Notifications

    /** Inbox for a reader, newest first, with JSON `data` decoded. */
    public static function notifications(int $readerId, int $limit = 30): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT n.uuid, n.type, n.data, n.url, n.is_read, n.read_at, n.created_at,
                    w.pen_name AS actor_name, w.avatar AS actor_avatar
             FROM notifications n
             LEFT JOIN writers w ON w.id = n.actor_writer_id
             WHERE n.recipient_reader_id = :rid
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute([':rid' => $readerId]);

        return array_map(function ($r) {
            $data = json_decode((string) $r['data'], true) ?: [];
            return [
                'uuid' => $r['uuid'],
                'type' => $r['type'],
                'data' => $data,
                'url' => $r['url'],
                'is_read' => (bool) $r['is_read'],
                'read_at' => $r['read_at'],
                'created_at' => $r['created_at'],
                'actor_name' => $r['actor_name'],
                'actor_avatar' => $r['actor_avatar'],
            ];
        }, $stmt->fetchAll());
    }

    /** Mark a reader's notifications as read (all of them, or only the given uuids). */
    public static function markNotificationsRead(int $readerId, array $uuids = []): int
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        if (empty($uuids)) {
            $stmt = $db->prepare(
                "UPDATE notifications
                 SET is_read = 1, read_at = '$now'
                 WHERE recipient_reader_id = :rid AND is_read = 0"
            );
            $stmt->execute([':rid' => $readerId]);
        } else {
            $placeholders = implode(',', array_fill(0, count($uuids), '?'));
            $stmt = $db->prepare(
                "UPDATE notifications
                 SET is_read = 1, read_at = '$now'
                 WHERE recipient_reader_id = ? AND uuid IN ($placeholders)"
            );
            $stmt->execute(array_merge([$readerId], $uuids));
        }
        return $stmt->rowCount();
    }

    // ------------------------------------------------------ Reading history

    /** Full reading history (in-progress AND finished), newest last read first. */
    public static function readingHistory(int $readerId, int $limit = 100): array
    {
        $sql = self::baseSelect('rh.progress_percent, rh.last_read_at, rh.updated_at, chh.chapter_number, chh.title AS chapter_title') . "
            INNER JOIN reading_history rh ON rh.story_id = s.id AND rh.reader_id = :rid
            LEFT JOIN chapters chh ON chh.id = rh.chapter_id
            WHERE s.status = 'published'
            ORDER BY rh.last_read_at DESC LIMIT " . (int) $limit;
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute([':rid' => $readerId]);

        return array_map(
            fn($r) => self::cardShape($r) + [
                'progress' => (float) $r['progress_percent'],
                'chapter_number' => (int) ($r['chapter_number'] ?? 0),
                'chapter_title' => $r['chapter_title'] ?? '',
                'last_read_at' => $r['last_read_at'],
            ],
            $stmt->fetchAll()
        );
    }

    private static function rows(string $sql): array
    {
        return array_map([self::class, 'cardShape'], Application::$app->db->pdo->query($sql)->fetchAll());
    }
}
