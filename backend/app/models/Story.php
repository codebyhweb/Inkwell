<?php

declare(strict_types=1);

namespace app\models;

use core\DbModel;

class Story extends DbModel
{
    public int $writer_id = 0;
    public ?int $category_id = null;
    public ?int $language_id = null;
    public string $title = '';
    public ?string $subtitle = null;
    public ?string $description = null;
    public ?string $cover = null;
    public string $status = 'draft';
    public string $completion_status = 'ongoing';
    public int $is_premium = 0;
    public string $age_rating = 'all';
    public int $views = 0;
    public int $likes = 0;
    public string $avg_rating = '0.00';
    public int $rating_count = 0;
    public int $word_count = 0;
    public int $chapter_count = 0;
    public int $bookmark_count = 0;
    public int $is_featured = 0;
    public string $trending_score = '0';
    public ?string $published_at = null;
    public ?string $updated_at = null;
    public string $visibility = 'draft';
    public ?string $archived_at = null;
    public int $copyright_declared = 0;

    public static function tableName(): string
    {
        return 'stories';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'writer_id', 'category_id', 'language_id', 'title', 'subtitle', 'description',
            'cover', 'status', 'completion_status', 'is_premium', 'age_rating', 'views', 'likes',
            'avg_rating', 'rating_count', 'word_count', 'chapter_count', 'bookmark_count',
            'is_featured', 'trending_score', 'published_at',
            'visibility', 'archived_at', 'copyright_declared',
        ];
    }

    public function rules(): array
    {
        return [
            'title' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 255]],
            'writer_id' => [self::RULE_REQUIRED],
        ];
    }
}
