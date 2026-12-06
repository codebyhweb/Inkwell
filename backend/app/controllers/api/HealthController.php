<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use Throwable;

/**
 * GET /api/health
 *
 * Lightweight service health check used by the app's home screen
 * to confirm the backend is reachable.
 */
class HealthController extends ApiController
{
    public function index()
    {
        $dbStatus = 'unknown';
        try {
            app()->db->query('SELECT 1');
            $dbStatus = 'connected';
        } catch (Throwable $e) {
            $dbStatus = 'error';
        }

        return $this->ok([
            'app' => env('APP_NAME', 'Inkwell'),
            'status' => 'up',
            'framework' => 'NexaPHP',
            'php' => PHP_VERSION,
            'database' => $dbStatus,
            'time' => date('c'),
        ], 'Service is healthy');
    }
}
