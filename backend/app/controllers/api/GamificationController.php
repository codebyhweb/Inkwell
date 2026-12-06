<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\GamificationService;

class GamificationController extends ApiController
{
    private function reader(): array
    {
        $current = \app\services\AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return $current;
    }

    public function summary()
    {
        $current = $this->reader();
        return $this->ok(GamificationService::summary((int) $current['model']->id), 'Gamification summary');
    }

    public function goal($request)
    {
        $current = $this->reader();
        return $this->ok(GamificationService::goal((int) $current['model']->id), 'Reading goal');
    }

    public function saveGoal($request)
    {
        $current = $this->reader();
        $goal = GamificationService::saveGoal((int) $current['model']->id, $this->input());

        return $this->ok([
            'goal' => $goal,
            'today' => GamificationService::today((int) $current['model']->id),
        ], 'Reading goal saved');
    }

    public function today()
    {
        $current = $this->reader();
        return $this->ok(GamificationService::today((int) $current['model']->id), 'Today');
    }

    public function streak()
    {
        $current = $this->reader();
        return $this->ok(GamificationService::streak((int) $current['model']->id), 'Streak');
    }

    public function checkIn($request)
    {
        $current = $this->reader();
        $result = GamificationService::touchStreak((int) $current['model']->id);

        return $this->ok([
            'streak' => $result,
            'today' => GamificationService::today((int) $current['model']->id),
        ], $result['advanced'] ? 'Streak advanced' : 'Already counted today');
    }

    public function milestones()
    {
        $current = $this->reader();
        return $this->ok([
            'milestones' => GamificationService::milestones((int) $current['model']->id),
            'badges' => GamificationService::badges((int) $current['model']->id),
        ], 'Milestones');
    }

    public function celebration($request, string $uuid)
    {
        $current = $this->reader();
        $payload = GamificationService::completionCelebration((int) $current['model']->id, $uuid);
        if ($payload === null) {
            return $this->fail('This story is not finished yet', 404);
        }

        return $this->ok($payload, 'Completion celebration');
    }
}
