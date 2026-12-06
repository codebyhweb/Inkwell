<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

class Chapter extends DbModel
{
    public int $story_id = 0;
    public int $chapter_number = 0;
    public ?string $title = null;
    public ?string $content = null;
    public int $word_count = 0;
    public int $reading_time_seconds = 0;
    public string $status = 'draft';
    public int $is_premium = 0;
    public int $views = 0;
    public int $likes = 0;
    public int $comments_count = 0;
    public ?string $published_at = null;
    public ?string $scheduled_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'chapters';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'story_id', 'chapter_number', 'title', 'content', 'word_count',
            'reading_time_seconds', 'status', 'is_premium', 'views', 'likes', 'comments_count',
            'published_at', 'scheduled_at',
        ];
    }

    public function rules(): array
    {
        return [
            'story_id' => [self::RULE_REQUIRED],
            'content' => [self::RULE_REQUIRED],
        ];
    }
}
