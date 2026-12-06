<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\services\PermissionService;
use core\Application;

class UserController extends AdminController
{
    private const TABLES = ['reader' => 'readers', 'writer' => 'writers', 'admin' => 'admins'];

    public function index($request): void
    {
        $this->requirePermission(PermissionService::USERS_VIEW);

        $body = $request->getBody();
        $kind = (string) ($body['type'] ?? 'reader');
        if (!isset(self::TABLES[$kind])) {
            $kind = 'reader';
        }
        $table = self::TABLES[$kind];
        $nameCol = $kind === 'reader' ? 'username' : ($kind === 'writer' ? 'pen_name' : 'name');

        $search = trim((string) ($body['q'] ?? ''));
        $status = (string) ($body['status'] ?? 'all');
        $sort = (string) ($body['sort'] ?? 'newest');

        $sql = "SELECT id, uuid, $nameCol AS name, email, status, created_at, last_login_at FROM $table WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND ($nameCol LIKE :q1 OR email LIKE :q2)";
            $params[':q1'] = '%' . $search . '%';
            $params[':q2'] = '%' . $search . '%';
        }

        if (in_array($status, ['active', 'suspended', 'banned'], true)) {
            $sql .= ' AND status = :st';
            $params[':st'] = $status;
        }

        $sql .= $sort === 'oldest' ? ' ORDER BY id ASC' : ' ORDER BY id DESC';
        $sql .= ' LIMIT 300';

        $stmt = Application::$app->db->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $pdo = Application::$app->db->pdo;

        if ($kind === 'admin') {
            foreach ($rows as &$row) {
                $row['role'] = $this->roleForAdminRow((int) $row['id']);
            }
            unset($row);
        }

        $summary = [
            'total' => $this->count("SELECT COUNT(*) FROM $table"),
            'active' => $this->count("SELECT COUNT(*) FROM $table WHERE status = 'active'"),
            'suspended' => $this->count("SELECT COUNT(*) FROM $table WHERE status = 'suspended'"),
            'banned' => $this->count("SELECT COUNT(*) FROM $table WHERE status = 'banned'"),
        ];

