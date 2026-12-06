<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\EngagementService;
use app\services\StoryService;

/**
 * Story browsing: list/search/filter + detail with chapters.
 */
class StoryController extends ApiController
{
    public function index($request)
    {
        $result = StoryService::search($request->getBody());
        return $this->ok($result, 'Stories');
    }

    public function show($request, string $uuid)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        EngagementService::registerStoryView($detail['id'], $actor && $actor['type'] === 'reader' ? (int) $actor['model']->id : null);

        $isReader = $actor && $actor['type'] === 'reader';
        $readerId = $isReader ? (int) $actor['model']->id : 0;
        $bookmarked = $isReader ? StoryService::isBookmarked($readerId, $detail['id']) : false;
        $myReview = $isReader ? StoryService::myReview($readerId, $detail['id']) : null;

        return $this->ok([
            'story' => $detail,
            'bookmarked' => $bookmarked,
            'following' => $isReader && $detail['writer_uuid'] !== ''
                ? EngagementService::isFollowing($readerId, (string) $detail['writer_uuid'])
                : false,
            'my_review' => $myReview,
            'reviews' => StoryService::reviews($detail['id']),
            'comments' => StoryService::comments($detail['id']),
            'genres' => StoryService::storyGenres($detail['id']),
            'tags' => StoryService::storyTags($detail['id']),
            'related' => EngagementService::relatedStories($detail['id'], 6),
            'chapters' => StoryService::chapters($detail['id']),
        ], 'Story detail');
    }

    /** POST /api/stories/{uuid}/report — file a moderation report. */
    public function report($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            return $this->fail('Reader account required', 403);
        }

        $body = $this->input();
        $reason = trim((string) ($body['reason'] ?? ''));
        $details = trim((string) ($body['details'] ?? ''));

        $allowed = ['copyright', 'explicit_content', 'harassment', 'spam', 'misinformation', 'other'];
        if (!in_array($reason, $allowed, true)) {
            return $this->fail('Please choose a reason for the report', 422);
        }
        if (mb_strlen($details) > 1000) {
            return $this->fail('Please keep the details under 1000 characters', 422);
        }

        $ok = EngagementService::reportStory((int) $current['model']->id, $uuid, $reason, $details);
        if (!$ok) {
            return $this->fail('Story not found', 404);
        }

        return $this->ok([], 'Thank you — our moderation team will review this.');
    }

    public function comments($request, string $uuid)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $chapterId = $request->getBody()['chapter_id'] ?? null;
        return $this->ok([
            'comments' => StoryService::comments($detail['id'], $chapterId !== null ? (int) $chapterId : null),
        ], 'Comments');
    }

    public function comment($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            return $this->fail('Reader account required', 403);
        }

        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $body = trim((string) ($this->input()['body'] ?? ''));
        $chapterId = $this->input()['chapter_id'] ?? null;

        if ($body === '') {
            return $this->fail('Please write a comment', 422);
        }
        if (mb_strlen($body) > 2000) {
            return $this->fail('Comments must be 2000 characters or fewer', 422);
        }

        if (\app\services\InteractionService::spikeGuard((int) $current['model']->id, $detail['id'])) {
            return $this->fail('You are commenting too quickly on this story. Please slow down.', 429);
        }

        StoryService::addComment(
            (int) $current['model']->id,
            $detail['id'],
            $chapterId !== null ? (int) $chapterId : null,
            $body
        );

        return $this->ok([
            'comments' => StoryService::comments($detail['id']),
        ], 'Comment posted');
    }

    /** POST /api/stories/{uuid}/review — create/update the reader's review + rating. */
    public function review($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            return $this->fail('Reader account required', 403);
        }

        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $body = $this->input();
        $rating = (int) ($body['rating'] ?? 0);
        $title = isset($body['title']) && trim((string) $body['title']) !== '' ? trim((string) $body['title']) : null;
        $reviewBody = trim((string) ($body['body'] ?? ''));

        if ($rating < 1 || $rating > 5) {
            return $this->fail('Please pick a rating between 1 and 5 stars', 422);
        }
        if ($reviewBody === '') {
            return $this->fail('Please write a short review', 422);
        }

        $blocker = \app\services\InteractionService::ratingBlocker((int) $current['model']->id, $detail['id']);
        if ($blocker !== null) {
            return $this->fail($blocker, 403);
        }

        StoryService::addReview((int) $current['model']->id, $detail['id'], $rating, $title, $reviewBody);

        return $this->ok([
            'story' => StoryService::findDetail($uuid),
            'my_review' => StoryService::myReview((int) $current['model']->id, $detail['id']),
            'reviews' => StoryService::reviews($detail['id']),
        ], 'Review posted');
    }

    public function chapter($request, string $uuid, string $number)
    {
        $detail = StoryService::findDetail($uuid);
        if (!$detail) {
            return $this->fail('Story not found', 404);
        }

        $chapter = StoryService::chapterByNumber($detail['id'], (int) $number);
        if (!$chapter) {
            return $this->fail('Chapter not found', 404);
        }

        StoryService::incrementView($detail['id']);
        StoryService::incrementChapterView($chapter['id']);

        return $this->ok([
            'story' => $detail,
            'chapter' => $chapter,
        ], 'Chapter');
    }
}
