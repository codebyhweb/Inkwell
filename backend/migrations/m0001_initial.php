<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0001_initial — Identity tables
 * -------------------------------
 * Per product decision:
 *   - NO `users` table.
 *   - NO `roles` column anywhere — the table itself defines the account type.
 *   - Accounts live in three separate tables: admins, writers, readers.
 */
class m0001_initial
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Platform administrators ------------------------------------
        $schema->table('admins')
            ->id()
            ->uuid()
            ->string('name')
            ->string('email')->unique('email')
            ->string('phone', 32, true)->unique('phone')
            ->string('password', 255)
            ->string('avatar', 500, true)
            ->json('permissions', true)          // list of permission keys
            ->string('status', 32)               // active | suspended
            ->datetime('last_login_at')
            ->timestamps()
            ->create();

        // ---- Writers (authors / publishers) ------------------------------
        $schema->table('writers')
            ->id()
            ->uuid()
            ->string('pen_name')->unique('pen_name')
            ->string('display_name', 255, true)
            ->string('email')->unique('email')
            ->string('phone', 32, true)->unique('phone')
            ->string('password', 255)
            ->string('avatar', 500, true)
            ->text('bio')
            ->string('website', 500, true)
            ->string('genre_focus', 255, true)
            ->boolean('verified')
            ->string('status', 32)               // pending | active | suspended
            ->string('bank_name', 255, true)
            ->string('bank_account_name', 255, true)
            ->string('bank_account_number', 64, true)
            ->boolean('payout_enabled')
            ->decimal('total_earnings')
            ->integer('followers_count')
            ->datetime('last_login_at')
            ->timestamps()
            ->create();

        // ---- Readers (consumer accounts, formerly "users") ----------------
        $schema->table('readers')
            ->id()
            ->uuid()
            ->string('username')->unique('username')
            ->string('email')->unique('email')
            ->string('phone', 32, true)->unique('phone')
            ->string('password', 255)
            ->string('avatar', 500, true)
            ->text('bio')
            ->integer('xp')
            ->integer('level', 1)
            ->integer('coins')
            ->integer('streak')
            ->integer('total_reading_seconds')
            ->string('status', 32)               // active | suspended | banned
            ->datetime('last_login_at')
            ->timestamps()
            ->create();

        // ---- Languages (content language reference) ------------------------
        $schema->table('languages')
            ->id()
            ->uuid()
            ->string('name')
            ->string('code', 16)->unique('code')   // e.g. en, es, ha, yo
            ->string('native_name', 255, true)
            ->boolean('is_active', true)
            ->timestamps()
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        foreach (['languages', 'readers', 'writers', 'admins'] as $table) {
            $schema->table($table)->drop();
        }
    }
}
