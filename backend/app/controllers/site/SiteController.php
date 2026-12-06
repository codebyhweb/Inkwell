<?php

declare(strict_types=1);

namespace app\controllers\site;

use core\Application;
use core\Controller;

abstract class SiteController extends Controller
{
    public string $layout = 'site';

    protected const PAGES = [
        'home' => ['Home', '/'],
        'features' => ['Features', '/features'],
        'readers' => ['For Readers', '/for-readers'],
        'writers' => ['For Writers', '/for-writers'],
        'genres' => ['Genres', '/genres'],
        'community' => ['Community', '/community'],
        'mobile' => ['Mobile App', '/mobile'],
        'premium' => ['Premium', '/premium'],
        'about' => ['About', '/about'],
        'careers' => ['Careers', '/careers'],
        'press' => ['Press', '/press'],
        'blog' => ['Blog', '/blog'],
        'help' => ['Help Centre', '/help'],
        'contact' => ['Contact', '/contact'],
        'accessibility' => ['Accessibility', '/accessibility'],
    ];

    protected const LEGAL = [
        'privacy' => ['Privacy Policy', '/privacy'],
        'terms' => ['Terms of Service', '/terms'],
        'cookies' => ['Cookie Policy', '/cookies'],
        'guidelines' => ['Community Guidelines', '/guidelines'],
        'copyright' => ['Copyright & DMCA', '/copyright'],
        'content-policy' => ['Content Policy', '/content-policy'],
        'acceptable-use' => ['Acceptable Use', '/acceptable-use'],
        'refunds' => ['Refunds & Cancellation', '/refunds'],
        'data-deletion' => ['Data Deletion', '/data-deletion'],
        'child-safety' => ['Child Safety Standards', '/child-safety'],
    ];

    protected function setting(string $key, string $default = ''): string
    {
        try {
            $stmt = Application::$app->db->pdo->prepare('SELECT value FROM settings WHERE setting_key = :k LIMIT 1');
            $stmt->execute([':k' => $key]);
            $value = $stmt->fetchColumn();
        } catch (\Throwable $e) {
            return $default;
        }
        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }

    protected function stat(string $sql, array $params = []): int
    {
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    protected function stats(): array
    {
        return [
            'stories' => $this->stat("SELECT COUNT(*) FROM stories WHERE status = 'published'"),
            'writers' => $this->stat("SELECT COUNT(*) FROM writers WHERE status = 'active'"),
            'readers' => $this->stat("SELECT COUNT(*) FROM readers WHERE status = 'active'"),
            'chapters' => $this->stat("SELECT COUNT(*) FROM chapters WHERE status = 'published'"),
            'genres' => $this->stat("SELECT COUNT(*) FROM story_categories WHERE is_active = 1"),
            'words' => $this->stat("SELECT COALESCE(SUM(word_count), 0) FROM stories WHERE status = 'published'"),
            'reviews' => $this->stat("SELECT COUNT(*) FROM reviews"),
        ];
    }

    protected function genreList(): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT c.name, c.slug, COUNT(s.id) AS story_count
               FROM story_categories c
               LEFT JOIN stories s ON s.category_id = c.id AND s.status = 'published'
              WHERE c.is_active = 1
              GROUP BY c.id, c.name, c.slug
              ORDER BY story_count DESC, c.name ASC
              LIMIT 22"
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    protected function featured(): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            "SELECT s.title, s.uuid, s.subtitle, s.description, s.cover, s.avg_rating, s.views,
                    s.chapter_count, COALESCE(w.pen_name, w.display_name) AS writer_name, c.name AS genre_name
               FROM stories s
               LEFT JOIN writers w ON w.id = s.writer_id
               LEFT JOIN story_categories c ON c.id = s.category_id
              WHERE s.status = 'published'
              ORDER BY s.views DESC
              LIMIT 6"
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    protected function page(string $view, array $params = []): never
    {
        $params += [
            'siteName' => $this->setting('site_name', 'Readora'),
            'tagline' => $this->setting('site_tagline', 'Every Story Begins Here'),
            'description' => $this->setting('site_description', 'Readora is a reading and writing platform for original fiction — discover new voices, follow serialised stories and publish your own.'),
            'supportEmail' => $this->setting('support_email', 'support@readora.app'),
            'pages' => self::PAGES,
            'legal' => self::LEGAL,
            'currentPath' => rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/',
            'stats' => $this->stats(),
            'termsUrl' => $this->setting('terms_url', '/terms'),
            'privacyUrl' => $this->setting('privacy_url', '/privacy'),
            'monetizationOn' => $this->setting('monetization_enabled', '0') === '1',
            'registrationOpen' => $this->setting('registration_open', '1') === '1',
        ];

        $this->layout = 'site';
        echo $this->render('site/' . $view, $params);
        exit;
    }
}
