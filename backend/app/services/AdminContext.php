<?php

declare(strict_types=1);

namespace app\services;

use app\models\Admin;

class AdminContext
{
    private static ?Admin $admin = null;

    private static mixed $can = null;

    public static function set(Admin $admin, callable $can): void
    {
        self::$admin = $admin;
        self::$can = $can;
    }

    public static function admin(): ?Admin
    {
        return self::$admin;
    }

    public static function can(string $permission): bool
    {
        if (self::$can === null) {
            return true;
        }
        return (bool) (self::$can)($permission);
    }

    public static function role(): string
    {
        return self::$admin ? PermissionService::roleOf(self::$admin) : 'admin';
    }
}
