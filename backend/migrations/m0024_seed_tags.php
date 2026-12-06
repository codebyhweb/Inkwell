<?php

declare(strict_types=1);

use core\Application;

class m0024_seed_tags
{
    private const TAGS = [
        'enemies-to-lovers' => 'Enemies to Lovers',
        'slow-burn' => 'Slow Burn',
        'second-chance' => 'Second Chance',
        'strong-female-lead' => 'Strong Female Lead',
        'found-family' => 'Found Family',
        'magic-system' => 'Magic System',
        'dark-academia' => 'Dark Academia',
        'coming-of-age' => 'Coming of Age',
        'morally-grey' => 'Morally Grey',
        'unreliable-narrator' => 'Unreliable Narrator',
        'epistolary' => 'Epistolary',
        'small-town' => 'Small Town',
        'royalty' => 'Royalty',
        'survival' => 'Survival',
        'revenge' => 'Revenge',
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $ids = [];
        foreach (self::TAGS as $slug => $name) {
            $stmt = $db->prepare('SELECT id FROM story_tags WHERE slug = :s LIMIT 1');
            $stmt->execute([':s' => $slug]);
            $id = $stmt->fetchColumn();

            if (!$id) {
                $db->prepare(
                    "INSERT INTO story_tags (uuid, name, slug, usage_count, created_at, updated_at)
                     VALUES (:uuid, :name, :slug, 0, :created_at, :updated_at)"
                )->execute([
                    ':uuid' => $this->uuid(),
                    ':name' => $name,
                    ':slug' => $slug,
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
                $id = (int) $db->lastInsertId();
            }

            $ids[$slug] = (int) $id;
        }

        $stories = $db->query('SELECT id, title, category_id FROM stories ORDER BY id')->fetchAll();
        $pools = [
            ['slow-burn', 'second-chance', 'small-town'],
            ['magic-system', 'found-family', 'royalty'],
            ['dark-academia', 'unreliable-narrator', 'morally-grey'],
            ['enemies-to-lovers', 'strong-female-lead', 'revenge'],
            ['coming-of-age', 'found-family', 'survival'],
            ['epistolary', 'slow-burn', 'coming-of-age'],
        ];

        $map = $db->prepare(
            'INSERT IGNORE INTO story_tag_map (uuid, story_id, tag_id, created_at, updated_at)
             VALUES (:uuid, :sid, :tid, :created_at, :updated_at)'
        );

        foreach ($stories as $index => $story) {
            $pool = $pools[$index % count($pools)];
            $pick = [$pool[0], $pool[($index + 1) % count($pool)]];

            foreach ($pick as $slug) {
                if (!isset($ids[$slug])) {
                    continue;
                }
                $map->execute([
                    ':uuid' => $this->uuid(),
                    ':sid' => $story['id'],
                    ':tid' => $ids[$slug],
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
            }
        }

        $db->exec('UPDATE story_tags t SET usage_count = (SELECT COUNT(*) FROM story_tag_map m WHERE m.tag_id = t.id)');
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DELETE FROM story_tag_map');
        foreach (array_keys(self::TAGS) as $slug) {
            $db->prepare('DELETE FROM story_tags WHERE slug = :s')->execute([':s' => $slug]);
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
