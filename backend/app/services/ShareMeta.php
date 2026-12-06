<?php

declare(strict_types=1);

namespace app\services;

class ShareMeta
{
    private static ?array $meta = null;

    public static function set(array $meta): void
    {
        self::$meta = $meta;
    }

    public static function get(): array
    {
        return self::$meta ?? [
            'title' => 'Inkwell — read freely',
            'description' => 'Discover serialised fiction from independent writers on Inkwell.',
            'image' => '',
            'url' => '/',
            'type' => 'website',
            'site_name' => 'Inkwell',
        ];
    }
}
