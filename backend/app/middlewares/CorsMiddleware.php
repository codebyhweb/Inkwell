<?php

declare(strict_types=1);

namespace app\middlewares;

/**
 * CORS middleware for the JSON API route group.
 *
 * Applied as an invokable middleware on the /api group so the
 * React Native (Expo) app can call the backend from any origin
 * (device, emulator, or web).
 */
class CorsMiddleware
{
    public function __invoke($request, $response, $next)
    {
        self::sendHeaders($request->header('Origin'));

        // Short-circuit preflight requests.
        if ($request->getMethod() === 'options') {
            $response->status(204)->end();
        }

        return $next();
    }

    /**
     * Emit CORS response headers.
     *
     * Shared by the route-group middleware and the OPTIONS preflight
     * handler in the front controller (index.php).
     */
    public static function sendHeaders(?string $origin = null): void
    {
        if ($origin) {
            // Reflect the requesting origin + allow credentials.
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        } else {
            // Native / CLI clients don't send an Origin header.
            header('Access-Control-Allow-Origin: *');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Max-Age: 86400');
    }
}
