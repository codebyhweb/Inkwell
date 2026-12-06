<?php

declare(strict_types=1);

namespace app\services;

use app\models\Admin;
use app\models\Reader;
use app\models\Writer;

/**
 * Token-based auth for the three account types (readers / writers / admins).
 * The framework's core Auth is tied to a removed `users` model, so this is the
 * API-native replacement. Tokens are stored on the account row.
 */
class AuthService
{
    public const TOKEN_TTL_DAYS = 30;

    private static ?array $current = null;

    /** Map of model class => account type. */
    public const ACTOR_MODELS = [
        Reader::class => 'reader',
        Writer::class => 'writer',
        Admin::class => 'admin',
    ];

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** Issue a new token for a model instance (Reader|Writer|Admin). */
    public static function issue($actor): string
    {
        $token = self::generateToken();
        $actor->api_token = $token;
        $actor->token_expires_at = date('Y-m-d H:i:s', time() + self::TOKEN_TTL_DAYS * 86400);
        $actor->save();
        return $token;
    }

    public static function logout($actor): void
    {
        $actor->api_token = null;
        $actor->token_expires_at = null;
        $actor->save();
        self::$current = null;
    }

    /** Raw bearer token from the Authorization header, if present. */
    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+([A-Za-z0-9]+)/', $header, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Resolve a bearer token to an actor.
     * @return array{type: string, model: object}|null
     */
    public static function actorFromRequest(): ?array
    {
        $token = self::bearerToken();
        if (!$token) {
            return null;
        }
        foreach (self::ACTOR_MODELS as $class => $type) {
            $model = $class::findOne(['api_token' => $token]);
            if ($model) {
                if ($model->token_expires_at && strtotime($model->token_expires_at) < time()) {
                    return null;
                }
                return ['type' => $type, 'model' => $model];
            }
        }
        return null;
    }

    /** The authenticated actor set by the middleware, if any. */
    public static function current(): ?array
    {
        return self::$current;
    }

    public static function setCurrent(?array $actor): void
    {
        self::$current = $actor;
    }
}
