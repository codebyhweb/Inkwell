<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\controllers\ApiController;
use app\models\Admin;
use app\services\AdminSession;
use core\Application;

abstract class AdminController extends ApiController
{
    protected function adminUser(): Admin
    {
        $admin = AdminSession::admin();
        if (!$admin) {
            header('Location: /admin/login');
            exit;
        }
        return $admin;
    }

    protected function requirePermission(string $permission): Admin
    {
        $admin = $this->adminUser();
        $can = fn(string $p): bool => \app\services\PermissionService::can($admin, $p);
        \app\services\AdminContext::set($admin, $can);

        if (!$can($permission)) {
            http_response_code(403);
            $this->layout = 'admin';
            echo $this->render('admin/forbidden', [
                'permission' => $permission,
                'adminName' => $admin->name,
                'adminEmail' => $admin->email,
                'adminRole' => \app\services\PermissionService::roleOf($admin),
                'adminCan' => $can,
                'openReports' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
            ]);
            exit;
        }
        return $admin;
    }

    protected function view(string $template, array $params = []): never
    {
        $admin = $this->adminUser();

        \app\services\AdminContext::set(
            $admin,
            fn(string $permission): bool => \app\services\PermissionService::can($admin, $permission)
        );

        $this->layout = 'admin';
        echo $this->render($template, $params + [
            'adminName' => $admin->name,
            'adminEmail' => $admin->email,
            'adminRole' => \app\services\PermissionService::roleOf($admin),
            'adminCan' => fn(string $permission): bool => \app\services\PermissionService::can($admin, $permission),
            'openReports' => $this->count("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
        ]);
        exit;
    }

    protected function redirectWith(string $path, string $type, string $message): never
    {
        session()->setFlash($type, $message);
        header('Location: ' . $path);
        exit;
    }

    protected function count(string $sql, array $params = []): int
    {
        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    protected function audit(string $action, string $entityType, ?int $entityId = null, ?array $detail = null): void
    {
        $admin = AdminSession::admin();
        if (!$admin) {
            return;
        }

        Application::$app->db->pdo->prepare(
            'INSERT INTO audit_logs (uuid, actor_admin_id, actor_reader_id, actor_writer_id, action, entity_type, entity_id, new_value, ip, created_at)
             VALUES (:uuid, :aid, NULL, NULL, :action, :etype, :eid, :detail, :ip, :created_at)'
        )->execute([
            ':uuid' => $this->uuid4(),
            ':aid' => (int) $admin->id,
            ':action' => $action,
            ':etype' => $entityType,
            ':eid' => $entityId,
            ':detail' => $detail === null ? null : json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function uuid4(): string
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
