<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\WriterSession;

class WriterGuardMiddleware
{
    public function __invoke($request, $response, $next)
    {
        if (!WriterSession::check()) {
            $response->redirect('/studio/login');
            exit;
        }

        return $next();
    }
}