        $this->view('admin/users', [
            'kind' => $kind,
            'users' => $rows,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'summary' => $summary,
            'roles' => PermissionService::ROLES,
        ]);
    }

    public function show($request, string $kind, string $uuid): void
    {
        $this->requirePermission(PermissionService::USERS_VIEW);

        if (!isset(self::TABLES[$kind])) {
            $this->redirectWith('/admin/users', 'error', 'Unknown account type.');
        }

        $pdo = Application::$app->db->pdo;
        $table = self::TABLES[$kind];
        $stmt = $pdo->prepare("SELECT * FROM $table WHERE uuid = :u LIMIT 1");
        $stmt->execute([':u' => $uuid]);
        $account = $stmt->fetch();

        if (!$account) {
            $this->redirectWith('/admin/users?type=' . $kind, 'error', 'Account not found.');
        }

        unset($account['password'], $account['api_token'], $account['verification_token'], $account['reset_token']);

        $id = (int) $account['id'];
        $activity = [];
        $content = [];
        $reports = [];

        if ($kind === 'reader') {
            $stats = $pdo->prepare(
                'SELECT COUNT(*) AS books, COALESCE(SUM(read_time_seconds), 0) AS seconds
                 FROM reading_history WHERE reader_id = :r'
            );
            $stats->execute([':r' => $id]);
            $activity = $stats->fetch() ?: [];

            $c = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE owner_reader_id = :r');
            $c->execute([':r' => $id]);
            $activity['comments'] = (int) $c->fetchColumn();

            $rv = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE owner_reader_id = :r');
            $rv->execute([':r' => $id]);
            $activity['reviews'] = (int) $rv->fetchColumn();

            $rp = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE reporter_reader_id = :r');
            $rp->execute([':r' => $id]);
            $activity['reports_filed'] = (int) $rp->fetchColumn();
        } elseif ($kind === 'writer') {
            $content = $pdo->prepare(
                'SELECT uuid, title, status, views, chapter_count FROM stories WHERE writer_id = :w ORDER BY id DESC LIMIT 20'
            );
            $content->execute([':w' => $id]);
            $content = $content->fetchAll();

            $rv = $pdo->prepare(
                'SELECT COUNT(*) FROM reviews r INNER JOIN stories s ON s.id = r.story_id WHERE s.writer_id = :w'
            );
            $rv->execute([':w' => $id]);
            $activity['reviews_received'] = (int) $rv->fetchColumn();
        }

        $targets = ['reader' => 'reader', 'writer' => 'writer'];
        $rep = $pdo->prepare(
            'SELECT uuid, target_type, reason, status, created_at FROM reports
             WHERE target_type = :tt AND target_id = :tid ORDER BY id DESC LIMIT 20'
        );
        $rep->execute([':tt' => $targets[$kind] ?? $kind, ':tid' => $id]);
        $reports = $rep->fetchAll();

        $logs = $pdo->prepare(
            "SELECT action, entity_type, entity_id, new_value, created_at FROM audit_logs
             WHERE entity_type = :et AND entity_id = :eid ORDER BY id DESC LIMIT 25"
        );
        $logs->execute([':et' => $kind, ':eid' => $id]);

        $this->view('admin/user_detail', [
            'kind' => $kind,
            'account' => $account,
            'activity' => $activity,
            'content' => $content,
            'reports' => $reports,
            'logs' => $logs->fetchAll(),
            'role' => $kind === 'admin' ? $this->roleForAdminRow($id) : null,
            'roles' => PermissionService::ROLES,
            'permissions' => PermissionService::ALL,
            'permissionLabels' => PermissionService::LABELS,
            'roleDefaults' => PermissionService::ROLE_DEFAULTS,
        ]);
    }

    public function setStatus($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::USERS_MANAGE);

        $body = $request->getBody();
        $kind = (string) ($body['type'] ?? 'reader');
        $status = (string) ($body['status'] ?? '');
        $reason = trim((string) ($body['reason'] ?? ''));

        if (!isset(self::TABLES[$kind]) || !in_array($status, ['active', 'suspended', 'banned'], true)) {
            $this->redirectWith('/admin/users', 'error', 'Invalid request.');
        }

        if ($status !== 'active') {
            $this->requirePermission(PermissionService::USERS_SENSITIVE);
            if ($reason === '') {
                $this->redirectWith(
                    '/admin/users/' . $kind . '/' . $uuid,
                    'error',
                    'A reason is required when suspending or banning an account.'
                );
            }
        }

        $pdo = Application::$app->db->pdo;
        $table = self::TABLES[$kind];

        $find = $pdo->prepare("SELECT id FROM $table WHERE uuid = :u LIMIT 1");
        $find->execute([':u' => $uuid]);
        $id = (int) $find->fetchColumn();

        if ($id === 0) {
            $this->redirectWith('/admin/users?type=' . $kind, 'error', 'Account not found.');
        }

        $admin = $this->adminUser();
        if ($kind === 'admin' && $id === (int) $admin->id && $status !== 'active') {
            $this->redirectWith('/admin/users?type=admin', 'error', 'You cannot change your own access.');
        }

        $pdo->prepare("UPDATE $table SET status = :s, updated_at = :now WHERE id = :id")
            ->execute([':s' => $status, ':now' => date('Y-m-d H:i:s'), ':id' => $id]);

        $this->audit('user.status.' . $status, $kind, $id, ['reason' => $reason, 'status' => $status]);

        $this->redirectWith(
            '/admin/users/' . $kind . '/' . $uuid,
            'success',
            ucfirst($kind) . ' marked as ' . $status . '.'
        );
    }

    public function setRole($request, string $uuid): void
    {
        $this->requirePermission(PermissionService::ROLES_MANAGE);

        $body = $request->getBody();
        $role = (string) ($body['role'] ?? '');

        if (!isset(PermissionService::ROLES[$role])) {
            $this->redirectWith('/admin/users?type=admin', 'error', 'Unknown role.');
        }

        $pdo = Application::$app->db->pdo;
        $find = $pdo->prepare('SELECT id FROM admins WHERE uuid = :u LIMIT 1');
        $find->execute([':u' => $uuid]);
        $id = (int) $find->fetchColumn();

        if ($id === 0) {
            $this->redirectWith('/admin/users?type=admin', 'error', 'Admin not found.');
        }

        if ($id === (int) $this->adminUser()->id) {
            $this->redirectWith('/admin/users?type=admin', 'error', 'You cannot change your own role.');
        }

        PermissionService::setRole($id, $role);
        $this->audit('admin.role.' . $role, 'admin', $id, ['role' => $role]);

        $this->redirectWith('/admin/users?type=admin', 'success', 'Role updated.');
    }

    public function create($request): void
    {
        $this->requirePermission(PermissionService::ROLES_MANAGE);

        $body = $request->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $role = (string) ($body['role'] ?? 'moderator');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->redirectWith('/admin/users?type=admin', 'error', 'Name, a valid email and an 8+ character password are required.');
        }
        if (!isset(PermissionService::ROLES[$role])) {
            $role = 'moderator';
        }

        $pdo = Application::$app->db->pdo;
        $exists = $pdo->prepare('SELECT 1 FROM admins WHERE email = :e LIMIT 1');
        $exists->execute([':e' => $email]);
        if ($exists->fetchColumn()) {
            $this->redirectWith('/admin/users?type=admin', 'error', 'That email is already an admin.');
        }

        $now = date('Y-m-d H:i:s');
        $pdo->prepare(
            'INSERT INTO admins (uuid, name, email, password, permissions, status, created_at, updated_at)
             VALUES (:uuid, :name, :email, :pass, :role, :status, :c1, :c2)'
        )->execute([
            ':uuid' => $this->uuid4(),
            ':name' => $name,
            ':email' => $email,
            ':pass' => password_hash($password, PASSWORD_DEFAULT),
            ':role' => json_encode([
                'role' => $role,
                'permissions' => PermissionService::defaultFor($role),
            ], JSON_UNESCAPED_SLASHES),
            ':status' => 'active',
            ':c1' => $now,
            ':c2' => $now,
        ]);

        $this->audit('admin.create', 'admin', (int) $pdo->lastInsertId(), ['email' => $email, 'role' => $role]);
        $this->redirectWith('/admin/users?type=admin', 'success', 'Administrator created.');
    }

    private function roleForAdminRow(int $id): string
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT permissions FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $raw = (string) $stmt->fetchColumn();

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $role = $decoded['role'] ?? null;
            return is_string($role) && isset(PermissionService::ROLES[$role]) ? $role : 'admin';
        }

        return isset(PermissionService::ROLES[$raw]) ? $raw : 'admin';
    }
}
