<?php

declare(strict_types=1);

namespace app\controllers\admin;

use core\Application;

class DashboardController extends AdminController
{
    public function index(): void
    {
        $this->requirePermission(\app\services\PermissionService::DASHBOARD);

        $db = Application::$app->db->pdo;

        $count = function (string $sql, array $params = []) use ($db): int {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        };

        $weekAgo = date('Y-m-d H:i:s', strtotime('-7 days'));
        $monthAgo = date('Y-m-d H:i:s', strtotime('-30 days'));
        $dayAgo = date('Y-m-d H:i:s', strtotime('-1 day'));

        $stats = [
            'readers' => $count('SELECT COUNT(*) FROM readers'),
            'readers_active' => $count("SELECT COUNT(*) FROM readers WHERE status = 'active'"),
            'readers_new' => $count('SELECT COUNT(*) FROM readers WHERE created_at >= :s', [':s' => $monthAgo]),
            'writers' => $count('SELECT COUNT(*) FROM writers'),
            'writers_active' => $count("SELECT COUNT(*) FROM writers WHERE status = 'active'"),
            'writers_new' => $count('SELECT COUNT(*) FROM writers WHERE created_at >= :s', [':s' => $monthAgo]),
            'stories' => $count('SELECT COUNT(*) FROM stories'),
            'stories_published' => $count("SELECT COUNT(*) FROM stories WHERE status = 'published'"),
            'stories_new' => $count('SELECT COUNT(*) FROM stories WHERE created_at >= :s', [':s' => $monthAgo]),
            'chapters' => $count('SELECT COUNT(*) FROM chapters'),
            'chapters_published' => $count("SELECT COUNT(*) FROM chapters WHERE status = 'published'"),
            'chapters_new' => $count('SELECT COUNT(*) FROM chapters WHERE created_at >= :s', [':s' => $monthAgo]),
            'comments' => $count('SELECT COUNT(*) FROM comments WHERE is_moderated = 0'),
            'comments_new' => $count('SELECT COUNT(*) FROM comments WHERE created_at >= :s', [':s' => $monthAgo]),
            'reviews' => $count('SELECT COUNT(*) FROM reviews'),
            'clubs' => $count('SELECT COUNT(*) FROM book_clubs'),
            'reports_open' => $count("SELECT COUNT(*) FROM reports WHERE status IN ('open','investigating')"),
            'reports_week' => $count('SELECT COUNT(*) FROM reports WHERE created_at >= :s', [':s' => $weekAgo]),
        ];

        $engagement = [
            'total_views' => $count('SELECT COALESCE(SUM(views), 0) FROM stories'),
            'chapter_views_7d' => $count('SELECT COUNT(*) FROM chapter_views WHERE viewed_at >= :s', [':s' => $weekAgo]),
            'chapter_views_1d' => $count('SELECT COUNT(*) FROM chapter_views WHERE viewed_at >= :s', [':s' => $dayAgo]),
            'active_readers_7d' => $count(
                'SELECT COUNT(DISTINCT reader_id) FROM reading_history WHERE last_read_at >= :s',
                [':s' => $weekAgo]
            ),
            'finishes_7d' => $count(
                'SELECT COUNT(*) FROM reading_history WHERE progress_percent >= 100 AND last_read_at >= :s',
                [':s' => $weekAgo]
            ),
            'reading_minutes_7d' => (int) floor(
                $count('SELECT COALESCE(SUM(read_time_seconds), 0) FROM reading_history WHERE last_read_at >= :s', [':s' => $weekAgo]) / 60
            ),
            'follows' => $count('SELECT COUNT(*) FROM follows'),
            'avg_rating' => round((float) ($db->query('SELECT COALESCE(AVG(value), 0) FROM ratings')->fetchColumn() ?: 0), 2),
        ];

        $revenue = $this->revenueMetrics($db);

        $userGrowth = $this->growthSeries($db, 'readers', 14);
        $writerGrowth = $this->growthSeries($db, 'writers', 14);
        $contentGrowth = $this->growthSeries($db, 'stories', 14);
        $chapterGrowth = $this->growthSeries($db, 'chapters', 14);

        $recentStories = $db->query(
            'SELECT s.title, s.status, s.views, s.created_at, w.pen_name
             FROM stories s LEFT JOIN writers w ON w.id = s.writer_id
             ORDER BY s.id DESC LIMIT 8'
        )->fetchAll();

        $recentReports = $db->query(
            "SELECT r.uuid, r.target_type, r.reason, r.status, r.created_at
             FROM reports r ORDER BY r.id DESC LIMIT 5"
        )->fetchAll();

        $recentUsers = $db->query(
            "SELECT * FROM (
                SELECT 'reader' AS kind, username AS name, email, status, created_at
                FROM readers
                UNION ALL
                SELECT 'writer' AS kind, pen_name AS name, email, status, created_at
                FROM writers
             ) u ORDER BY created_at DESC LIMIT 8"
        )->fetchAll();

        $this->view('admin/dashboard', [
            'stats' => $stats,
            'engagement' => $engagement,
            'revenue' => $revenue,
            'userGrowth' => $userGrowth,
            'writerGrowth' => $writerGrowth,
            'contentGrowth' => $contentGrowth,
            'chapterGrowth' => $chapterGrowth,
            'recentStories' => $recentStories,
            'recentReports' => $recentReports,
            'recentUsers' => $recentUsers,
        ]);
    }

    private function growthSeries(\PDO $db, string $table, int $days): array
    {
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $stmt = $db->prepare(
            "SELECT DATE(created_at) AS d, COUNT(*) AS c FROM $table WHERE created_at >= :s GROUP BY DATE(created_at) ORDER BY d ASC"
        );
        $stmt->execute([':s' => $since]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['d']] = (int) $row['c'];
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime('-' . $i . ' days'));
            $series[] = ['date' => $date, 'count' => $map[$date] ?? 0];
        }
        return $series;
    }

    private function revenueMetrics(\PDO $db): array
    {
        $enabled = false;
        try {
            $stmt = $db->prepare("SELECT value FROM settings WHERE setting_key = 'monetization_enabled' LIMIT 1");
            $stmt->execute();
            $enabled = $stmt->fetchColumn() === '1';
        } catch (\Throwable $e) {
            $enabled = false;
        }

        if (!$enabled) {
            return ['available' => false];
        }

        $sum = function (string $sql) use ($db): float {
            try {
                return (float) ($db->query($sql)->fetchColumn() ?: 0);
            } catch (\Throwable $e) {
                return 0.0;
            }
        };

        return [
            'available' => true,
            'gross' => $sum('SELECT COALESCE(SUM(amount), 0) FROM transactions'),
            'subscriptions' => $sum('SELECT COUNT(*) FROM subscriptions'),
            'payouts' => $sum('SELECT COALESCE(SUM(amount), 0) FROM withdrawals'),
        ];
    }
}
