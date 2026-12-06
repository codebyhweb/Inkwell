<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0003_engagement — Reader engagement tables
 */
class m0003_engagement
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Collections (reader-curated lists) -----------------------------
        $schema->table('collections')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->string('name')
            ->text('description')
            ->string('cover', 500, true)
            ->string('visibility', 16)            // public | private
            ->timestamps()
            ->create();

        // ---- Bookmarks (whole story or a specific chapter) --------------------
        $schema->table('bookmarks')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->foreignId('chapter_id', true)->references('chapter_id', 'chapters', 'id', 'CASCADE')
            ->string('note', 500, true)
            ->timestamps()
            ->unique('owner_reader_id, owner_writer_id, owner_admin_id, story_id, chapter_id')
            ->index('story_id')
            ->create();

        // ---- Favorites ----------------------------------------------------------
        $schema->table('favorites')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->timestamps()
            ->unique('owner_reader_id, owner_writer_id, owner_admin_id, story_id')
            ->create();

        // ---- Ratings (1-5 stars) --------------------------------------------------
        $schema->table('ratings')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->integer('value')                    // 1-5
            ->timestamps()
            ->unique('owner_reader_id, owner_writer_id, owner_admin_id, story_id')
            ->create();

        // ---- Reviews ---------------------------------------------------------------
        $schema->table('reviews')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->string('title', 255, true)
            ->text('body')
            ->integer('rating')                   // 1-5
            ->integer('helpful_count')
            ->timestamps()
            ->index('story_id')
            ->create();

        // ---- Comments (per story / per chapter, nestable) ---------------------------
        $schema->table('comments')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('story_id', true)->references('story_id', 'stories', 'id', 'CASCADE')
            ->foreignId('chapter_id', true)->references('chapter_id', 'chapters', 'id', 'CASCADE')
            ->foreignId('parent_id', true)->references('parent_id', 'comments', 'id', 'CASCADE')
            ->text('body')
            ->integer('likes')
            ->boolean('is_pinned')
            ->boolean('is_moderated')
            ->timestamps()
            ->index('story_id')
            ->index('chapter_id')
            ->create();

        // ---- Comment replies ---------------------------------------------------------
        $schema->table('comment_replies')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('comment_id')->references('comment_id', 'comments', 'id', 'CASCADE')
            ->foreignId('parent_id', true)->references('parent_id', 'comment_replies', 'id', 'CASCADE')
            ->text('body')
            ->integer('likes')
            ->boolean('is_moderated')
            ->timestamps()
            ->index('comment_id')
            ->create();

        // ---- Reactions (love | funny | sad | amazing | fire | clap) -----------------
        $schema->table('reactions')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->string('target_type', 16)           // story | chapter | comment | reply
            ->bigintCol('target_id')              // polymorphic — no FK possible
            ->string('reaction', 16)
            ->timestamps()
            ->unique('owner_reader_id, owner_writer_id, owner_admin_id, target_type, target_id, reaction')
            ->index('target_type, target_id')
            ->create();

        // ---- Follows (reader/writer follows a writer or reader) ----------------------
        $schema->table('follows')
            ->id()
            ->uuid()
            ->actor('follower_')
            ->foreignId('following_writer_id', true)->references('following_writer_id', 'writers', 'id', 'CASCADE')
            ->foreignId('following_reader_id', true)->references('following_reader_id', 'readers', 'id', 'CASCADE')
            ->timestamps()
            ->unique('follower_reader_id, follower_writer_id, follower_admin_id, following_writer_id, following_reader_id')
            ->index('following_writer_id')
            ->index('following_reader_id')
            ->create();

        // ---- Reading history (auto-saved scroll position) -----------------------------
        $schema->table('reading_history')
            ->id()
            ->uuid()
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
            ->foreignId('chapter_id', true)->references('chapter_id', 'chapters', 'id', 'CASCADE')
            ->integer('last_position')
            ->decimal('progress_percent', '5,2')
            ->integer('read_time_seconds')
            ->datetime('last_read_at')
            ->timestamps()
            ->unique('reader_id, story_id')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        $tables = [
            'reading_history', 'follows', 'reactions', 'comment_replies', 'comments',
            'reviews', 'ratings', 'favorites', 'bookmarks', 'collections',
        ];
        foreach ($tables as $table) {
            $schema->table($table)->drop();
        }
    }
}
