<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0017_challenges
{
    public function up(): void
    {
        $schema = Schema::make(Application::$app->db);

        $schema->table('challenges')
            ->id()
            ->uuid()
            ->string('title')
            ->text('description')
            ->string('metric', 32)
            ->integer('target')
            ->string('unit', 24)
            ->string('icon', 255, true)
            ->datetime('starts_at')
            ->datetime('ends_at')
            ->integer('participants_count')
            ->boolean('is_featured')
            ->timestamps()
            ->create();

        $schema->table('challenge_participants')
            ->id()
            ->uuid()
            ->foreignId('challenge_id')->references('challenge_id', 'challenges', 'id', 'CASCADE')
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->integer('progress')
            ->boolean('is_completed')
            ->datetime('completed_at')
            ->timestamps()
            ->unique('challenge_id, reader_id')
            ->index('reader_id')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        $schema->table('challenge_participants')->drop();
        $schema->table('challenges')->drop();
    }
}
