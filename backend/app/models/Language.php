<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

class Language extends DbModel
{
    public string $name = '';
    public string $code = '';
    public ?string $native_name = null;
    public int $is_active = 1;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'languages';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return ['uuid', 'name', 'code', 'native_name', 'is_active'];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'code' => [self::RULE_REQUIRED],
        ];
    }
}
