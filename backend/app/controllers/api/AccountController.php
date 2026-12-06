<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AccountService;
use app\services\AuthService;
use app\services\NotificationMailer;
use app\services\RateLimiter;

class AccountController extends ApiController
{
    private function currentActor(): array
    {
        $current = AuthService::current();
        if (!$current || !in_array($current['type'], ['reader', 'writer'], true)) {
            $this->fail('Account required', 403);
        }
        return $current;
    }

    public function verifyEmail($request)
    {
        if (RateLimiter::tooMany('verify', 10, 3600)) {
            return $this->fail('Too many attempts. Try again later.', 429);
        }

        $token = trim((string) ($this->input()['token'] ?? ''));
        if ($token === '') {
            return $this->fail('A verification token is required', 422);
        }

        $result = AccountService::verify($token);
        if (!$result) {
            return $this->fail('This verification link is invalid or already used', 422);
        }

        return $this->ok($result, 'Email verified');
    }

    public function resendVerification()
    {
        $current = $this->currentActor();
        if (RateLimiter::tooMany('resend', 3, 3600, (string) $current['model']->id)) {
            return $this->fail('You have requested this too many times. Try again later.', 429);
        }

        $token = AccountService::issueVerification((int) $current['model']->id, $current['type']);

        $name = $current['type'] === 'writer'
            ? (string) $current['model']->pen_name
            : (string) $current['model']->username;
        NotificationMailer::accountLink((string) $current['model']->email, $name, 'verify', $token);

        return $this->ok([], 'Verification email sent');
    }

    public function forgotPassword($request)
    {
        if (RateLimiter::tooMany('forgot', 5, 3600)) {
            return $this->fail('Too many requests. Try again later.', 429);
        }

        $email = trim((string) ($this->input()['email'] ?? ''));
        if ($email === '') {
            return $this->fail('An email address is required', 422);
        }

        $token = AccountService::requestReset($email);

        if ($token) {
            $name = AccountService::displayName($email);
            NotificationMailer::accountLink($email, $name, 'reset', $token);
        }

        return $this->ok(
            [],
            'If that email is registered, a reset link has been sent'
        );
    }

    public function resetPassword($request)
    {
        if (RateLimiter::tooMany('reset', 10, 3600)) {
            return $this->fail('Too many attempts. Try again later.', 429);
        }

        $body = $this->input();
        $token = trim((string) ($body['token'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($token === '') {
            return $this->fail('A reset token is required', 422);
        }
        if (strlen($password) < 8) {
            return $this->fail('Password must be at least 8 characters', 422);
        }

        $result = AccountService::resetPassword($token, $password);
        if (!$result) {
            return $this->fail('This reset link is invalid or already used', 422);
        }
        if (isset($result['error'])) {
            return $this->fail($result['error'], 422);
        }

        return $this->ok($result, 'Password changed — please sign in again');
    }

    public function settings()
    {
        $current = $this->currentActor();
        return $this->ok(
            AccountService::settings((int) $current['model']->id, $current['type']),
            'Account settings'
        );
    }

    public function saveSettings($request)
    {
        $current = $this->currentActor();
        $updated = AccountService::saveSettings(
            (int) $current['model']->id,
            $current['type'],
            $this->input()
        );

        return $this->ok($updated, 'Settings saved');
    }

    public function changePassword($request)
    {
        $current = $this->currentActor();
        if (RateLimiter::tooMany('change-password', 5, 3600, (string) $current['model']->id)) {
            return $this->fail('Too many attempts. Try again later.', 429);
        }

        $body = $this->input();
        $currentPassword = (string) ($body['current_password'] ?? '');
        $newPassword = (string) ($body['password'] ?? '');

        if (strlen($newPassword) < 8) {
            return $this->fail('Password must be at least 8 characters', 422);
        }

        $ok = AccountService::changePassword(
            (int) $current['model']->id,
            $current['type'],
            $currentPassword,
            $newPassword
        );

        if (!$ok) {
            return $this->fail('Your current password is incorrect', 422);
        }

        return $this->ok([], 'Password updated');
    }

    public function deactivate()
    {
        $current = $this->currentActor();
        AccountService::deactivate((int) $current['model']->id, $current['type']);

        return $this->ok([], 'Account deactivated');
    }

    public function requestDeletion()
    {
        $current = $this->currentActor();
        AccountService::requestDeletion((int) $current['model']->id, $current['type']);

        return $this->ok([], 'Account deletion requested');
    }

    public function block($request)
    {
        $current = $this->currentActor();
        $body = $this->input();
        $type = (string) ($body['type'] ?? '');
        $id = (int) ($body['id'] ?? 0);

        if (!in_array($type, ['reader', 'writer'], true) || $id <= 0) {
            return $this->fail('A valid user is required', 422);
        }
        if ($id === (int) $current['model']->id && $type === $current['type']) {
            return $this->fail('You cannot block yourself', 422);
        }

        if (!AccountService::block((int) $current['model']->id, $type, $id)) {
            return $this->fail('That user does not exist', 404);
        }

        return $this->ok(AccountService::blockedList((int) $current['model']->id), 'User blocked');    }

    public function unblock($request)
    {
        $current = $this->currentActor();
        $body = $this->input();
        $type = (string) ($body['type'] ?? '');
        $id = (int) ($body['id'] ?? 0);

        if (!in_array($type, ['reader', 'writer'], true) || $id <= 0) {
            return $this->fail('A valid user is required', 422);
        }

        AccountService::unblock((int) $current['model']->id, $type, $id);

        return $this->ok(AccountService::blockedList((int) $current['model']->id), 'User unblocked');
    }

    public function blocked()
    {
        $current = $this->currentActor();
        return $this->ok(AccountService::blockedList((int) $current['model']->id), 'Blocked users');
    }

    public function readerPrefs()
    {
        $current = $this->currentActor();
        return $this->ok(AccountService::readerPrefs((int) $current['model']->id, $current['type']), 'Reader preferences');
    }

    public function saveReaderPrefs($request)
    {
        $current = $this->currentActor();
        $saved = AccountService::saveReaderPrefs(
            (int) $current['model']->id,
            $current['type'],
            $this->input()
        );

        return $this->ok($saved, 'Reader preferences saved');
    }
}
