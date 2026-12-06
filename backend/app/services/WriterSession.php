<?php

declare(strict_types=1);

namespace app\services;

use app\models\Writer;

class WriterSession
{
    private const KEY = 'writer_id';

    public static function login(Writer $writer): void
    {
        session()->set(self::KEY, (int) $writer->id);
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

    public static function writer(): ?Writer
    {
        $id = self::id();
        if (!$id) {
            return null;
        }
        $writer = Writer::findOne(['id' => $id]);
        return $writer ?: null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }
}
