<?php

declare(strict_types=1);

namespace app\services;

use app\models\Admin;

class AdminSession
{
    private const KEY = 'admin_id';

    public static function login(Admin $admin): void
    {
        session()->set(self::KEY, (int) $admin->id);
    }

    public static function logout(): void
    {
        session()->remove(self::KEY);
    }

    public static function id(): ?int
    {
        $id = session()->get(self::KEY);
        return $id ? (int) $id : null;
    }

    public static function admin(): ?Admin
    {
        $id = self::id();
        if (!$id) {
            return null;
        }
        $admin = Admin::findOne(['id' => $id]);
        return $admin ?: null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }
}
