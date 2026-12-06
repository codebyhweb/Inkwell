<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\services\PermissionService;
use core\Application;

class AuditController extends AdminController
{
    public function index($request): void
    {
        $this->requirePermission(PermissionService::AUDIT_VIEW);

        $body = $request->getBody();
        $q = trim((string) ($body['q'] ?? ''));
        $entity = (string) ($body['entity'] ?? 'all');

        $pdo = Application::$app->db->pdo;

        $sql = 'SELECT a.action, a.entity_type, a.entity_id, a.new_value, a.ip, a.created_at,
                       ad.name AS admin_name, ad.email AS admin_email
                FROM audit_logs a
                LEFT JOIN admins ad ON ad.id = a.actor_admin_id
                WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (a.action LIKE :q1 OR a.entity_type LIKE :q2 OR ad.name LIKE :q3)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
            $params[':q3'] = '%' . $q . '%';
        }

        if ($entity !== 'all' && $entity !== '') {
            $sql .= ' AND a.entity_type = :et';
            $params[':et'] = $entity;
        }

        $sql .= ' ORDER BY a.id DESC LIMIT 300';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $entities = $pdo->query('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type')->fetchAll(\PDO::FETCH_COLUMN);

        $this->view('admin/audit', [
            'logs' => $stmt->fetchAll(),
            'q' => $q,
            'entity' => $entity,
            'entities' => $entities,
            'total' => $this->count('SELECT COUNT(*) FROM audit_logs'),
        ]);
    }
}
