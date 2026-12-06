<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\services\PermissionService;
use core\Application;

class SettingsController extends AdminController
{
    private const SECTIONS = [
        'general' => ['label' => 'Branding & site metadata', 'description' => 'Site name, tagline, description and support contact.'],
        'legal' => ['label' => 'Legal & policies', 'description' => 'Terms of service and privacy policy links.'],
        'moderation' => ['label' => 'Publication & moderation', 'description' => 'How new content is published and which ratings are allowed.'],
        'reviews' => ['label' => 'Comments & reviews', 'description' => 'Commenting rules and rating eligibility.'],
        'content' => ['label' => 'Homepage & content', 'description' => 'Homepage sections, featured collections and free chapter limits.'],
        'registration' => ['label' => 'Registration', 'description' => 'Whether new accounts can be created and verified.'],
        'notifications' => ['label' => 'Notification templates', 'description' => 'Text used for chapter, follow and comment notifications.'],
        'features' => ['label' => 'Feature switches', 'description' => 'Enable or disable optional platform features.'],
        'monetization' => ['label' => 'Monetization', 'description' => 'Revenue features. Leave off until payments are ready.'],
        'system' => ['label' => 'Maintenance', 'description' => 'Take the platform offline for maintenance.'],
    ];

    private const FIELD_SECTIONS = [
        'site_name' => 'general',
        'site_tagline' => 'general',
        'site_description' => 'general',
        'site_logo_text' => 'general',
        'support_email' => 'general',
        'terms_url' => 'legal',
        'privacy_url' => 'legal',
        'publication_policy' => 'moderation',
        'content_review_required' => 'moderation',
        'auto_approve_writers' => 'moderation',
        'content_ratings_enabled' => 'moderation',
        'comments_enabled' => 'reviews',
        'comments_require_approval' => 'reviews',
        'comments_rate_limit' => 'reviews',
        'comment_max_length' => 'reviews',
        'review_require_reading' => 'reviews',
        'review_min_progress' => 'reviews',
        'review_min_chapters' => 'reviews',
        'review_allow_self' => 'reviews',
        'homepage_sections' => 'content',
        'featured_collections' => 'content',
        'max_chapters_free' => 'content',
        'registration_open' => 'registration',
        'registration_requires_verification' => 'registration',
        'notifications_email_enabled' => 'notifications',
        'notifications_push_enabled' => 'notifications',
        'notification_template_new_chapter' => 'notifications',
        'notification_template_follow' => 'notifications',
        'notification_template_comment' => 'notifications',
        'enable_book_clubs' => 'features',
        'enable_challenges' => 'features',
        'monetization_enabled' => 'monetization',
        'maintenance_mode' => 'system',
        'maintenance_message' => 'system',
    ];

    public function index(): void
    {
        $this->requirePermission(PermissionService::SETTINGS_VIEW);

        $pdo = Application::$app->db->pdo;
        $rows = $pdo->query('SELECT setting_key, value, setting_group, type, is_public FROM settings ORDER BY setting_key')->fetchAll();

        $sections = [];
        foreach ($rows as $row) {
            $key = (string) $row['setting_key'];
            $section = self::FIELD_SECTIONS[$key] ?? (string) $row['setting_group'];
            if (!isset(self::SECTIONS[$section])) {
                $section = 'general';
            }
            $sections[$section][] = $row;
        }

        $challenges = $pdo->query(
            'SELECT uuid, title, metric, target, starts_at, ends_at, is_featured, participants_count FROM challenges ORDER BY starts_at DESC'
        )->fetchAll();

        $genres = $pdo->query(
            'SELECT uuid, name, slug, is_active, is_featured, sort_order FROM story_categories ORDER BY sort_order ASC, name ASC'
        )->fetchAll();

        $tags = $pdo->query('SELECT id, name, slug, usage_count FROM story_tags ORDER BY usage_count DESC, name ASC LIMIT 200')->fetchAll();

        $collections = $pdo->query(
            "SELECT c.uuid, c.name, c.is_featured, c.visibility, r.username
             FROM collections c INNER JOIN readers r ON r.id = c.owner_reader_id
             WHERE c.visibility = 'public' ORDER BY c.is_featured DESC, c.name LIMIT 100"
        )->fetchAll();

        $this->view('admin/settings', [
            'sections' => $sections,
            'sectionMeta' => self::SECTIONS,
            'challenges' => $challenges,
            'genres' => $genres,
            'tags' => $tags,
            'collections' => $collections,
            'canManage' => PermissionService::can($this->adminUser(), PermissionService::SETTINGS_MANAGE),
            'canTaxonomy' => PermissionService::can($this->adminUser(), PermissionService::TAXONOMY_MANAGE),
        ]);
    }

    public function save($request): void
    {
        $this->requirePermission(PermissionService::SETTINGS_MANAGE);

        $body = $request->getBody();
        $pdo = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $known = $pdo->query('SELECT setting_key, type FROM settings')->fetchAll();
        $changed = [];

        foreach ($known as $row) {
            $key = (string) $row['setting_key'];

            if (!array_key_exists($key, $body) && $row['type'] !== 'bool') {
                continue;
            }

            $value = $row['type'] === 'bool'
                ? (isset($body[$key]) ? '1' : '0')
                : (string) $body[$key];

            $current = $pdo->prepare('SELECT value FROM settings WHERE setting_key = :k LIMIT 1');
            $current->execute([':k' => $key]);
            $previous = (string) $current->fetchColumn();

            if ($previous === $value) {
                continue;
            }

            $pdo->prepare('UPDATE settings SET value = :v, updated_at = :now WHERE setting_key = :k')
                ->execute([':v' => $value, ':now' => $now, ':k' => $key]);

            $changed[$key] = ['from' => $previous, 'to' => $value];
        }

        $policy = $pdo->prepare("SELECT value FROM settings WHERE setting_key = 'publication_policy' LIMIT 1");
        $policy->execute();
        $policyValue = (string) $policy->fetchColumn();
        $pdo->prepare("UPDATE settings SET value = :v WHERE setting_key = 'content_review_required'")
            ->execute([':v' => $policyValue === 'review' ? '1' : '0']);

        $this->audit('settings.update', 'settings', null, $changed);
        $this->redirectWith('/admin/settings', 'success', count($changed) . ' setting(s) updated.');
    }
}
