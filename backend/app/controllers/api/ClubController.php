<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\AuthService;
use app\services\ClubService;

class ClubController extends ApiController
{
    private function readerId(): int
    {
        $current = AuthService::current();
        if (!$current || $current['type'] !== 'reader') {
            $this->fail('Reader account required', 403);
        }
        return (int) $current['model']->id;
    }

    public function index()
    {
        return $this->ok(['clubs' => ClubService::listFor($this->readerId())], 'Book clubs');
    }

    public function show($request, string $uuid)
    {
        $club = ClubService::find($uuid, $this->readerId());
        if (!$club) {
            return $this->fail('Club not found', 404);
        }
        return $this->ok(['club' => $club], 'Book club');
    }

    public function join($request, string $uuid)
    {
        $club = ClubService::toggleJoin($this->readerId(), $uuid);
        if (!$club) {
            return $this->fail('Club not found', 404);
        }
        return $this->ok(['club' => $club], $club['joined'] ? 'Joined club' : 'Left club');
    }

    public function post($request, string $uuid)
    {
        $body = trim((string) ($this->input()['body'] ?? ''));
        if ($body === '') {
            return $this->fail('Please write something first', 422);
        }
        if (mb_strlen($body) > 2000) {
            return $this->fail('Posts must be 2000 characters or fewer', 422);
        }

        $club = ClubService::addPost($this->readerId(), $uuid, $body);
        if (!$club) {
            return $this->fail('Join this club to post', 403);
        }
        return $this->ok(['club' => $club], 'Posted to club');
    }
}
