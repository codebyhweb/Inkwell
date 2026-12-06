<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\ChallengeService;

class ChallengeController extends ApiController
{
    private function readerId(): int
    {
        $current = AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return (int) $current['model']->id;
    }

    public function index()
    {
        $challenges = ChallengeService::forReader($this->readerId());

        return $this->ok([
            'active' => array_values(array_filter($challenges, fn($c) => $c['joined'])),
            'all' => $challenges,
        ], 'Challenges');
    }

    public function join($request, string $uuid)
    {
        $challenges = ChallengeService::join($this->readerId(), $uuid);
        if ($challenges === null) {
            return $this->fail('Challenge not found', 404);
        }

        return $this->ok([
            'active' => array_values(array_filter($challenges, fn($c) => $c['joined'])),
            'all' => $challenges,
        ], 'Joined challenge');
    }
}
