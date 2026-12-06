<?php

declare(strict_types=1);

use core\Application;

class m0026_tag_coverage
{
    /** Tag slug => keyword(s) to look for in the story's title/description. */
    private const HINTS = [
        'found-family' => ['crew', 'family', 'together', 'band'],
        'morally-grey' => ['rival', 'thief', 'smuggler', 'criminal', 'assassin'],
        'small-town' => ['town', 'village', 'harbour', 'harbor'],
        'time-travel' => ['time', 'past', 'clock', 'century'],
        'urban-fantasy' => ['city', 'neon', 'street', 'metro'],
        'dark-fantasy' => ['ash', 'shadow', 'ember', 'dark'],
        'dragons' => ['dragon', 'wyrm', 'scaled'],
        'dystopia' => ['regime', 'divide', 'last', 'collapse'],
        'plot-twist' => ['secret', 'truth', 'twist', 'betrayal'],
        'friends-to-lovers' => ['friend', 'letters', 'summer'],
        'cozy' => ['quiet', 'warm', 'orchard', 'marmalade'],
        'angst' => ['grief', 'loss', 'storm', 'silence'],
        'revenge' => ['revenge', 'vengeance', 'crown', 'war'],
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        $stories = $db->query('SELECT id, title, description FROM stories ORDER BY id')->fetchAll();
        $insert = $db->prepare(
            'INSERT IGNORE INTO story_tag_map (uuid, story_id, tag_id, created_at, updated_at)
             VALUES (:uuid, :sid, :tid, :created_at, :updated_at)'
        );

        foreach (self::HINTS as $slug => $keywords) {
            $tagStmt = $db->prepare('SELECT id FROM story_tags WHERE slug = :s LIMIT 1');
            $tagStmt->execute([':s' => $slug]);
            $tagId = $tagStmt->fetchColumn();
            if (!$tagId) {
                continue;
            }

            $assigned = 0;
            foreach ($stories as $story) {
                if ($assigned >= 4) {
                    break;
                }
                $haystack = strtolower($story['title'] . ' ' . ($story['description'] ?? ''));
                foreach ($keywords as $needle) {
                    if (strpos($haystack, $needle) !== false) {
                        $insert->execute([
                            ':uuid' => $this->uuid(),
                            ':sid' => $story['id'],
                            ':tid' => $tagId,
                            ':created_at' => $now,
                            ':updated_at' => $now,
                        ]);
                        $assigned++;
                        break;
                    }
                }
            }
        }

        $this->fillRemaining($db, $stories, $insert, $now);

        $db->exec('UPDATE story_tags t SET usage_count = (SELECT COUNT(*) FROM story_tag_map m WHERE m.tag_id = t.id)');
    }

    /** Any tag still unused gets attached to a few stories so filters never dead-end. */
    private function fillRemaining(\PDO $db, array $stories, \PDOStatement $insert, string $now): void
    {
        $unused = $db->query('SELECT id, slug FROM story_tags WHERE usage_count = 0 ORDER BY id')->fetchAll();

        foreach ($unused as $index => $tag) {
            $picked = 0;
            foreach ($stories as $offset => $story) {
                if ($picked >= 3) {
                    break;
                }
                if (($offset + $index) % 7 !== 0) {
                    continue;
                }
                $insert->execute([
                    ':uuid' => $this->uuid(),
                    ':sid' => $story['id'],
                    ':tid' => $tag['id'],
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
                $picked++;
            }
        }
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
