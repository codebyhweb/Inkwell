<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\models\Admin;
use app\models\Reader;
use app\models\Writer;
use app\services\AccountService;
use app\services\AuthService;
use app\services\NotificationMailer;
use app\services\RateLimiter;

/**
 * Registration + token login for the three account types.
 * The app authenticates with a bearer token, not session cookies.
 */
class AuthController extends ApiController
{
    public function register($request)
    {
        if (RateLimiter::tooMany('register', 5, 3600)) {
            return $this->fail('Too many sign-up attempts. Please try again later.', 429);
        }

        $body = $this->input();
        $type = $body['type'] ?? 'reader';

        if ($type === 'writer') {
            $actor = new Writer();
            $actor->pen_name = trim($body['pen_name'] ?? '');
            $actor->display_name = trim($body['display_name'] ?? '');
            $actor->email = trim($body['email'] ?? '');
            $actor->password = $body['password'] ?? '';
            $actor->status = 'active'; // verification flow can set this to 'pending' later
        } else {
            $type = 'reader';
            $actor = new Reader();
            $actor->username = trim($body['username'] ?? '');
            $actor->email = trim($body['email'] ?? '');
            $actor->password = $body['password'] ?? '';
            $actor->status = 'active';
        }

        // Explicit uniqueness checks (framework RULE_UNIQUE is broken).
        $emailClass = $type === 'writer' ? Writer::class : Reader::class;
        if ($emailClass::findOne(['email' => $actor->email])) {
            return $this->fail('An account with this email already exists', 422);
        }
        if ($type === 'reader' && Reader::findOne(['username' => $actor->username])) {
            return $this->fail('This username is already taken', 422);
        }
        if ($type === 'writer' && Writer::findOne(['pen_name' => $actor->pen_name])) {
            return $this->fail('This pen name is already taken', 422);
        }

        if (!$actor->validate()) {
            return $this->fail($this->firstErrors($actor), 422);
        }

        $actor->password = password_hash($actor->password, PASSWORD_DEFAULT);
        try {
            $actor->save();
        } catch (\Throwable $e) {
            return $this->fail('Account could not be created — email, username, or pen name already in use', 422);
        }

        $token = AuthService::issue($actor);
        $verification = AccountService::issueVerification((int) $actor->id, $type);

        $displayName = $type === 'writer' ? (string) $actor->pen_name : (string) $actor->username;
        NotificationMailer::accountLink($actor->email, $displayName, 'verify', $verification);

        return $this->ok([
            'token' => $token,
            'type' => $type,
            'account' => $actor->publicProfile(),
        ], 'Account created');
    }

    public function login($request)
    {
        if (RateLimiter::tooMany('login', 10, 900)) {
            return $this->fail('Too many sign-in attempts. Please wait a few minutes.', 429);
        }

        $body = $this->input();
        $type = $body['type'] ?? 'reader';
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        $class = match ($type) {
            'writer' => Writer::class,
            'admin' => Admin::class,
            default => Reader::class,
        };

        $actor = $class::findOne(['email' => $email]);
        if (!$actor || !password_verify($password, $actor->password)) {
            return $this->fail('Invalid credentials', 401);
        }
        if ($actor->status !== 'active') {
            return $this->fail('Account is not active', 403);
        }

        RateLimiter::clear('login');

        $actor->last_login_at = date('Y-m-d H:i:s');
        $token = AuthService::issue($actor);

        return $this->ok([
            'token' => $token,
            'type' => $type,
            'account' => $actor->publicProfile(),
        ], 'Logged in');
    }

    public function logout()
    {
        $current = AuthService::current();
        if ($current) {
            AuthService::logout($current['model']);
        }
        return $this->ok([], 'Logged out');
    }

    public function me()
    {
        $current = AuthService::current();
        if (!$current) {
            return $this->fail('Unauthorized', 401);
        }
        return $this->ok([
            'type' => $current['type'],
            'account' => $current['model']->publicProfile(),
        ], 'Authenticated');
    }

    private function firstErrors($model): string
    {
        $messages = [];
        foreach ($model->errors as $errs) {
            foreach ($errs as $e) {
                $messages[] = $e;
            }
        }
        return implode('; ', $messages);
    }
}
