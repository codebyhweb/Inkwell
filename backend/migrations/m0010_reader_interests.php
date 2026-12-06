<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0010_reader_interests
 * ----------------------
 * Reader genre preferences (picked on the post-signup Interests screen).
 * Drives the "Recommended for You" feed.
 */
class m0010_reader_interests
{
    public function up(): void
    {
        $schema = Schema::make(Application::$app->db);
        $schema->table('reader_interests')
            ->id()
            ->uuid()
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->foreignId('category_id')->references('category_id', 'story_categories', 'id', 'CASCADE')
            ->unique('reader_id, category_id')
            ->timestamps()
            ->create();
    }

    public function down(): void
    {
        Schema::make(Application::$app->db)->table('reader_interests')->drop();
    }
}
