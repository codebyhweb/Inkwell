<?php

declare(strict_types=1);

use core\Application;

class m0025_fix_tag_quality
{
    private const RENAMES = [
        'enemies-to-lovers' => 'Enemies to Lovers',
        'magic-system' => 'Magic System',
        'second-chance' => 'Second Chance',
        'royalty' => 'Royalty',
        'survival' => 'Survival',
        'epistolary' => 'Epistolary',
        'found-family' => 'Found Family',
        'morally-grey' => 'Morally Grey',
        'small-town' => 'Small Town',
        'time-travel' => 'Time Travel',
        'unreliable-narrator' => 'Unreliable Narrator',
        'urban-fantasy' => 'Urban Fantasy',
        'dark-fantasy' => 'Dark Fantasy',
        'friends-to-lovers' => 'Friends to Lovers',
        'plot-twist' => 'Plot Twist',
        'revenge' => 'Revenge',
        'dragons' => 'Dragons',
        'dystopia' => 'Dystopia',
        'cozy' => 'Cozy',
        'angst' => 'Angst',
    ];

    private const DUPLICATES = [
        'slowburn' => 'slow-burn',
        'academia' => 'dark-academia',
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;

        foreach (self::DUPLICATES as $dupe => $keep) {
            $dupeStmt = $db->prepare('SELECT id FROM story_tags WHERE slug = :s LIMIT 1');
            $dupeStmt->execute([':s' => $dupe]);
            $dupeId = $dupeStmt->fetchColumn();

            $keepStmt = $db->prepare('SELECT id FROM story_tags WHERE slug = :s LIMIT 1');
            $keepStmt->execute([':s' => $keep]);
            $keepId = $keepStmt->fetchColumn();

            if (!$dupeId || !$keepId) {
                continue;
            }

            $now = date('Y-m-d H:i:s');
            $db->prepare(
                'INSERT IGNORE INTO story_tag_map (uuid, story_id, tag_id, created_at, updated_at)
                 SELECT :uuid, story_id, :keep, :created_at, :updated_at FROM story_tag_map WHERE tag_id = :dupe'
            )->execute([
                ':uuid' => $this->uuid(),
                ':keep' => $keepId,
                ':created_at' => $now,
                ':updated_at' => $now,
                ':dupe' => $dupeId,
            ]);

            $db->prepare('DELETE FROM story_tag_map WHERE tag_id = :id')->execute([':id' => $dupeId]);
            $db->prepare('DELETE FROM story_tags WHERE id = :id')->execute([':id' => $dupeId]);
        }

        $rename = $db->prepare('UPDATE story_tags SET name = :name, updated_at = :now WHERE slug = :slug');
        foreach (self::RENAMES as $slug => $name) {
            $rename->execute([':name' => $name, ':now' => date('Y-m-d H:i:s'), ':slug' => $slug]);
        }

        $db->exec('UPDATE story_tags t SET usage_count = (SELECT COUNT(*) FROM story_tag_map m WHERE m.tag_id = t.id)');
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('UPDATE story_tags t SET usage_count = (SELECT COUNT(*) FROM story_tag_map m WHERE m.tag_id = t.id)');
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
