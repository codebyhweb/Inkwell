<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

class StoryTag extends DbModel
{
    public string $name = '';
    public string $slug = '';
    public int $usage_count = 0;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'story_tags';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return ['uuid', 'name', 'slug', 'usage_count'];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'slug' => [self::RULE_REQUIRED],
        ];
    }
}
