<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0019_book_clubs
{
    public function up(): void
    {
        $schema = Schema::make(Application::$app->db);

        $schema->table('book_clubs')
            ->id()
            ->uuid()
            ->string('name')
            ->string('slug')->unique('slug')
            ->text('description')
            ->string('cover', 500, true)
            ->foreignId('category_id', true)->references('category_id', 'story_categories', 'id', 'SET NULL')
            ->foreignId('current_story_id', true)->references('current_story_id', 'stories', 'id', 'SET NULL')
            ->foreignId('owner_writer_id', true)->references('owner_writer_id', 'writers', 'id', 'SET NULL')
            ->integer('members_count')
            ->string('visibility', 16)
            ->boolean('is_featured')
            ->timestamps()
            ->create();

        $schema->table('book_club_members')
            ->id()
            ->uuid()
            ->foreignId('club_id')->references('club_id', 'book_clubs', 'id', 'CASCADE')
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->string('role', 16)
            ->timestamps()
            ->unique('club_id, reader_id')
            ->index('reader_id')
            ->create();

        $schema->table('book_club_posts')
            ->id()
            ->uuid()
            ->foreignId('club_id')->references('club_id', 'book_clubs', 'id', 'CASCADE')
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->text('body')
            ->integer('likes')
            ->timestamps()
            ->index('club_id')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        $schema->table('book_club_posts')->drop();
        $schema->table('book_club_members')->drop();
        $schema->table('book_clubs')->drop();
    }
}
