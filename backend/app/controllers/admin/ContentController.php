<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\services\ModerationService;
use app\services\PermissionService;
use core\Application;

class ContentController extends AdminController
{
    public function index($request): void
    {
        $this->requirePermission(PermissionService::CONTENT_VIEW);

        $body = $request->getBody();
        $status = (string) ($body['status'] ?? 'all');
        $moderation = (string) ($body['moderation'] ?? 'all');
        $q = trim((string) ($body['q'] ?? ''));
        $tab = (string) ($body['tab'] ?? 'stories');

        $pdo = Application::$app->db->pdo;

        $sql = 'SELECT s.uuid, s.title, s.status, s.views, s.is_featured, s.created_at,
                       s.moderation_status, s.removed_reason, s.moderated_at, s.writer_id,
                       s.chapter_count, s.avg_rating, w.pen_name, w.uuid AS writer_uuid, w.is_featured AS writer_featured
                FROM stories s LEFT JOIN writers w ON w.id = s.writer_id WHERE 1=1';
        $params = [];

        if (in_array($status, ['published', 'draft', 'scheduled', 'archived'], true)) {
            $sql .= ' AND s.status = :st';
            $params[':st'] = $status;
        }

        if (in_array($moderation, ['approved', 'pending', 'removed'], true)) {
            $sql .= ' AND s.moderation_status = :ms';
            $params[':ms'] = $moderation;
        }

        if ($q !== '') {
            $sql .= ' AND (s.title LIKE :q1 OR w.pen_name LIKE :q2)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
        }

        $sql .= ' ORDER BY s.id DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $chapters = [];
        if ($tab === 'chapters') {
            $csql = "SELECT c.uuid, c.title, c.chapter_number, c.status, c.views, c.moderation_status,
                            c.removed_reason, s.title AS story_title, s.uuid AS story_uuid
                     FROM chapters c INNER JOIN stories s ON s.id = c.story_id WHERE 1=1";
            $cparams = [];
            if ($q !== '') {
                $csql .= ' AND (c.title LIKE :q1 OR s.title LIKE :q2)';
                $cparams[':q1'] = '%' . $q . '%';
                $cparams[':q2'] = '%' . $q . '%';
            }
            if (in_array($moderation, ['approved', 'pending', 'removed'], true)) {
                $csql .= ' AND c.moderation_status = :ms';
                $cparams[':ms'] = $moderation;
            }
            $csql .= ' ORDER BY c.id DESC LIMIT 200';
            $cstmt = $pdo->prepare($csql);
            $cstmt->execute($cparams);
            $chapters = $cstmt->fetchAll();
        }

        $featuredAuthors = $pdo->query(
            'SELECT uuid, pen_name, is_featured FROM writers WHERE is_featured = 1 ORDER BY pen_name'
        )->fetchAll();

        $featuredCollections = $pdo->query(
            "SELECT c.uuid, c.name, c.is_featured, r.username
             FROM collections c INNER JOIN readers r ON r.id = c.owner_reader_id
             WHERE c.is_featured = 1 ORDER BY c.name LIMIT 40"
        )->fetchAll();

        $policy = ModerationService::publicationPolicy();

        $this->view('admin/content', [
            'tab' => $tab,
            'status' => $status,
            'moderation' => $moderation,
            'q' => $q,
            'stories' => $stmt->fetchAll(),
            'chapters' => $chapters,
            'featuredAuthors' => $featuredAuthors,
            'featuredCollections' => $featuredCollections,
            'policy' => $policy,
            'pendingCount' => $this->count("SELECT COUNT(*) FROM stories WHERE moderation_status = 'pending'"),
            'removedCount' => $this->count("SELECT COUNT(*) FROM stories WHERE moderation_status = 'removed'"),
        ]);
    }

    public function show($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_VIEW);

        $story = ModerationService::storyByUuid($uuid);
        if (!$story) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $pdo = Application::$app->db->pdo;
        $id = (int) $story['id'];

        $chapters = $pdo->prepare(
            'SELECT id, uuid, chapter_number, title, status, moderation_status, removed_reason, word_count, views
             FROM chapters WHERE story_id = :sid ORDER BY chapter_number'
        );
        $chapters->execute([':sid' => $id]);

        $reports = $pdo->prepare(
            "SELECT uuid, target_type, target_id, reason, details, status, created_at, decision, resolution_notes
             FROM reports WHERE target_type = 'story' AND target_id = :sid ORDER BY id DESC"
        );
        $reports->execute([':sid' => $id]);

        $records = $pdo->prepare(
            "SELECT m.decision, m.reason, m.action_taken, m.created_at, ad.name AS admin_name
             FROM moderation_records m LEFT JOIN admins ad ON ad.id = m.admin_id
             WHERE m.target_type = 'story' AND m.target_id = :sid ORDER BY m.id DESC LIMIT 30"
        );
        $records->execute([':sid' => $id]);

