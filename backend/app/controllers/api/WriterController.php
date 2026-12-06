<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\EngagementService;
use app\services\StoryService;

/**
 * Public writer profiles: author info + their published stories + stats.
 */
class WriterController extends ApiController
{
    /** GET /api/writers/{uuid} */
    public function show($request, string $uuid)
    {
        $profile = StoryService::writerProfile($uuid);
        if (!$profile) {
            return $this->fail('Writer not found', 404);
        }

        $actor = \app\services\AuthService::actorFromRequest();
        $isReader = $actor && $actor['type'] === 'reader';
        $profile['following'] = $isReader
            ? EngagementService::isFollowing((int) $actor['model']->id, $uuid)
            : false;

        return $this->ok($profile, 'Writer profile');
    }

    /** POST /api/writers/{uuid}/follow — toggle follow. */
    public function follow($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            return $this->fail('Reader account required', 403);
        }

        $following = EngagementService::toggleFollow((int) $current['model']->id, $uuid);
        if ($following === null) {
            return $this->fail('Writer not found', 404);
        }

        return $this->ok(
            ['following' => $following],
            $following ? 'Following' : 'Unfollowed'
        );
    }
}
