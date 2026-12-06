<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

class StoryCategory extends DbModel
{
    public ?int $parent_id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $description = null;
    public ?string $icon = null;
    public int $sort_order = 0;
    public int $is_active = 1;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'story_categories';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return ['uuid', 'parent_id', 'name', 'slug', 'description', 'icon', 'sort_order', 'is_active'];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'slug' => [self::RULE_REQUIRED],
        ];
    }
}
