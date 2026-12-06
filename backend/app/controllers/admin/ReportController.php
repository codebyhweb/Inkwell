<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\services\ModerationService;
use app\services\PermissionService;
use core\Application;

class ReportController extends AdminController
{
    public function index($request): void
    {
        $this->requirePermission(PermissionService::REPORTS_VIEW);

        $body = $request->getBody();
        $status = (string) ($body['status'] ?? 'all');
        $target = (string) ($body['target'] ?? 'all');
        $q = trim((string) ($body['q'] ?? ''));

        $pdo = Application::$app->db->pdo;

        $sql = "SELECT r.uuid, r.target_type, r.target_id, r.reason, r.details, r.status,
                       r.decision, r.resolution_notes, r.created_at, r.handled_at,
                       rd.username AS reporter_name, ad.name AS handler_name,
                       s.title AS story_title, s.uuid AS story_uuid, s.moderation_status,
                       c.body AS comment_body, c.uuid AS comment_uuid,
                       rv.body AS review_body, rv.uuid AS review_uuid,
                       wr.pen_name AS target_writer, wr.uuid AS writer_uuid,
                       tr.username AS target_reader, tr.uuid AS reader_uuid
                FROM reports r
                LEFT JOIN readers rd ON rd.id = r.reporter_reader_id
                LEFT JOIN writers wrr ON wrr.id = r.reporter_writer_id
                LEFT JOIN admins ad ON ad.id = r.handled_by
                LEFT JOIN stories s ON s.id = r.target_id AND r.target_type = 'story'
                LEFT JOIN comments c ON c.id = r.target_id AND r.target_type = 'comment'
                LEFT JOIN reviews rv ON rv.id = r.target_id AND r.target_type = 'review'
                LEFT JOIN writers wr ON wr.id = r.target_id AND r.target_type = 'writer'
                LEFT JOIN readers tr ON tr.id = r.target_id AND r.target_type = 'reader'
                WHERE 1=1";
        $params = [];

        $statusMap = [
            'open' => 'open',
            'under_review' => 'investigating',
            'action_taken' => 'resolved',
            'dismissed' => 'dismissed',
        ];

        if (isset($statusMap[$status])) {
            $sql .= ' AND r.status = :st';
            $params[':st'] = $statusMap[$status];
        }

        if ($target !== 'all' && $target !== '') {
            $sql .= ' AND r.target_type = :tt';
            $params[':tt'] = $target;
        }

        if ($q !== '') {
            $sql .= ' AND (r.details LIKE :q1 OR r.reason LIKE :q2 OR s.title LIKE :q3 OR wr.pen_name LIKE :q4 OR tr.username LIKE :q5)';
            foreach ([1, 2, 3, 4, 5] as $i) {
                $params[':q' . $i] = '%' . $q . '%';
            }
        }

        $sql .= ' ORDER BY FIELD(r.status, \'open\', \'investigating\', \'resolved\', \'dismissed\'), r.id DESC LIMIT 300';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $reports = $stmt->fetchAll();

        foreach ($reports as &$report) {
            $report['target_label'] = $this->targetLabel($report);
        }
        unset($report);

        $counts = [
            'open' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
            'investigating' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'investigating'"),
            'resolved' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'resolved'"),
            'dismissed' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'dismissed'"),
        ];

        $targets = $pdo->query('SELECT DISTINCT target_type FROM reports ORDER BY target_type')->fetchAll(\PDO::FETCH_COLUMN);

        $this->view('admin/reports', [
            'reports' => $reports,
            'counts' => $counts,
            'status' => $status,
            'target' => $target,
            'q' => $q,
            'targets' => $targets,
            'canManage' => PermissionService::can($this->adminUser(), PermissionService::REPORTS_MANAGE),
        ]);
    }

    public function decide($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::REPORTS_MANAGE);

        $body = $request->getBody();
        $decision = (string) ($body['decision'] ?? '');
        $notes = trim((string) ($body['notes'] ?? ''));
        $action = (string) ($body['action'] ?? 'none');

        if (!in_array($decision, ['under_review', 'action_taken', 'dismissed', 'open'], true)) {
            $this->redirectWith('/admin/reports', 'error', 'Invalid decision.');
        }

        if (in_array($decision, ['action_taken', 'dismissed'], true) && $notes === '') {
            $this->redirectWith('/admin/reports', 'error', 'A reason is required when closing a report.');
        }

        $result = ModerationService::applyReportDecision($uuid, $decision, $notes, (int) $this->adminUser()->id, $action);
        if (!$result) {
            $this->redirectWith('/admin/reports', 'error', 'Report not found.');
        }

        $this->audit('report.' . $decision, (string) $result['target_type'], (int) $result['target_id'], ['notes' => $notes]);

