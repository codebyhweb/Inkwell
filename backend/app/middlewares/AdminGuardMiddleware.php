<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\AdminSession;

class AdminGuardMiddleware
{
    public function __invoke($request, $response, $next)
    {
        if (!AdminSession::check()) {
            $response->redirect('/admin/login');
            exit;
        }

        return $next();
    }
}
