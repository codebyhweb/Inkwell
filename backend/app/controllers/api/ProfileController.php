<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\models\Reader;
use app\services\AuthService;
use app\services\StoryService;

/**
 * Reader profile endpoints (all auth-required).
 */
class ProfileController extends ApiController
{
    private function readerId(): int
    {
        $current = AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return (int) $current['model']->id;
    }

    /** GET /api/profile/stats — books read, reading time, streak, words read. */
    public function stats()
    {
        return $this->ok(StoryService::readerStats($this->readerId()), 'Profile stats');
    }

    /** GET /api/profile/badges — all badges with the reader's earned flags. */
    public function badges()
    {
        return $this->ok(StoryService::readerBadges($this->readerId()), 'Badges');
    }

    /** POST /api/profile/update — edit username, bio and/or avatar. */
    public function update()
    {
        $readerId = $this->readerId();
        $body = $this->input();

        $reader = Reader::findOne(['id' => $readerId]);
        if (!$reader) {
            return $this->fail('Reader not found', 404);
        }

        $username = trim((string) ($body['username'] ?? $reader->username));
        $bio = array_key_exists('bio', $body) ? trim((string) $body['bio']) : (string) $reader->bio;
        $avatar = array_key_exists('avatar', $body) ? trim((string) $body['avatar']) : (string) $reader->avatar;

        if ($username === '' || mb_strlen($username) < 3) {
            return $this->fail('Username must be at least 3 characters', 422);
        }
        if (mb_strlen($bio) > 300) {
            return $this->fail('Bio must be 300 characters or fewer', 422);
        }

        $existing = Reader::findOne(['username' => $username]);
        if ($existing && (int) $existing->id !== $readerId) {
            return $this->fail('This username is already taken', 422);
        }

        $reader->username = $username;
        $reader->bio = $bio !== '' ? $bio : null;
        $reader->avatar = $avatar !== '' ? $avatar : null;
        $reader->save();

        return $this->ok($reader->publicProfile(), 'Profile updated');
    }

    /**
     * POST /api/profile/avatar — upload a compressed avatar image.
     * The app sends a base64 `data:` URI (JPEG/PNG/WebP) that it already
     * resized + compressed with expo-image-manipulator. We store it as-is so
     * the dev server doesn't need static file routing.
     */
    public function avatar()
    {
        $readerId = $this->readerId();
        $body = $this->input();
        $dataUri = (string) ($body['image'] ?? '');

        if ($dataUri === '') {
            return $this->fail('No image provided', 422);
        }
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,#i', $dataUri)) {
            return $this->fail('Unsupported image type — send a JPEG, PNG or WebP', 422);
        }

        $comma = strpos($dataUri, ',');
        $binary = base64_decode(substr($dataUri, $comma + 1), true);
        if ($binary === false || $binary === '') {
            return $this->fail('Invalid image data', 422);
        }
        if (strlen($binary) > 3 * 1024 * 1024) { // 3MB decoded safety cap
            return $this->fail('Image too large', 422);
        }

        $reader = Reader::findOne(['id' => $readerId]);
        if (!$reader) {
            return $this->fail('Reader not found', 404);
        }
        $reader->avatar = $dataUri;
        $reader->save();

        return $this->ok($reader->publicProfile(), 'Avatar updated');
    }

    /** GET /api/notifications — the reader's notification inbox. */
    public function notifications()
    {
        return $this->ok(StoryService::notifications($this->readerId()), 'Notifications');
    }

    /** POST /api/notifications/read — mark all (or specific) as read. */
    public function readNotifications()
    {
        $body = $this->input();
        $ids = array_values(array_filter(array_map('strval', (array) ($body['ids'] ?? []))));
        $updated = StoryService::markNotificationsRead($this->readerId(), $ids);
        return $this->ok(['updated' => $updated], 'Notifications marked as read');
    }
}
