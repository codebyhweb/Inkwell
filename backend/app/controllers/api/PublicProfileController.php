<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\EngagementService;
use app\services\ProfileService;

class PublicProfileController extends ApiController
{
    public function writer($request, string $uuid)
    {
        $profile = ProfileService::writer($uuid);
        if (!$profile) {
            return $this->fail('Writer not found', 404);
        }

        $actor = AuthService::actorFromRequest();
        $isReader = $actor && $actor['type'] === 'reader';
        $profile['following'] = $isReader
            ? EngagementService::isFollowing((int) $actor['model']->id, $uuid)
            : false;

        return $this->ok($profile, 'Writer profile');
    }

    public function reader($request, string $uuid)
    {
        $actor = AuthService::actorFromRequest();
        $viewerId = $actor && $actor['type'] === 'reader' ? (int) $actor['model']->id : null;

        $profile = ProfileService::reader($uuid, $viewerId);
        if (!$profile) {
            return $this->fail('Reader profile not found', 404);
        }

        return $this->ok($profile, 'Reader profile');
    }

    public function publicSettings($request)
    {
        $rows = \core\Application::$app->db->pdo
            ->query("SELECT setting_key, value, type FROM settings WHERE is_public = 1 ORDER BY setting_key")
            ->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[$r['setting_key']] = $r['type'] === 'bool' ? (bool) (int) $r['value'] : $r['value'];
        }

        return $this->ok($out, 'Public settings');
    }
}
