<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0005_gamification — Achievements, badges, streaks, notifications
 */
class m0005_gamification
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Achievements (unlockable milestones) ------------------------------
        $schema->table('achievements')
            ->id()
            ->uuid()
            ->string('name')
            ->string('slug')->unique('slug')
            ->text('description')
            ->string('icon', 255, true)
            ->integer('xp_reward')
            ->string('type', 24)                  // reader | writer
            ->timestamps()
            ->create();

        // ---- Badges -----------------------------------------------------------------
        $schema->table('badges')
            ->id()
            ->uuid()
            ->string('name')
            ->string('slug')->unique('slug')
            ->text('description')
            ->string('icon', 255, true)
            ->string('rarity', 16)                // common | rare | epic | legendary
            ->timestamps()
            ->create();

        // ---- Earned badges (polymorphic owner) --------------------------------------
        $schema->table('user_badges')
            ->id()
            ->uuid()
            ->actor('owner_')
            ->foreignId('badge_id')->references('badge_id', 'badges', 'id', 'CASCADE')
            ->boolean('is_featured')
            ->timestamps()
            ->unique('owner_reader_id, owner_writer_id, owner_admin_id, badge_id')
            ->create();

        // ---- Reading streaks ------------------------------------------------------------
        $schema->table('reading_streaks')
            ->id()
            ->uuid()
            ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
            ->integer('current_streak')
            ->integer('longest_streak')
            ->string('last_active_day', 16, true) // YYYY-MM-DD
            ->timestamps()
            ->unique('reader_id')
            ->create();

        // ---- Notifications ---------------------------------------------------------------
        $schema->table('notifications')
            ->id()
            ->uuid()
            ->actor('recipient_')                 // who receives it
            ->actor('actor_')                     // who triggered it (nullable)
            ->string('type', 32)                  // new_chapter | reply | follow | premium | etc
            ->text('data')                        // JSON payload
            ->string('url', 500, true)
            ->boolean('is_read')
            ->datetime('read_at')
            ->timestamps()
            ->index('recipient_reader_id')
            ->index('recipient_writer_id')
            ->index('recipient_admin_id')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        foreach (['notifications', 'reading_streaks', 'user_badges', 'badges', 'achievements'] as $table) {
            $schema->table($table)->drop();
        }
    }
}
