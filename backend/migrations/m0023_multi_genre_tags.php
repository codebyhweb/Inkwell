<?php

declare(strict_types=1);

use app\database\Schema;
use core\Application;

class m0023_multi_genre_tags
{
    private const NEW_CATEGORIES = [
        ['Short Stories', 'short-stories', 24],
        ['Folklore and Mythology', 'folklore-and-mythology', 25],
        ['Nonfiction', 'nonfiction', 26],
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $schema = Schema::make(Application::$app->db);
        $now = date('Y-m-d H:i:s');

        $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!$this->hasTable($db, $driver, 'story_genre_map')) {
            $schema->table('story_genre_map')
                ->id()
                ->uuid()
                ->foreignId('story_id')->references('story_id', 'stories', 'id', 'CASCADE')
                ->foreignId('category_id')->references('category_id', 'story_categories', 'id', 'CASCADE')
                ->integer('sort_order')
                ->timestamps()
                ->unique('story_id, category_id')
                ->index('category_id')
                ->create();
        }

        foreach (self::NEW_CATEGORIES as [$name, $slug, $order]) {
            $exists = $db->prepare('SELECT id FROM story_categories WHERE slug = :s LIMIT 1');
            $exists->execute([':s' => $slug]);
            if ($exists->fetchColumn()) {
                continue;
            }

            $db->prepare(
                "INSERT INTO story_categories (uuid, parent_id, name, slug, description, icon, sort_order, is_active, created_at, updated_at)
                 VALUES (:uuid, NULL, :name, :slug, :desc, NULL, :ord, 1, :created_at, :updated_at)"
            )->execute([
                ':uuid' => $this->uuid(),
                ':name' => $name,
                ':slug' => $slug,
                ':desc' => $name . ' stories on Readora.',
                ':ord' => $order,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $db->prepare("UPDATE story_categories SET name = 'Science Fiction' WHERE slug = 'sci-fi'")->execute();
        $db->prepare("UPDATE story_categories SET name = 'Historical Fiction' WHERE slug = 'historical'")->execute();
        $db->prepare("UPDATE story_categories SET name = 'Children''s Stories' WHERE slug = 'children-s'")->execute();
        $db->prepare("UPDATE story_categories SET name = 'African Literature' WHERE slug = 'african-stories'")->execute();
        $db->prepare("UPDATE story_categories SET name = 'Educational Content' WHERE slug = 'educational'")->execute();
        $db->prepare("UPDATE story_categories SET name = 'Personal Development' WHERE slug = 'self-help'")->execute();

        $this->backfillGenres($db, $now);
    }

    private function backfillGenres(\PDO $db, string $now): void
    {
        $stories = $db->query('SELECT id, category_id FROM stories WHERE category_id IS NOT NULL')->fetchAll();

        $insert = $db->prepare(
            "INSERT IGNORE INTO story_genre_map (uuid, story_id, category_id, sort_order, created_at, updated_at)
             VALUES (:uuid, :sid, :cid, 0, :created_at, :updated_at)"
        );

        foreach ($stories as $s) {
            $insert->execute([
                ':uuid' => $this->uuid(),
                ':sid' => $s['id'],
                ':cid' => $s['category_id'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }
    }

    private function hasTable(\PDO $db, string $driver, string $table): bool
    {
        if ($driver === 'mysql') {
            $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t');
            $stmt->execute([':t' => $table]);
            return (int) $stmt->fetchColumn() > 0;
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = :t");
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DROP TABLE IF EXISTS story_genre_map');
        foreach (self::NEW_CATEGORIES as [, $slug]) {
            $db->prepare('DELETE FROM story_categories WHERE slug = :s')->execute([':s' => $slug]);
        }
    }

    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
