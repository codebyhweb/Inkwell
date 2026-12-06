<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0028_library_lists
{
    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $schema = Schema::make(Application::$app->db);

        if (!$this->hasTable($db, 'collection_items')) {
            $schema->table('collection_items')
                ->id()
                ->uuid()
                ->foreignId('collection_id')->references('collection_id', 'collections', 'id', 'CASCADE')
                ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
                ->integer('sort_order')
                ->timestamps()
                ->unique('collection_id, story_id')
                ->index('story_id')
                ->create();
        }

        if (!$this->hasTable($db, 'reading_progress_log')) {
            $schema->table('reading_progress_log')
                ->id()
                ->uuid()
                ->foreignId('reader_id')->references('reader_id', 'readers', 'id', 'CASCADE')
                ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
                ->integer('chapter_number')
                ->decimal('progress_percent', '5,2')
                ->string('device', 64, true)
                ->integer('client_updated_at')
                ->timestamps()
                ->index('reader_id, story_id')
                ->create();
        }

        $this->addColumnIfMissing($db, 'stories', 'copyright_declared', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumnIfMissing($db, 'stories', 'archived_at', 'DATETIME NULL');
        $this->addColumnIfMissing($db, 'stories', 'visibility', "VARCHAR(16) NOT NULL DEFAULT 'draft'");
        $this->addColumnIfMissing($db, 'chapters', 'content_format', "VARCHAR(16) NOT NULL DEFAULT 'plain'");
    }

    private function addColumnIfMissing(\PDO $db, string $table, string $column, string $definition): void
    {
        if ($this->hasColumn($db, $table, $column)) {
            return;
        }
        $db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }

    private function hasColumn(\PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c'
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function hasTable(\PDO $db, string $table): bool
    {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t'
        );
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DROP TABLE IF EXISTS collection_items');
        $db->exec('DROP TABLE IF EXISTS reading_progress_log');
    }
}
