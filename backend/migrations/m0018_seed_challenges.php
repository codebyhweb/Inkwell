<?php

declare(strict_types=1);

use core\Application;

class m0018_seed_challenges
{
    private const CHALLENGES = [
        [
            'title' => 'Thirty-Day Story Streak',
            'description' => 'Read something every day for thirty days straight. Consistency beats intensity.',
            'metric' => 'streak_days',
            'target' => 30,
            'unit' => 'days',
            'icon' => 'flame',
            'offset_start' => -20,
            'offset_end' => 25,
            'participants' => 412,
            'featured' => 1,
        ],
        [
            'title' => 'Finish Five',
            'description' => 'Complete five stories from start to finish this season.',
            'metric' => 'books_completed',
            'target' => 5,
            'unit' => 'books',
            'icon' => 'library',
            'offset_start' => -30,
            'offset_end' => 30,
            'participants' => 286,
            'featured' => 1,
        ],
        [
            'title' => 'One Hundred Chapters',
            'description' => 'A hundred chapters is a lot of worlds. See how far you get before the season ends.',
            'metric' => 'chapters_read',
            'target' => 100,
            'unit' => 'chapters',
            'icon' => 'book',
            'offset_start' => -7,
            'offset_end' => 38,
            'participants' => 174,
            'featured' => 0,
        ],
        [
            'title' => 'Wide Reader',
            'description' => 'Read across eight different genres. Variety keeps the reading muscle limber.',
            'metric' => 'genres_read',
            'target' => 8,
            'unit' => 'genres',
            'icon' => 'trending',
            'offset_start' => -14,
            'offset_end' => 21,
            'participants' => 98,
            'featured' => 0,
        ],
        [
            'title' => 'Five Hundred Minutes',
            'description' => 'Log five hundred minutes of reading time this month.',
            'metric' => 'reading_minutes',
            'target' => 500,
            'unit' => 'minutes',
            'icon' => 'clock',
            'offset_start' => -10,
            'offset_end' => 20,
            'participants' => 351,
            'featured' => 0,
        ],
    ];

    public function up(): void
    {
        $db = Application::$app->db->pdo;
        $now = date('Y-m-d H:i:s');

        foreach (self::CHALLENGES as $c) {
            $exists = $db->prepare('SELECT id FROM challenges WHERE title = :t LIMIT 1');
            $exists->execute([':t' => $c['title']]);
            if ($exists->fetchColumn()) {
                continue;
            }

            $starts = date('Y-m-d H:i:s', strtotime($c['offset_start'] . ' days'));
            $ends = date('Y-m-d H:i:s', strtotime($c['offset_end'] . ' days'));

            $db->prepare(
                "INSERT INTO challenges
                    (uuid, title, description, metric, target, unit, icon, starts_at, ends_at, participants_count, is_featured, created_at, updated_at)
                 VALUES
                    (:uuid, :title, :description, :metric, :target, :unit, :icon, '$starts', '$ends', :participants, :featured, '$now', '$now')"
            )->execute([
                ':uuid' => $this->uuid(),
                ':title' => $c['title'],
                ':description' => $c['description'],
                ':metric' => $c['metric'],
                ':target' => $c['target'],
                ':unit' => $c['unit'],
                ':icon' => $c['icon'],
                ':participants' => $c['participants'],
                ':featured' => $c['featured'],
            ]);
        }

        $this->joinDemoReaders($db, $now);
    }

    private function joinDemoReaders(\PDO $db, string $now): void
    {
        $readers = $db->query("SELECT id FROM readers WHERE email = 'amara@inkwell.test' LIMIT 1")->fetchColumn();
        if (!$readers) {
            return;
        }
        $readerId = (int) $readers;

        foreach (['Thirty-Day Story Streak', 'Finish Five', 'One Hundred Chapters'] as $title) {
            $stmt = $db->prepare('SELECT id FROM challenges WHERE title = :t LIMIT 1');
            $stmt->execute([':t' => $title]);
            $challengeId = $stmt->fetchColumn();
            if (!$challengeId) {
                continue;
            }

            $has = $db->prepare('SELECT id FROM challenge_participants WHERE challenge_id = :cid AND reader_id = :rid LIMIT 1');
            $has->execute([':cid' => $challengeId, ':rid' => $readerId]);
            if ($has->fetchColumn()) {
                continue;
            }

            $db->prepare(
                "INSERT INTO challenge_participants
                    (uuid, challenge_id, reader_id, progress, is_completed, completed_at, created_at, updated_at)
                 VALUES (:uuid, :cid, :rid, 0, 0, NULL, '$now', '$now')"
            )->execute([':uuid' => $this->uuid(), ':cid' => $challengeId, ':rid' => $readerId]);
        }
    }

    public function down(): void
    {
        $db = Application::$app->db->pdo;
        $db->exec('DELETE FROM challenge_participants');
        $db->exec('DELETE FROM challenges');
    }

    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }
}
