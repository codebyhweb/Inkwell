<?php

declare(strict_types=1);

namespace app\controllers\studio;

use app\models\Chapter;
use app\services\ContentSanitizer;
use core\Application;

class ChapterStudioController extends StudioController
{
    public function index(): void
    {
        $writer = $this->writer();
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT c.uuid, c.chapter_number, c.title, c.status, c.word_count, c.views, c.comments_count,
                    s.uuid AS story_uuid, s.title AS story_title
             FROM chapters c
             INNER JOIN stories s ON s.id = c.story_id
             WHERE s.writer_id = :w
             ORDER BY s.title ASC, c.chapter_number ASC'
        );
        $stmt->execute([':w' => (int) $writer->id]);

        $this->view('studio/chapters', ['chapters' => $stmt->fetchAll()]);
    }

    public function create($request, string $storyUuid): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $this->view('studio/chapter_form', [
            'story' => $story,
            'chapter' => null,
            'nextNumber' => $this->nextNumber((int) $story->id),
        ]);
    }

    public function store($request, string $storyUuid): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $body = $request->getBody();
        $title = ContentSanitizer::plain((string) ($body['title'] ?? ''));
        $content = ContentSanitizer::clean((string) ($body['content'] ?? ''));

        if ($title === '' || ContentSanitizer::plain($content) === '') {
            $this->redirectWith(
                '/studio/stories/' . $storyUuid . '/chapters/new',
                'error',
                'A chapter needs both a title and content.'
            );
        }

        $chapter = new Chapter();
        $chapter->story_id = (int) $story->id;
        $chapter->chapter_number = $this->nextNumber((int) $story->id);
        $chapter->title = $title;
        $chapter->content = $content;
        $chapter->content_format = ContentSanitizer::isHtml($content) ? 'html' : 'plain';
        $chapter->word_count = ContentSanitizer::wordCount($content);
        $chapter->reading_time_seconds = (int) ceil($chapter->word_count / 200) * 60;
        $chapter->status = $this->status($body);
        $chapter->published_at = $chapter->status === 'published' ? date('Y-m-d H:i:s') : null;
        $chapter->save();

        $this->recount((int) $story->id);

        $this->redirectWith('/studio/stories/' . $storyUuid, 'success', 'Chapter saved.');
    }

    public function edit($request, string $storyUuid, string $number): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $chapter = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => (int) $number]);
        if (!$chapter) {
            $this->redirectWith('/studio/stories/' . $storyUuid, 'error', 'Chapter not found.');
        }

        $this->view('studio/chapter_form', [
            'story' => $story,
            'chapter' => $chapter,
            'nextNumber' => (int) $chapter->chapter_number,
        ]);
    }

    public function update($request, string $storyUuid, string $number): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $chapter = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => (int) $number]);
        if (!$chapter) {
            $this->redirectWith('/studio/stories/' . $storyUuid, 'error', 'Chapter not found.');
        }

        $body = $request->getBody();
        $title = ContentSanitizer::plain((string) ($body['title'] ?? ''));
        $content = ContentSanitizer::clean((string) ($body['content'] ?? ''));

        if ($title === '' || ContentSanitizer::plain($content) === '') {
            $this->redirectWith(
                '/studio/stories/' . $storyUuid . '/chapters/' . $number . '/edit',
                'error',
                'A chapter needs both a title and content.'
            );
        }

        $chapter->title = $title;
        $chapter->content = $content;
        $chapter->content_format = ContentSanitizer::isHtml($content) ? 'html' : 'plain';
        $chapter->word_count = ContentSanitizer::wordCount($content);
        $chapter->reading_time_seconds = (int) ceil($chapter->word_count / 200) * 60;
        $chapter->status = $this->status($body);
        if ($chapter->status === 'published' && !$chapter->published_at) {
            $chapter->published_at = date('Y-m-d H:i:s');
        }
        $chapter->save();

        $this->recount((int) $story->id);

        $this->redirectWith('/studio/stories/' . $storyUuid, 'success', 'Chapter updated.');
    }

    public function autosave($request, string $storyUuid): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->fail('Story not found.', 404);
        }

        $body = $request->getBody();
        $number = (int) ($body['chapter_number'] ?? 0);
        $title = ContentSanitizer::plain((string) ($body['title'] ?? ''));
        $content = ContentSanitizer::clean((string) ($body['content'] ?? ''));

        $chapter = null;
        if ($number > 0) {
            $found = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => $number]);
            $chapter = $found ?: null;
        }

        if (!$chapter) {
            if ($title === '' || ContentSanitizer::plain($content) === '') {
                $this->fail('Nothing to save yet.', 422);
            }
            $chapter = new Chapter();
            $chapter->story_id = (int) $story->id;
            $chapter->chapter_number = $this->nextNumber((int) $story->id);
            $chapter->title = $title;
            $chapter->content = $content;
            $chapter->status = 'draft';
        } else {
            if ($title !== '') {
                $chapter->title = $title;
            }
            $chapter->content = $content;
        }

        $chapter->content_format = ContentSanitizer::isHtml((string) $chapter->content) ? 'html' : 'plain';
        $chapter->word_count = ContentSanitizer::wordCount((string) $chapter->content);
        $chapter->reading_time_seconds = (int) ceil($chapter->word_count / 200) * 60;
        $chapter->save();

        $this->recount((int) $story->id);

        $this->ok([
            'chapter_number' => (int) $chapter->chapter_number,
            'word_count' => (int) $chapter->word_count,
            'reading_time' => $this->readingTime((int) $chapter->reading_time_seconds),
        ], 'Draft saved.');
    }

    public function reorder($request, string $storyUuid): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->fail('Story not found.', 404);
        }

        $body = $request->getBody();
        $order = array_values(array_filter(array_map('intval', (array) ($body['order'] ?? []))));
        if ($order === []) {
            $this->fail('No chapter order supplied.', 422);
        }

        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT id FROM chapters WHERE story_id = :sid AND chapter_number = :n');
        $ids = [];
        foreach ($order as $number) {
            $stmt->execute([':sid' => (int) $story->id, ':n' => $number]);
            $id = $stmt->fetchColumn();
            if ($id) {
                $ids[] = (int) $id;
            }
        }

        if (count($ids) !== count($order)) {
            $this->fail('One of the chapters does not belong to this story.', 422);
        }

        $up = $db->prepare('UPDATE chapters SET chapter_number = :n WHERE id = :id');
        $offset = 1000;
        foreach ($ids as $index => $id) {
            $up->execute([':n' => $offset + $index + 1, ':id' => $id]);
        }
        foreach ($ids as $index => $id) {
            $up->execute([':n' => $index + 1, ':id' => $id]);
        }

        $this->recount((int) $story->id);

        $this->ok(['count' => count($ids)], 'Chapter order updated.');
    }

    public function publish($request, string $storyUuid, string $number): void
    {
        $this->setStatus($storyUuid, $number, 'published');
    }

    public function unpublish($request, string $storyUuid, string $number): void
    {
        $this->setStatus($storyUuid, $number, 'draft');
    }

    public function preview($request, string $storyUuid, string $number): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $chapter = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => (int) $number]);
        if (!$chapter) {
            $this->redirectWith('/studio/stories/' . $storyUuid, 'error', 'Chapter not found.');
        }

        $this->layout = 'studio';
        echo $this->render('studio/chapter_preview', [
            'story' => $story,
            'chapter' => $chapter,
            'writerName' => $this->writer()->pen_name,
            'writerEmail' => $this->writer()->email,
        ]);
        exit;
    }

    public function destroy($request, string $storyUuid, string $number): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $chapter = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => (int) $number]);
        if ($chapter) {
            $chapter->delete();
            $this->renumber((int) $story->id);
            $this->recount((int) $story->id);
        }

        $this->redirectWith('/studio/stories/' . $storyUuid, 'success', 'Chapter deleted.');
    }

    private function setStatus(string $storyUuid, string $number, string $status): void
    {
        $story = $this->ownStory($storyUuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $chapter = Chapter::findOne(['story_id' => (int) $story->id, 'chapter_number' => (int) $number]);
        if (!$chapter) {
            $this->redirectWith('/studio/stories/' . $storyUuid, 'error', 'Chapter not found.');
        }

        $chapter->status = $status;
        if ($status === 'published' && !$chapter->published_at) {
            $chapter->published_at = date('Y-m-d H:i:s');
        }
        $chapter->save();

        if ($status === 'published') {
            \app\services\NotificationService::notifyFollowersOfChapter(
                (int) $story->writer_id,
                (int) $story->id,
                (int) $chapter->chapter_number,
                (string) $story->title,
                (string) $chapter->title,
                (string) $story->uuid
            );
        }

        $this->recount((int) $story->id);

        $this->redirectWith(
            '/studio/stories/' . $storyUuid,
            'success',
            $status === 'published' ? 'Chapter published.' : 'Chapter unpublished.'
        );
    }

    private function renumber(int $storyId): void
    {
        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT id FROM chapters WHERE story_id = :sid ORDER BY chapter_number ASC, id ASC');
        $stmt->execute([':sid' => $storyId]);
        $up = $db->prepare('UPDATE chapters SET chapter_number = :n WHERE id = :id');
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $index => $id) {
            $up->execute([':n' => $index + 1, ':id' => (int) $id]);
        }
    }

    private function readingTime(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));
        return $minutes . ' min read';
    }

    private function recount(int $storyId): void
    {
        Application::$app->db->pdo->prepare(
            'UPDATE stories SET
                chapter_count = (SELECT COUNT(*) FROM chapters WHERE story_id = :s1),
                word_count = (SELECT COALESCE(SUM(word_count), 0) FROM chapters WHERE story_id = :s2),
                updated_at = :now
             WHERE id = :id'
        )->execute([
            ':s1' => $storyId,
            ':s2' => $storyId,
            ':now' => date('Y-m-d H:i:s'),
            ':id' => $storyId,
        ]);
    }

    private function nextNumber(int $storyId): int
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT COALESCE(MAX(chapter_number), 0) FROM chapters WHERE story_id = :sid');
        $stmt->execute([':sid' => $storyId]);
        return (int) $stmt->fetchColumn() + 1;
    }

    private function status(array $body): string
    {
        $value = (string) ($body['status'] ?? 'draft');
        return in_array($value, ['draft', 'published', 'scheduled'], true) ? $value : 'draft';
    }
}
