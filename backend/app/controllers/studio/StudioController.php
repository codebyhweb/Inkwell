<?php

declare(strict_types=1);

namespace app\controllers\studio;

use app\controllers\ApiController;
use app\services\WriterSession;
use core\Application;

class StudioController extends ApiController
{
    protected function writer(): \app\models\Writer
    {
        $writer = WriterSession::writer();
        if (!$writer) {
            header('Location: /studio/login');
            exit;
        }
        return $writer;
    }

    protected function view(string $template, array $params = []): never
    {
        $writer = $this->writer();

        $this->layout = 'studio';
        echo $this->render($template, $params + [
            'writerName' => $writer->pen_name,
            'writerEmail' => $writer->email,
        ]);
        exit;
    }

    protected function redirectWith(string $path, string $type, string $message): never
    {
        session()->setFlash($type, $message);
        header('Location: ' . $path);
        exit;
    }

    protected function ownStory(string $uuid): ?\app\models\Story
    {
        $writer = $this->writer();
        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story || (int) $story->writer_id !== (int) $writer->id) {
            return null;
        }
        return $story;
    }

    protected function uuid4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public function dashboard(): void
    {
        $writer = $this->writer();
        $db = Application::$app->db->pdo;
        $wid = (int) $writer->id;

        $count = function (string $sql, array $params = []) use ($db): int {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        };

        $sum = function (string $sql, array $params = []) use ($db): int {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        };

        $stats = [
            'stories' => $count('SELECT COUNT(*) FROM stories WHERE writer_id = :w', [':w' => $wid]),
            'published' => $count("SELECT COUNT(*) FROM stories WHERE writer_id = :w AND status = 'published'", [':w' => $wid]),
            'drafts' => $count("SELECT COUNT(*) FROM stories WHERE writer_id = :w AND status = 'draft'", [':w' => $wid]),
            'chapters' => $count('SELECT COUNT(*) FROM chapters c INNER JOIN stories s ON s.id = c.story_id WHERE s.writer_id = :w', [':w' => $wid]),
            'published_chapters' => $count(
                "SELECT COUNT(*) FROM chapters c INNER JOIN stories s ON s.id = c.story_id
                 WHERE s.writer_id = :w AND c.status = 'published'",
                [':w' => $wid]
            ),
            'views' => $sum('SELECT COALESCE(SUM(views),0) FROM stories WHERE writer_id = :w', [':w' => $wid]),
            'readers' => $count(
                'SELECT COUNT(DISTINCT h.reader_id) FROM reading_history h
                 INNER JOIN stories s ON s.id = h.story_id WHERE s.writer_id = :w',
                [':w' => $wid]
            ),
            'followers' => (int) ($writer->followers_count ?? 0),
            'comments' => $count(
                'SELECT COUNT(*) FROM comments c INNER JOIN stories s ON s.id = c.story_id
                 WHERE s.writer_id = :w AND c.created_at >= :since',
                [':w' => $wid, ':since' => date('Y-m-d H:i:s', strtotime('-30 days'))]
            ),
        ];

        $stmt = $db->prepare(
            'SELECT s.uuid, s.title, s.status, s.views, s.avg_rating, s.rating_count, s.chapter_count, s.updated_at
             FROM stories s WHERE s.writer_id = :w ORDER BY s.updated_at DESC, s.id DESC LIMIT 8'
        );
        $stmt->execute([':w' => $wid]);
        $stories = $stmt->fetchAll();

        $stmt = $db->prepare(
            'SELECT c.body, c.created_at, s.uuid AS story_uuid, s.title AS story_title,
                    COALESCE(NULLIF(r.username, \'\'), \'A reader\') AS reader_name
             FROM comments c
             INNER JOIN stories s ON s.id = c.story_id
             LEFT JOIN readers r ON r.id = c.owner_reader_id
             WHERE s.writer_id = :w AND c.is_moderated = 0
             ORDER BY c.created_at DESC, c.id DESC LIMIT 6'
        );
        $stmt->execute([':w' => $wid]);
        $comments = $stmt->fetchAll();

        $stmt = $db->prepare(
            'SELECT c.chapter_number, c.title, c.status, c.published_at, c.updated_at, s.title AS story_title
             FROM chapters c
             INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w
             ORDER BY COALESCE(c.published_at, c.updated_at) DESC, c.id DESC LIMIT 8'
        );
        $stmt->execute([':w' => $wid]);
        $activity = $stmt->fetchAll();

        $this->view('studio/dashboard', [
            'stats' => $stats,
            'stories' => $stories,
            'comments' => $comments,
            'activity' => $activity,
            'writer' => $writer,
        ]);
    }

    public function profile(): void
    {
        $writer = $this->writer();
        $this->view('studio/profile', ['writer' => $writer]);
    }

    public function saveProfile($request): void
    {
        $writer = $this->writer();
        $body = $request->getBody();

        $penName = trim((string) ($body['pen_name'] ?? ''));
        if ($penName === '') {
            $this->redirectWith('/studio/profile', 'error', 'Pen name is required.');
        }

        $writer->pen_name = $penName;
        $writer->display_name = trim((string) ($body['display_name'] ?? '')) ?: null;
        $writer->bio = trim((string) ($body['bio'] ?? '')) ?: null;
        $writer->website = trim((string) ($body['website'] ?? '')) ?: null;
        $writer->genre_focus = trim((string) ($body['genre_focus'] ?? '')) ?: null;
        $writer->save();

        $this->redirectWith('/studio/profile', 'success', 'Profile updated.');
    }
}
