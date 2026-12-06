<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0002_content — Story content tables
 */
class m0002_content
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Genres / categories ------------------------------------------
        $schema->table('story_categories')
            ->id()
            ->uuid()
            ->foreignId('parent_id', true)->references('parent_id', 'story_categories', 'id', 'SET NULL')
            ->string('name')
            ->string('slug')->unique('slug')
            ->text('description')
            ->string('icon', 255, true)
            ->integer('sort_order')
            ->boolean('is_active', true)
            ->timestamps()
            ->create();

        // ---- Tags -----------------------------------------------------------
        $schema->table('story_tags')
            ->id()
            ->uuid()
            ->string('name')
            ->string('slug')->unique('slug')
            ->integer('usage_count')
            ->timestamps()
            ->create();

        // ---- Stories ---------------------------------------------------------
        // NOTE: must be created before story_tag_map — MySQL requires the
        // referenced table to exist when a foreign key is defined (SQLite
        // tolerated forward references; MySQL does not).
        $schema->table('stories')
            ->id()
            ->uuid()
            ->foreignId('writer_id')->references('writer_id', 'writers', 'id', 'CASCADE')
            ->foreignId('category_id', true)->references('category_id', 'story_categories', 'id', 'SET NULL')
            ->foreignId('language_id', true)->references('language_id', 'languages', 'id', 'SET NULL')
            ->string('title')
            ->string('subtitle', 255, true)
            ->text('description')
            ->string('cover', 500, true)
            ->string('status', 32)                // draft | published | archived
            ->string('completion_status', 16)     // ongoing | completed
            ->boolean('is_premium')
            ->string('age_rating', 16)            // all | teen | mature
            ->integer('views')
            ->integer('likes')
            ->decimal('avg_rating', '3,2')
            ->integer('rating_count')
            ->integer('word_count')
            ->integer('chapter_count')
            ->integer('bookmark_count')
            ->datetime('published_at')
            ->timestamps()
            ->index('writer_id')
            ->index('category_id')
            ->index('status')
            ->create();

        // ---- Many-to-many: stories <-> tags ---------------------------------
        $schema->table('story_tag_map')
            ->id()
            ->uuid()
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->foreignId('tag_id')->references('tag_id', 'story_tags', 'id', 'CASCADE')
            ->unique('story_id, tag_id')
            ->timestamps()
            ->create();

        // ---- Chapters ---------------------------------------------------------
        $schema->table('chapters')
            ->id()
            ->uuid()
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->integer('chapter_number')
            ->string('title', 255, true)
            ->text('content')
            ->integer('word_count')
            ->integer('reading_time_seconds')
            ->string('status', 16)                // draft | published | scheduled
            ->boolean('is_premium')
            ->integer('views')
            ->integer('likes')
            ->integer('comments_count')
            ->datetime('published_at')
            ->datetime('scheduled_at')
            ->unique('story_id, chapter_number')
            ->timestamps()
            ->index('story_id')
            ->create();

        // ---- Chapter views (analytics) ----------------------------------------
        $schema->table('chapter_views')
            ->id()
            ->uuid()
            ->foreignId('chapter_id')->references('chapter_id', 'chapters', 'id', 'CASCADE')
            ->actor()                             // viewer: reader/writer/admin
            ->string('ip', 64, true)
            ->string('user_agent', 500, true)
            ->integer('duration_seconds')
            ->datetime('viewed_at')
            ->timestamps()
            ->index('chapter_id')
            ->index('viewed_at')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        foreach (['chapter_views', 'chapters', 'stories', 'story_tag_map', 'story_tags', 'story_categories'] as $table) {
            $schema->table($table)->drop();
        }
    }
}
