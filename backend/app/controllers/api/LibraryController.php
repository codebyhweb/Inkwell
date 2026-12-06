<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\LibraryService;
use app\services\StoryService;

/**
 * Reader-only endpoints: library, reading progress, bookmarks.
 * All routes are protected by the auth middleware.
 */
class LibraryController extends ApiController
{
    private function readerId(): int
    {
        $current = AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return (int) $current['model']->id;
    }

    /** GET /api/library — reading / done / saved lists. */
    public function index()
    {
        return $this->ok(StoryService::libraryForReader($this->readerId()), 'Library');
    }

    /** GET /api/history — full reading history, newest last-read first. */
    public function history()
    {
        return $this->ok(StoryService::readingHistory($this->readerId()), 'Reading history');
    }

    /** POST /api/stories/{uuid}/progress — record reading progress. */
    public function progress($request, string $uuid)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $body = $this->input();
        $chapterNumber = max(1, (int) ($body['chapter_number'] ?? 1));
        $position = max(0, (int) ($body['position'] ?? 0));
        $progress = max(0, min(100, (float) ($body['progress_percent'] ?? 0)));
        $duration = max(0, (int) ($body['duration_seconds'] ?? 0));

        StoryService::recordProgress($this->readerId(), $detail['id'], $chapterNumber, $position, $progress, $duration);

        try {
            \app\services\GamificationService::touchStreak($this->readerId());
        } catch (\Throwable $e) {
        }

        return $this->ok([
            'progress' => $progress,
            'chapter_number' => $chapterNumber,
        ], 'Progress saved');
    }

    /** POST /api/stories/{uuid}/bookmark — toggle save/unsave. */
    public function bookmark($request, string $uuid)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $bookmarked = StoryService::toggleBookmark($this->readerId(), $detail['id']);

        return $this->ok(
            ['bookmarked' => $bookmarked],
            $bookmarked ? 'Added to your library' : 'Removed from your library'
        );
    }

    /** POST /api/stories/{uuid}/favorite — toggle favourite. */
    public function favorite($request, string $uuid)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $favorite = LibraryService::toggleFavorite($this->readerId(), $detail['id']);

        return $this->ok(['favorite' => $favorite], $favorite ? 'Added to favorites' : 'Removed from favorites');
    }

    /** POST /api/stories/{uuid}/chapters/{number}/bookmark — toggle a chapter bookmark. */
    public function bookmarkChapter($request, string $uuid, string $number)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $chapter = StoryService::chapterByNumber($detail['id'], (int) $number);
        if (!$chapter) {
            return $this->fail('Chapter not found', 404);
        }

        $bookmarked = LibraryService::toggleChapterBookmark(
            $this->readerId(),
            $detail['id'],
            (int) $chapter['id']
        );

        return $this->ok(['bookmarked' => $bookmarked], $bookmarked ? 'Chapter bookmarked' : 'Bookmark removed');
    }

    /** GET /api/library/lists */
    public function lists()
    {
        return $this->ok(['lists' => LibraryService::lists($this->readerId())], 'Reading lists');
    }

    /** POST /api/library/lists */
    public function createList($request)
    {
        $body = $this->input();
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '') {
            return $this->fail('A list name is required', 422);
        }

        return $this->ok(
            ['lists' => LibraryService::createList(
                $this->readerId(),
                mb_substr($name, 0, 120),
                trim((string) ($body['description'] ?? '')),
                (string) ($body['visibility'] ?? 'private')
            )],
            'List created'
        );
    }

    /** POST /api/library/lists/{uuid}/update */
    public function updateList($request, string $uuid)
    {
        $list = LibraryService::updateList($this->readerId(), $uuid, $this->input());
        if (!$list) {
            return $this->fail('List not found', 404);
        }

        return $this->ok(['list' => $list], 'List updated');
    }

    /** GET /api/library/lists/{uuid} */
    public function listDetail($request, string $uuid)
    {        $list = LibraryService::listDetail($this->readerId(), $uuid);
        if (!$list) {
            return $this->fail('List not found', 404);
        }
        return $this->ok(['list' => $list], 'Reading list');
    }

    /** POST /api/library/lists/{uuid}/delete */
    public function deleteList($request, string $uuid)
    {
        $lists = LibraryService::deleteList($this->readerId(), $uuid);
        if ($lists === null) {
            return $this->fail('List not found', 404);
        }
        return $this->ok(['lists' => $lists], 'List deleted');
    }

    /** POST /api/library/lists/{uuid}/items — add a story by uuid. */
    public function addToList($request, string $uuid)
    {
        $storyUuid = trim((string) ($this->input()['story_uuid'] ?? ''));
        $detail = StoryService::findDetail($storyUuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $list = LibraryService::addToList($this->readerId(), $uuid, $detail['id']);
        if (!$list) {
            return $this->fail('List not found', 404);
        }
        return $this->ok(['list' => $list], 'Added to list');
    }

    /** POST /api/library/lists/{uuid}/items/{storyUuid}/remove */
    public function removeFromList($request, string $uuid, string $storyUuid)
    {
        $detail = StoryService::findDetail($storyUuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $list = LibraryService::removeFromList($this->readerId(), $uuid, $detail['id']);
        if (!$list) {
            return $this->fail('List not found', 404);
        }
        return $this->ok(['list' => $list], 'Removed from list');
    }
}
