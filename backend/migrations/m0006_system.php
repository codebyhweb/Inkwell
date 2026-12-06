<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

/**
 * m0006_system — Reports, settings, audit logs
 */
class m0006_system
{
    public function up(): void
    {
        $db = Application::$app->db;
        $schema = Schema::make($db);

        // ---- Reports (content / user moderation) -----------------------------------
        $schema->table('reports')
            ->id()
            ->uuid()
            ->actor('reporter_')
            ->string('target_type', 24)           // story | chapter | comment | reply | writer | reader
            ->bigintCol('target_id')              // polymorphic — no FK possible
            ->string('reason', 64)
            ->text('details')
            ->string('status', 16)                // open | investigating | resolved | dismissed
            ->foreignId('handled_by', true)->references('handled_by', 'admins', 'id', 'SET NULL')
            ->datetime('resolved_at')
            ->timestamps()
            ->index('status')
            ->index('target_type, target_id')
            ->create();

        // ---- Settings (key/value app configuration) ----------------------------------
        $schema->table('settings')
            ->id()
            ->uuid()
            ->string('setting_key')->unique('setting_key')
            ->text('value')
            ->string('setting_group', 64)
            ->string('type', 16)                  // string | int | bool | json
            ->boolean('is_public')
            ->timestamps()
            ->create();

        // ---- Audit logs -----------------------------------------------------------------
        $schema->table('audit_logs')
            ->id()
            ->uuid()
            ->actor('actor_')
            ->string('action', 64)
            ->string('entity_type', 64)
            ->bigintCol('entity_id', true)
            ->text('old_value')
            ->text('new_value')
            ->string('ip', 64, true)
            ->string('user_agent', 500, true)
            ->timestamp('created_at')
            ->index('entity_type, entity_id')
            ->index('created_at')
            ->create();
    }

    public function down(): void
    {
        $schema = Schema::make(Application::$app->db);
        foreach (['audit_logs', 'settings', 'reports'] as $table) {
            $schema->table($table)->drop();
        }
    }
}