        $this->view('admin/content_detail', [
            'story' => $story,
            'chapters' => $chapters->fetchAll(),
            'reports' => $reports->fetchAll(),
            'records' => $records->fetchAll(),
            'policy' => ModerationService::publicationPolicy(),
        ]);
    }

    public function moderate($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_MANAGE);

        $body = $request->getBody();
        $decision = (string) ($body['decision'] ?? '');
        $reason = trim((string) ($body['reason'] ?? ''));

        if (!in_array($decision, ['approve', 'reject'], true)) {
            $this->redirectWith('/admin/content', 'error', 'Invalid moderation decision.');
        }

        if ($decision === 'reject' && $reason === '') {
            $this->redirectWith('/admin/content/' . $uuid, 'error', 'A reason is required to reject content.');
        }

        $result = ModerationService::moderateStory($uuid, $decision, $reason, (int) $this->adminUser()->id);
        if (!$result) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $this->audit('story.moderation.' . $decision, 'story', $result['id'], ['reason' => $reason]);
        $this->redirectWith('/admin/content/' . $uuid, 'success', 'Story ' . ($decision === 'approve' ? 'approved' : 'sent back for review') . '.');
    }

    public function remove($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_REMOVE);

        $body = $request->getBody();
        $reason = trim((string) ($body['reason'] ?? ''));
        $reportUuid = (string) ($body['report_uuid'] ?? '');

        if ($reason === '') {
            $this->redirectWith('/admin/content/' . $uuid, 'error', 'A reason is required to remove content.');
        }

        $result = ModerationService::removeStory($uuid, $reason, (int) $this->adminUser()->id, $reportUuid ?: null);
        if (!$result) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $this->audit('story.remove', 'story', $result['id'], ['reason' => $reason]);
        $this->redirectWith('/admin/content', 'success', 'Story removed from public view.');
    }

    public function restore($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_REMOVE);

        $result = ModerationService::restoreStory($uuid, (int) $this->adminUser()->id);
        if (!$result) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $this->audit('story.restore', 'story', $result['id']);
        $this->redirectWith('/admin/content/' . $uuid, 'success', 'Story restored.');
    }

    public function removeChapter($request, string $uuid, string $chapterUuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_REMOVE);

        $body = $request->getBody();
        $reason = trim((string) ($body['reason'] ?? ''));
        if ($reason === '') {
            $this->redirectWith('/admin/content/' . $uuid, 'error', 'A reason is required to remove a chapter.');
        }

        $ok = ModerationService::removeChapter($chapterUuid, $reason, (int) $this->adminUser()->id);
        if (!$ok) {
            $this->redirectWith('/admin/content/' . $uuid, 'error', 'Chapter not found.');
        }

        $this->audit('chapter.remove', 'chapter', $ok, ['reason' => $reason]);
        $this->redirectWith('/admin/content/' . $uuid, 'success', 'Chapter removed.');
    }

    public function feature($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_MANAGE);

        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id, is_featured FROM stories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $next = (int) $row['is_featured'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE stories SET is_featured = :f, updated_at = :now WHERE id = :id')
            ->execute([':f' => $next, ':now' => date('Y-m-d H:i:s'), ':id' => $row['id']]);

        $this->audit($next ? 'story.feature' : 'story.unfeature', 'story', (int) $row['id']);
        $this->redirectWith('/admin/content', 'success', $next ? 'Story featured.' : 'Story unfeatured.');
    }

    public function featureAuthor($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_MANAGE);

        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id, is_featured FROM writers WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->redirectWith('/admin/content?tab=authors', 'error', 'Author not found.');
        }

        $next = (int) $row['is_featured'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE writers SET is_featured = :f, updated_at = :now WHERE id = :id')
            ->execute([':f' => $next, ':now' => date('Y-m-d H:i:s'), ':id' => $row['id']]);

        $this->audit($next ? 'author.feature' : 'author.unfeature', 'writer', (int) $row['id']);
        $this->redirectWith('/admin/content?tab=authors', 'success', $next ? 'Author featured.' : 'Author unfeatured.');
    }

    public function featureCollection($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_MANAGE);

        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id, is_featured FROM collections WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->redirectWith('/admin/content?tab=collections', 'error', 'Collection not found.');
        }

        $next = (int) $row['is_featured'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE collections SET is_featured = :f, updated_at = :now WHERE id = :id')
            ->execute([':f' => $next, ':now' => date('Y-m-d H:i:s'), ':id' => $row['id']]);

        $this->audit($next ? 'collection.feature' : 'collection.unfeature', 'collection', (int) $row['id']);
        $this->redirectWith('/admin/content?tab=collections', 'success', $next ? 'Collection featured.' : 'Collection unfeatured.');
    }

    public function setStatus($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::CONTENT_MANAGE);

        $status = (string) ($request->getBody()['status'] ?? '');
        if (!in_array($status, ['published', 'draft'], true)) {
            $this->redirectWith('/admin/content', 'error', 'Invalid status.');
        }

        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id FROM stories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $id = $stmt->fetchColumn();

        if (!$id) {
            $this->redirectWith('/admin/content', 'error', 'Story not found.');
        }

        $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
        $pdo->prepare('UPDATE stories SET status = :s, published_at = COALESCE(published_at, :p), updated_at = :now WHERE id = :id')
            ->execute([':s' => $status, ':p' => $publishedAt, ':now' => date('Y-m-d H:i:s'), ':id' => $id]);

        $this->audit('story.status.' . $status, 'story', (int) $id);
        $this->redirectWith('/admin/content', 'success', 'Story status updated.');
    }
}
