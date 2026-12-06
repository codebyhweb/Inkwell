<?php

declare(strict_types=1);

namespace app\services;

use app\models\Admin;
use core\Application;

class PermissionService
{
    public const DASHBOARD = 'dashboard.view';
    public const USERS_VIEW = 'users.view';
    public const USERS_MANAGE = 'users.manage';
    public const USERS_SENSITIVE = 'users.sensitive';
    public const ROLES_MANAGE = 'roles.manage';
    public const CONTENT_VIEW = 'content.view';
    public const CONTENT_MANAGE = 'content.manage';
    public const CONTENT_REMOVE = 'content.remove';
    public const TAXONOMY_MANAGE = 'taxonomy.manage';
    public const REPORTS_VIEW = 'reports.view';
    public const REPORTS_MANAGE = 'reports.manage';
    public const SETTINGS_VIEW = 'settings.view';
    public const SETTINGS_MANAGE = 'settings.manage';
    public const AUDIT_VIEW = 'audit.view';

    public const ALL = [
        self::DASHBOARD,
        self::USERS_VIEW,
        self::USERS_MANAGE,
        self::USERS_SENSITIVE,
        self::ROLES_MANAGE,
        self::CONTENT_VIEW,
        self::CONTENT_MANAGE,
        self::CONTENT_REMOVE,
        self::TAXONOMY_MANAGE,
        self::REPORTS_VIEW,
        self::REPORTS_MANAGE,
        self::SETTINGS_VIEW,
        self::SETTINGS_MANAGE,
        self::AUDIT_VIEW,
    ];

    public const LABELS = [
        self::DASHBOARD => 'View dashboard',
        self::USERS_VIEW => 'View users',
        self::USERS_MANAGE => 'Suspend / restore accounts',
        self::USERS_SENSITIVE => 'Sensitive account actions (ban, delete)',
        self::ROLES_MANAGE => 'Manage roles & permissions',
        self::CONTENT_VIEW => 'View content',
        self::CONTENT_MANAGE => 'Manage content (publish, feature)',
        self::CONTENT_REMOVE => 'Remove content',
        self::TAXONOMY_MANAGE => 'Manage genres, tags & sections',
        self::REPORTS_VIEW => 'View reports',
        self::REPORTS_MANAGE => 'Resolve reports & issue warnings',
        self::SETTINGS_VIEW => 'View settings',
        self::SETTINGS_MANAGE => 'Change platform settings',
        self::AUDIT_VIEW => 'View audit logs',
    ];

    public const ROLES = [
        'super_admin' => 'Super admin — full access',
        'admin' => 'Administrator — operations without role management',
        'moderator' => 'Moderator — reports, content review, user suspension',
        'support' => 'Support — read-only with limited actions',
    ];

    public const ROLE_DEFAULTS = [
        'super_admin' => self::ALL,
        'admin' => [
            self::DASHBOARD,
            self::USERS_VIEW,
            self::USERS_MANAGE,
            self::CONTENT_VIEW,
            self::CONTENT_MANAGE,
            self::CONTENT_REMOVE,
            self::TAXONOMY_MANAGE,
            self::REPORTS_VIEW,
            self::REPORTS_MANAGE,
            self::SETTINGS_VIEW,
            self::SETTINGS_MANAGE,
            self::AUDIT_VIEW,
        ],
        'moderator' => [
            self::DASHBOARD,
            self::USERS_VIEW,
            self::USERS_MANAGE,
            self::CONTENT_VIEW,
            self::CONTENT_MANAGE,
            self::REPORTS_VIEW,
            self::REPORTS_MANAGE,
            self::AUDIT_VIEW,
        ],
        'support' => [
            self::DASHBOARD,
            self::USERS_VIEW,
            self::CONTENT_VIEW,
            self::REPORTS_VIEW,
        ],
    ];

    public static function roleOf(Admin $admin): string
    {
        $raw = trim((string) ($admin->permissions ?? ''));

        if (isset(self::ROLES[$raw])) {
            return $raw;
        }

        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $role = $decoded['role'] ?? null;
                if (is_string($role) && isset(self::ROLES[$role])) {
                    return $role;
                }
                if (in_array('*', $decoded, true) || in_array(self::ROLES_MANAGE, $decoded, true)) {
                    return 'super_admin';
                }
            }
        }

        if (str_contains($raw, self::ROLES_MANAGE) || $raw === '["*"]') {
            return 'super_admin';
        }

        return 'admin';
    }

    /** Explicit per-admin permission list: role defaults plus any granted extras. */
    public static function permissionsOf(Admin $admin): array
    {
        $raw = trim((string) ($admin->permissions ?? ''));

        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                if (in_array('*', $decoded, true)) {
                    return self::ALL;
                }
                if (isset($decoded['permissions']) && is_array($decoded['permissions'])) {
                    $explicit = array_values(array_filter($decoded['permissions'], 'is_string'));
                    if ($explicit !== []) {
                        return $explicit;
                    }
                    $role = $decoded['role'] ?? null;
                    if (is_string($role) && isset(self::ROLE_DEFAULTS[$role])) {
                        return self::ROLE_DEFAULTS[$role];
                    }
                }
            }
        }

        if (isset(self::ROLES[$raw])) {
            return self::ROLE_DEFAULTS[$raw];
        }

        if (str_contains($raw, '.')) {
            $explicit = array_values(array_filter(array_map('trim', explode(',', $raw))));
            if ($explicit !== []) {
                return $explicit;
            }
        }

        return self::ROLE_DEFAULTS[self::roleOf($admin)] ?? self::ROLE_DEFAULTS['admin'];
    }

    public static function can(Admin $admin, string $permission): bool
    {
        return in_array($permission, self::permissionsOf($admin), true);
    }

    public static function isSuper(Admin $admin): bool
    {
        return self::roleOf($admin) === 'super_admin';
    }

    public static function setRole(int $adminId, string $role, array $extra = []): void
    {
        if (!isset(self::ROLES[$role])) {
            return;
        }

        $permissions = self::ROLE_DEFAULTS[$role] ?? [];
        foreach ($extra as $permission) {
            if (in_array($permission, self::ALL, true) && !in_array($permission, $permissions, true)) {
                $permissions[] = $permission;
            }
        }

        self::persist($adminId, $role, $permissions);
    }

    /**
     * admins.permissions is a JSON column, so it stores {role, permissions}.
     */
    public static function persist(int $adminId, string $role, array $permissions): void
    {
        Application::$app->db->pdo->prepare('UPDATE admins SET permissions = :p, updated_at = :u WHERE id = :id')
            ->execute([
                ':p' => json_encode([
                    'role' => $role,
                    'permissions' => array_values($permissions),
                ], JSON_UNESCAPED_SLASHES),
                ':u' => date('Y-m-d H:i:s'),
                ':id' => $adminId,
            ]);
    }

    public static function defaultFor(string $role): array
    {
        return self::ROLE_DEFAULTS[$role] ?? [];
    }
}