        $this->redirectWith('/admin/reports', 'success', 'Report updated — ' . str_replace('_', ' ', $decision) . '.');
    }

    public function act($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::REPORTS_MANAGE);

        $body = $request->getBody();
        $action = (string) ($body['action'] ?? '');
        $reason = trim((string) ($body['reason'] ?? ''));
        $admin = $this->adminUser();

        if ($reason === '') {
            $this->redirectWith('/admin/reports', 'error', 'A reason is required for every moderation action.');
        }

        $pdo = Application::$app->db->pdo;
        $find = $pdo->prepare('SELECT * FROM reports WHERE uuid = :u LIMIT 1');
        $find->execute([':u' => $uuid]);
        $report = $find->fetch();
        if (!$report) {
            $this->redirectWith('/admin/reports', 'error', 'Report not found.');
        }

        $targetType = (string) $report['target_type'];
        $targetId = (int) $report['target_id'];
        $message = '';

        switch ($action) {
            case 'remove_content':
                $this->requirePermission(PermissionService::CONTENT_REMOVE);
                if ($targetType === 'story') {
                    $row = $pdo->prepare('SELECT uuid FROM stories WHERE id = :id LIMIT 1');
                    $row->execute([':id' => $targetId]);
                    $storyUuid = (string) $row->fetchColumn();
                    ModerationService::removeStory($storyUuid, $reason, (int) $admin->id, $uuid);
                    $message = 'Story removed and report closed.';
                } elseif ($targetType === 'comment') {
                    $row = $pdo->prepare('SELECT uuid FROM comments WHERE id = :id LIMIT 1');
                    $row->execute([':id' => $targetId]);
                    ModerationService::moderateComment((string) $row->fetchColumn(), (string) $admin->id, $reason, 'remove');
                    $message = 'Comment removed.';
                } elseif ($targetType === 'review') {
                    $row = $pdo->prepare('SELECT uuid FROM reviews WHERE id = :id LIMIT 1');
                    $row->execute([':id' => $targetId]);
                    ModerationService::moderateReview((string) $row->fetchColumn(), (string) $admin->id, $reason, 'remove');
                    $message = 'Review removed.';
                } else {
                    $message = 'This target type cannot be removed automatically.';
                }
                break;

            case 'warn':
                if ($targetType === 'writer') {
                    ModerationService::warn('writer', $targetId, $reason, (int) $admin->id, 'Writer warned');
                } elseif ($targetType === 'reader') {
                    ModerationService::warn('reader', $targetId, $reason, (int) $admin->id, 'Reader warned');
                } else {
                    $owner = $this->ownerOf($targetType, $targetId);
                    if ($owner !== null) {
                        ModerationService::warn($owner['type'], $owner['id'], $reason, (int) $admin->id, 'Owner warned');
                    }
                }
                $message = 'Warning issued.';
                break;

            case 'suspend':
                $this->requirePermission(PermissionService::USERS_SENSITIVE);
                $owner = $targetType === 'writer' || $targetType === 'reader'
                    ? ['type' => $targetType, 'id' => $targetId]
                    : $this->ownerOf($targetType, $targetId);

                if ($owner === null) {
                    $this->redirectWith('/admin/reports', 'error', 'Could not resolve the account behind this content.');
                }

                $table = $owner['type'] === 'writer' ? 'writers' : 'readers';
                $pdo->prepare("UPDATE $table SET status = 'suspended', updated_at = :u WHERE id = :id")
                    ->execute([':u' => date('Y-m-d H:i:s'), ':id' => (int) $owner['id']]);
                ModerationService::record($owner['type'], (int) $owner['id'], 'suspend', $reason, (int) $admin->id, 'account_suspended', 'Report action');
                $message = 'Account suspended.';
                break;

            default:
                $this->redirectWith('/admin/reports', 'error', 'Unknown moderation action.');
        }

        ModerationService::applyReportDecision($uuid, 'action_taken', $reason, (int) $admin->id, $action);
        $this->audit('moderation.' . $action, $targetType, $targetId, ['reason' => $reason]);

        $this->redirectWith('/admin/reports', 'success', $message . ' Report closed as action taken.');
    }

    public function setStatus($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::REPORTS_MANAGE);
        $status = (string) ($request->getBody()['status'] ?? 'resolved');

        $map = ['open' => 'open', 'under_review' => 'under_review', 'action_taken' => 'action_taken', 'dismissed' => 'dismissed'];
        if (!isset($map[$status])) {
            $this->redirectWith('/admin/reports', 'error', 'Invalid status.');
        }

        $result = ModerationService::applyReportDecision($uuid, $status, (string) ($request->getBody()['notes'] ?? ''), (int) $this->adminUser()->id);
        if (!$result) {
            $this->redirectWith('/admin/reports', 'error', 'Report not found.');
        }

        $this->audit('report.' . $status, (string) $result['target_type'], (int) $result['target_id']);
        $this->redirectWith('/admin/reports', 'success', 'Report status updated.');
    }

    private function targetLabel(array $report): string
    {
        return match ((string) $report['target_type']) {
            'story' => (string) ($report['story_title'] ?? ('Story #' . $report['target_id'])),
            'comment' => 'Comment: ' . mb_substr((string) ($report['comment_body'] ?? ''), 0, 60),
            'review' => 'Review: ' . mb_substr((string) ($report['review_body'] ?? ''), 0, 60),
            'writer' => (string) ($report['target_writer'] ?? ('Writer #' . $report['target_id'])),
            'reader' => (string) ($report['target_reader'] ?? ('Reader #' . $report['target_id'])),
            default => ucfirst((string) $report['target_type']) . ' #' . $report['target_id'],
        };
    }

    private function ownerOf(string $targetType, int $targetId): ?array
    {
        $pdo = Application::$app->db->pdo;

        return match ($targetType) {
            'comment' => $this->rowOwner($pdo, 'comments', $targetId),
            'review' => $this->rowOwner($pdo, 'reviews', $targetId),
            'story' => $this->storyOwner($pdo, $targetId),
            default => null,
        };
    }

    private function rowOwner(\PDO $pdo, string $table, int $id): ?array
    {
        $stmt = $pdo->prepare("SELECT owner_reader_id, owner_writer_id FROM $table WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if (!empty($row['owner_reader_id'])) {
            return ['type' => 'reader', 'id' => (int) $row['owner_reader_id']];
        }
        if (!empty($row['owner_writer_id'])) {
            return ['type' => 'writer', 'id' => (int) $row['owner_writer_id']];
        }
        return null;
    }

    private function storyOwner(\PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT writer_id FROM stories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $writerId = (int) $stmt->fetchColumn();
        return $writerId > 0 ? ['type' => 'writer', 'id' => $writerId] : null;
    }
}
