<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;

/**
 * GET /api
 *
 * Returns basic API information and lists available endpoints.
 */
class InfoController extends ApiController
{
    public function index()
    {
        return $this->ok([
            'name' => env('APP_NAME', 'Readora'),
            'version' => '1.0.0',
            'endpoints' => [
                ['method' => 'GET', 'path' => '/api', 'description' => 'API information'],
                ['method' => 'GET', 'path' => '/api/health', 'description' => 'Service health check'],
            ],
        ], 'Readora API');
    }
}
