<?php

declare(strict_types=1);

namespace app\controllers;

use app\services\ContentSanitizer;
use app\services\ProfileService;
use app\services\StoryService;
use core\Application;
use core\Controller;

class ShareController extends Controller
{
    private function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:7272';
        return $scheme . '://' . $host;
    }

    public function story($request, string $uuid)
    {
        $story = StoryService::findDetail($uuid);
        if (!$story || (string) ($story['status'] ?? '') !== 'published') {
            return $this->notFound('Story not found');
        }

        $description = trim(strip_tags((string) ($story['subtitle'] ?? '')));

        $meta = [
            'title' => $story['title'] . ' by ' . $story['author'] . ' — Readora',
            'description' => mb_substr($description !== '' ? $description : 'Read ' . $story['title'] . ' on Readora.', 0, 300),
            'image' => $this->coverUrl($story['cover'] ?? null, $story['title'] ?? null),
            'url' => $this->baseUrl() . '/story/' . $story['uuid'],
            'type' => 'book',
            'site_name' => 'Readora',
        ];

        return $this->renderShare('share/story', [
            'meta' => $meta,
            'story' => $story,
            'chapters' => StoryService::chapters((int) $story['id']),
            'canonical' => $meta['url'],
        ]);
    }

    public function chapter($request, string $uuid, string $number)
    {
        $story = StoryService::findDetail($uuid);
        if (!$story) {
            return $this->notFound('Story not found');
        }

        $chapter = StoryService::chapterByNumber((int) $story['id'], (int) $number);
        if (!$chapter) {
            return $this->notFound('Chapter not found');
        }

        $description = ContentSanitizer::htmlToText((string) ($chapter['content'] ?? ''));

        $meta = [
            'title' => 'Chapter ' . (int) $number . ': ' . $chapter['title'] . ' — ' . $story['title'],
            'description' => mb_substr($description !== '' ? $description : $story['title'] . ' on Readora.', 0, 300),
            'image' => $this->coverUrl($story['cover'] ?? null, $story['title'] ?? null),
            'url' => $this->baseUrl() . '/story/' . $story['uuid'] . '/chapter/' . (int) $number,
            'type' => 'article',
            'site_name' => 'Readora',
        ];

        return $this->renderShare('share/chapter', [
            'meta' => $meta,
            'story' => $story,
            'chapter' => $chapter,
            'canonical' => $meta['url'],
        ]);
    }

    public function author($request, string $uuid)
    {
        $profile = ProfileService::writer($uuid);
        if (!$profile) {
            return $this->notFound('Author not found');
        }

        $bio = trim(strip_tags((string) ($profile['bio'] ?? '')));
        $meta = [
            'title' => $profile['display_name'] . ' — Readora',
            'description' => mb_substr($bio !== '' ? $bio : $profile['display_name'] . ' writes on Readora.', 0, 300),
            'image' => $this->avatarUrl($profile['avatar'] ?? null, $profile['display_name'] ?? null),
            'url' => $this->baseUrl() . '/author/' . $profile['uuid'],
            'type' => 'profile',
            'site_name' => 'Readora',
        ];

        return $this->renderShare('share/author', [
            'meta' => $meta,
            'profile' => $profile,
            'canonical' => $meta['url'],
        ]);
    }

    public function readerList($request, string $uuid)
    {
        $db = Application::$app->db->pdo;

        $stmt = $db->prepare(
            'SELECT c.id, c.uuid, c.name, c.description, c.visibility,
                    r.uuid AS reader_uuid, r.username
             FROM collections c
             INNER JOIN readers r ON r.id = c.owner_reader_id
             WHERE c.uuid = :u LIMIT 1'
        );
        $stmt->execute([':u' => $uuid]);
        $list = $stmt->fetch();

        if (!$list) {
            return $this->notFound('Reading list not found');
        }
        if ((string) $list['visibility'] !== 'public') {
            return $this->notFound('This reading list is private');
        }

        $items = $db->prepare(
            StoryService::cardSelect() . '
             INNER JOIN collection_items ci ON ci.story_id = s.id
             WHERE ci.collection_id = :cid
             ORDER BY ci.sort_order ASC, ci.id ASC'
        );
        $items->execute([':cid' => (int) $list['id']]);
        $stories = array_map([StoryService::class, 'cardShape'], $items->fetchAll());

        $count = count($stories);
        $description = trim(strip_tags((string) ($list['description'] ?? '')));

        $meta = [
            'title' => $list['name'] . ' — a reading list by ' . $list['username'],
            'description' => mb_substr(
                $description !== '' ? $description : $count . ' ' . ($count === 1 ? 'story' : 'stories') . ' curated on Readora.',
                0,
                300
            ),
            'image' => $count > 0
                ? $this->coverUrl($stories[0]['cover'] ?? null, $stories[0]['title'] ?? null)
                : $this->defaultImage(),
            'url' => $this->baseUrl() . '/list/' . $list['uuid'],
            'type' => 'website',
            'site_name' => 'Readora',
        ];

        return $this->renderShare('share/list', [
            'meta' => $meta,
            'list' => $list,
            'stories' => $stories,
            'canonical' => $meta['url'],
        ]);
    }

    private function renderShare(string $view, array $params)
    {
        \app\services\ShareMeta::set($params['meta'] ?? []);
        $this->layout = 'share';
        return $this->render($view, $params);
    }

    private function notFound(string $message)
    {
        http_response_code(404);
        $this->layout = 'share';
        $meta = [
            'title' => $message . ' — Readora',
            'description' => 'This page could not be found on Readora.',
            'image' => $this->defaultImage(),
            'url' => $this->baseUrl() . ($_SERVER['REQUEST_URI'] ?? '/'),
            'type' => 'website',
            'site_name' => 'Readora',
        ];
        \app\services\ShareMeta::set($meta);

        return $this->render('share/not_found', [
            'meta' => $meta,
            'message' => $message,
            'canonical' => $meta['url'],
        ]);
    }

    private function defaultImage(): string
    {
        return $this->baseUrl() . '/social-cover?title=' . rawurlencode('Readora') . '&key=author';
    }

    private function coverUrl(?string $cover, ?string $title): string
    {
        $cover = (string) ($cover ?? '');
        $title = (string) ($title ?? 'Readora');

        if ($cover !== '' && str_starts_with($cover, 'http')) {
            return $cover;
        }

        return $this->baseUrl() . '/social-cover?title=' . rawurlencode($title) . '&key=' . rawurlencode($cover);
    }

    private function avatarUrl(?string $avatar, ?string $name): string
    {
        $avatar = (string) ($avatar ?? '');
        $name = (string) ($name ?? 'Readora');

        if ($avatar !== '' && str_starts_with($avatar, 'data:')) {
            return $this->defaultImage();
        }
        if ($avatar !== '' && str_starts_with($avatar, 'http')) {
            return $avatar;
        }
        return $this->baseUrl() . '/social-cover?title=' . rawurlencode($name) . '&key=author';
    }
}
