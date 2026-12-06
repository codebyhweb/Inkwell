<?php

declare(strict_types=1);

namespace app\controllers\studio;

use app\models\Story;
use app\services\ContentSanitizer;
use core\Application;

class StoryStudioController extends StudioController
{
    public function index(): void
    {
        $writer = $this->writer();
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT uuid, title, status, completion_status, chapter_count, views, likes,
                    avg_rating, rating_count, word_count, updated_at, visibility, cover, copyright_declared
             FROM stories WHERE writer_id = :w ORDER BY updated_at DESC, id DESC'
        );
        $stmt->execute([':w' => (int) $writer->id]);

        $this->view('studio/stories', ['stories' => $stmt->fetchAll()]);
    }

    public function create(): void
    {
        $this->view('studio/story_form', [
            'story' => null,
            'categories' => $this->categories(),
            'tags' => $this->tags(),
            'languages' => $this->languages(),
            'selectedGenres' => [],
            'selectedTags' => [],
        ]);
    }

    public function store($request): void
    {
        $writer = $this->writer();
        $body = $request->getBody();

        $title = trim((string) ($body['title'] ?? ''));
        if ($title === '') {
            $this->redirectWith('/studio/stories/new', 'error', 'A title is required.');
        }

        $story = new Story();
        $story->writer_id = (int) $writer->id;
        $story->title = ContentSanitizer::plain($title);
        $story->subtitle = ContentSanitizer::plain((string) ($body['subtitle'] ?? '')) ?: null;
        $story->description = ContentSanitizer::clean((string) ($body['description'] ?? '')) ?: null;
        $story->category_id = ($body['category_id'] ?? '') !== '' ? (int) $body['category_id'] : null;
        $story->language_id = $this->language($body);
        $story->cover = trim((string) ($body['cover'] ?? '')) ?: null;
        $story->status = 'draft';
        $story->completion_status = $this->completion($body);
        $story->age_rating = $this->ageRating($body);
        $story->is_premium = isset($body['is_premium']) ? 1 : 0;
        $story->copyright_declared = isset($body['copyright_declared']) ? 1 : 0;
        $story->save();

        $this->syncGenres((int) $story->id, $body);
        $this->syncTags((int) $story->id, $body);

        $this->redirectWith('/studio/stories/' . $story->uuid, 'success', 'Story created. Add your first chapter.');
    }

    public function edit($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $this->view('studio/story_form', [
            'story' => $story,
            'categories' => $this->categories(),
            'tags' => $this->tags(),
            'languages' => $this->languages(),
            'selectedGenres' => $this->currentGenres((int) $story->id),
            'selectedTags' => $this->currentTags((int) $story->id),
        ]);
    }

    public function update($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $body = $request->getBody();
        $title = trim((string) ($body['title'] ?? ''));
        if ($title === '') {
            $this->redirectWith('/studio/stories/' . $uuid . '/edit', 'error', 'A title is required.');
        }

        $story->title = ContentSanitizer::plain($title);
        $story->subtitle = ContentSanitizer::plain((string) ($body['subtitle'] ?? '')) ?: null;
        $story->description = ContentSanitizer::clean((string) ($body['description'] ?? '')) ?: null;
        $story->category_id = ($body['category_id'] ?? '') !== '' ? (int) $body['category_id'] : null;
        $story->language_id = $this->language($body);
        $story->cover = trim((string) ($body['cover'] ?? '')) ?: null;
        $story->completion_status = $this->completion($body);
        $story->age_rating = $this->ageRating($body);
        $story->is_premium = isset($body['is_premium']) ? 1 : 0;
        $story->copyright_declared = isset($body['copyright_declared']) ? 1 : 0;
        $story->save();

        $this->syncGenres((int) $story->id, $body);
        $this->syncTags((int) $story->id, $body);

        $this->redirectWith('/studio/stories/' . $uuid, 'success', 'Story updated.');
    }

    public function show($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $db = Application::$app->db->pdo;
        $stmt = $db->prepare(
            'SELECT uuid, chapter_number, title, status, word_count, views, comments_count, published_at
             FROM chapters WHERE story_id = :sid ORDER BY chapter_number ASC'
        );
        $stmt->execute([':sid' => (int) $story->id]);

        $this->view('studio/story_detail', [
            'story' => $story,
            'chapters' => $stmt->fetchAll(),
        ]);
    }

    public function publish($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $blockers = $this->readiness($story);

        $db = Application::$app->db->pdo;
        $stmt = $db->prepare("SELECT COUNT(*) FROM chapters WHERE story_id = :sid AND status = 'published'");
        $stmt->execute([':sid' => (int) $story->id]);
        if ((int) $stmt->fetchColumn() === 0) {
            $blockers[] = 'publish at least one chapter';
        }

        if ($blockers !== []) {
            $this->redirectWith(
                '/studio/stories/' . $uuid,
                'error',
                'Before publishing: ' . implode(', ', $blockers) . '.'
            );
        }

        $now = date('Y-m-d H:i:s');
        $story->status = 'published';
        $story->visibility = 'published';
        $story->archived_at = null;
        $story->published_at = $story->published_at ?: $now;
        $story->save();

        $this->redirectWith('/studio/stories/' . $uuid, 'success', 'Story is now live.');
    }

    public function unpublish($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $story->status = 'draft';
        $story->visibility = 'draft';
        $story->save();

        $this->redirectWith('/studio/stories/' . $uuid, 'success', 'Story moved back to draft.');
    }

    public function archive($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $story->status = 'archived';
        $story->visibility = 'archived';
        $story->archived_at = date('Y-m-d H:i:s');
        $story->save();

        $this->redirectWith('/studio/stories', 'success', 'Story archived.');
    }

    public function restore($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $story->status = 'draft';
        $story->visibility = 'draft';
        $story->archived_at = null;
        $story->save();

        $this->redirectWith('/studio/stories/' . $uuid, 'success', 'Story restored to draft.');
    }

    public function preview($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $db = Application::$app->db->pdo;
        $stmt = $db->prepare('SELECT title, chapter_number, content, content_format FROM chapters WHERE story_id = :sid ORDER BY chapter_number ASC LIMIT 1');
        $stmt->execute([':sid' => (int) $story->id]);
        $first = $stmt->fetch() ?: null;

        $this->layout = 'studio';
        echo $this->render('studio/story_preview', [
            'story' => $story,
            'firstChapter' => $first,
            'genres' => $this->genreNames((int) $story->id),
            'writerName' => $this->writer()->pen_name,
            'writerEmail' => $this->writer()->email,
        ]);
        exit;
    }

    private function readiness($story): array
    {
        $blockers = [];
        if (trim((string) $story->description) === '') {
            $blockers[] = 'add a description';
        }
        if (trim((string) $story->cover) === '') {
            $blockers[] = 'add a cover';
        }
        if ((int) $story->category_id <= 0 && $this->currentGenres((int) $story->id) === []) {
            $blockers[] = 'choose at least one genre';
        }
        if ((int) $story->language_id <= 0) {
            $blockers[] = 'choose a language';
        }
        if (!in_array((string) $story->age_rating, ['all', 'teen', 'mature'], true)) {
            $blockers[] = 'choose a content rating';
        }
        if (!in_array((string) $story->completion_status, ['ongoing', 'completed', 'hiatus'], true)) {
            $blockers[] = 'set the story status';
        }
        if (!(int) $story->copyright_declared) {
            $blockers[] = 'confirm the copyright declaration';
        }
        return $blockers;
    }

    private function languages(): array
    {
        return Application::$app->db->pdo
            ->query('SELECT id, name, code FROM languages WHERE is_active = 1 ORDER BY name ASC')
            ->fetchAll();
    }

    private function language(array $body): int
    {
        $id = (int) ($body['language_id'] ?? 0);
        if ($id > 0) {
            return $id;
        }
        $fallback = Application::$app->db->pdo->query('SELECT id FROM languages WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        return (int) ($fallback ?: 1);
    }

    private function ageRating(array $body): string
    {
        $value = (string) ($body['age_rating'] ?? 'all');
        return in_array($value, ['all', 'teen', 'mature'], true) ? $value : 'all';
    }

    private function genreNames(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare(
            'SELECT c.name FROM story_genre_map g INNER JOIN story_categories c ON c.id = g.category_id
             WHERE g.story_id = :sid ORDER BY g.sort_order ASC'
        );
        $stmt->execute([':sid' => $storyId]);
        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function destroy($request, string $uuid): void
    {
        $story = $this->ownStory($uuid);
        if (!$story) {
            $this->redirectWith('/studio/stories', 'error', 'Story not found.');
        }

        $story->delete();

        $this->redirectWith('/studio/stories', 'success', 'Story deleted.');
    }

    private function categories(): array
    {
        return Application::$app->db->pdo
            ->query('SELECT id, name, slug FROM story_categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC')
            ->fetchAll();
    }

    private function tags(): array
    {
        return Application::$app->db->pdo
            ->query('SELECT id, name, slug FROM story_tags ORDER BY name ASC')
            ->fetchAll();
    }

    private function currentGenres(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT category_id FROM story_genre_map WHERE story_id = :sid');
        $stmt->execute([':sid' => $storyId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function currentTags(int $storyId): array
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT tag_id FROM story_tag_map WHERE story_id = :sid');
        $stmt->execute([':sid' => $storyId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function syncGenres(int $storyId, array $body): void
    {
        $pdo = Application::$app->db->pdo;
        $ids = array_values(array_filter(array_map('intval', (array) ($body['genres'] ?? []))));
        $primary = (int) ($body['category_id'] ?? 0);

        if ($primary > 0 && !in_array($primary, $ids, true)) {
            array_unshift($ids, $primary);
        }

        $pdo->prepare('DELETE FROM story_genre_map WHERE story_id = :sid')->execute([':sid' => $storyId]);

        if ($ids === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO story_genre_map (uuid, story_id, category_id, sort_order, created_at, updated_at)
             VALUES (:uuid, :sid, :cid, :ord, :created_at, :updated_at)'
        );

        foreach (array_values(array_unique($ids)) as $order => $cid) {
            $ins->execute([
                ':uuid' => $this->uuid4(),
                ':sid' => $storyId,
                ':cid' => $cid,
                ':ord' => $order,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }
    }

    private function syncTags(int $storyId, array $body): void
    {
        $pdo = Application::$app->db->pdo;
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($body['tags'] ?? [])))));

        $pdo->prepare('DELETE FROM story_tag_map WHERE story_id = :sid')->execute([':sid' => $storyId]);

        if ($ids !== []) {
            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare(
                'INSERT IGNORE INTO story_tag_map (uuid, story_id, tag_id, created_at, updated_at)
                 VALUES (:uuid, :sid, :tid, :created_at, :updated_at)'
            );
            foreach ($ids as $tid) {
                $ins->execute([
                    ':uuid' => $this->uuid4(),
                    ':sid' => $storyId,
                    ':tid' => $tid,
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
            }
        }

        $pdo->exec('UPDATE story_tags t SET usage_count = (SELECT COUNT(*) FROM story_tag_map m WHERE m.tag_id = t.id)');
    }

    private function completion(array $body): string
    {
        $value = (string) ($body['completion_status'] ?? 'ongoing');
        return in_array($value, ['ongoing', 'completed', 'hiatus'], true) ? $value : 'ongoing';
    }
}
