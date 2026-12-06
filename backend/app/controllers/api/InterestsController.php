<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\StoryService;

/**
 * Reader interests (genre preferences chosen after signup) + recommendations.
 * All routes require a reader token.
 */
class InterestsController extends ApiController
{
    private function readerId(): int
    {
        $current = AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return (int) $current['model']->id;
    }

    /** GET /api/interests — all categories with `selected` flag. */
    public function index()
    {
        return $this->ok(['categories' => StoryService::interestsForReader($this->readerId())], 'Interests');
    }

    /** POST /api/interests — save selected category ids. */
    public function save($request)
    {
        $body = $this->input();
        $categoryIds = $body['categories'] ?? [];
        if (!is_array($categoryIds)) {
            return $this->fail('categories must be an array of category ids', 422);
        }

        StoryService::saveInterests($this->readerId(), $categoryIds);

        return $this->ok(
            ['selected' => StoryService::getInterestIds($this->readerId())],
            'Interests saved'
        );
    }

    /** GET /api/recommendations — stories from the reader's interest genres. */
    public function recommendations()
    {
        return $this->ok(
            ['stories' => StoryService::recommendations($this->readerId(), 10)],
            'Recommended for you'
        );
    }
}
