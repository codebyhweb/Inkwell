<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\StoryService;

/**
 * Discover: browse categories and tags.
 */
class DiscoverController extends ApiController
{
    public function categories()
    {
        return $this->ok(['categories' => StoryService::categories()], 'Categories');
    }

    public function tags()
    {
        return $this->ok(['tags' => StoryService::tags()], 'Tags');
    }

    public function languages()
    {
        return $this->ok(['languages' => StoryService::languages()], 'Languages');
    }
}
