<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\StoryService;

/**
 * GET /api/home — the app's home feed.
 * Optionally includes "continue reading" when an authenticated reader token
 * is supplied (auth is not required for the feed itself).
 */
class HomeController extends ApiController
{
    public function home()
    {
        $actor = AuthService::actorFromRequest();
        $reader = $actor && $actor['type'] === 'reader' ? $actor['model'] : null;
        $readerId = $reader ? (int) $reader->id : 0;

        $trending = StoryService::trending(8);

        return $this->ok([
            'greeting' => $this->greeting($reader ? (string) $reader->username : null),
            'continue_reading' => $readerId ? StoryService::continueReading($readerId, 6) : [],
            'trending' => $trending,
            'popular_this_week' => $this->fallback(StoryService::popularThisWeek(8), $trending),
            'recently_updated' => $this->fallback(StoryService::recentlyUpdated(8), $trending),
            'new_releases' => $this->fallback(StoryService::newReleases(8), $trending),
            'recommended' => $readerId ? $this->fallback(StoryService::recommended($readerId, 8), $trending) : [],
            'picks' => StoryService::featured(6),
            'genres' => StoryService::popularGenres(8),
            'completed' => StoryService::completedStories(8),
            'featured_writers' => StoryService::featuredWriters(6),
            'recently_added' => $this->fallback(StoryService::recentlyAdded(8), $trending),
        ], 'Home feed');
    }

    private function fallback(array $rows, array $alt): array
    {
        return $rows !== [] ? $rows : $alt;
    }

    private function greeting(?string $username): array
    {
        $hour = (int) date('G');
        if ($hour < 12) {
            $part = 'Good morning';
        } elseif ($hour < 18) {
            $part = 'Good afternoon';
        } else {
            $part = 'Good evening';
        }

        return [
            'time_of_day' => $part,
            'name' => $username,
            'text' => $username ? "$part, $username" : "$part, reader",
        ];
    }
}
