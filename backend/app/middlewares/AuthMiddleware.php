<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\AuthService;

/**
 * API auth middleware (invokable).
 * Verifies the `Authorization: Bearer <token>` header and sets the current
 * actor on AuthService. Protected routes place this before the controller.
 */
class AuthMiddleware
{
    public function __invoke($request, $response, $next)
    {
        $actor = AuthService::actorFromRequest();

        if (!$actor) {
            $response->status(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Unauthorized', 'data' => []]);
            exit;
        }

        AuthService::setCurrent($actor);
        return $next();
    }
}
