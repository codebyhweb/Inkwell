<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\controllers\ApiController;
use app\services\InteractionService;
use app\services\StoryService;

class InteractionController extends ApiController
{
    public function threads($request, string $uuid)
    {
        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $current = \app\services\AuthService::current();
        $readerId = $current ? (int) ($current['model']->id ?? 0) : null;

        return $this->ok([
            'comments' => InteractionService::storyCommentThreads((int) $story->id, $readerId),
            'eligibility' => InteractionService::eligibilityRule(),
        ], 'Threads');
    }

    public function reply($request, string $uuid, string $commentUuid)
    {
        $current = \app\services\AuthService::current();
        $readerId = (int) $current['model']->id;

        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $stmt = \core\Application::$app->db->pdo->prepare('SELECT id FROM comments WHERE uuid = :u AND story_id = :sid LIMIT 1');
        $stmt->execute([':u' => $commentUuid, ':sid' => (int) $story->id]);
        $commentId = (int) $stmt->fetchColumn();
        if ($commentId === 0) {
            return $this->fail('Comment not found', 404);
        }

        $body = $request->getBody();
        $error = InteractionService::addReply($readerId, $commentId, (string) ($body['body'] ?? ''));
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        return $this->ok([
            'comments' => InteractionService::storyCommentThreads((int) $story->id, $readerId),
        ], 'Reply posted');
    }

    public function react($request, string $uuid, string $commentUuid)
    {
        $current = \app\services\AuthService::current();
        $readerId = (int) $current['model']->id;

        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $stmt = \core\Application::$app->db->pdo->prepare('SELECT id FROM comments WHERE uuid = :u AND story_id = :sid LIMIT 1');
        $stmt->execute([':u' => $commentUuid, ':sid' => (int) $story->id]);
        $commentId = (int) $stmt->fetchColumn();
        if ($commentId === 0) {
            return $this->fail('Comment not found', 404);
        }

        $body = $request->getBody();
        $reaction = InteractionService::toggleReaction($readerId, 'comment', $commentId, (string) ($body['reaction'] ?? 'like'));

        return $this->ok([
            'reaction' => $reaction,
            'count' => InteractionService::reactionCount('comment', $commentId),
        ], $reaction === '' ? 'Reaction removed' : 'Reaction added');
    }

    public function editComment($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        $readerId = (int) $current['model']->id;

        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $body = $request->getBody();
        $error = InteractionService::editComment($readerId, (string) ($body['comment_uuid'] ?? ''), (string) ($body['body'] ?? ''));
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        return $this->ok([
            'comments' => InteractionService::storyCommentThreads((int) $story->id, $readerId),
        ], 'Comment updated');
    }

    public function deleteComment($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        $readerId = (int) $current['model']->id;

        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $body = $request->getBody();
        $target = (string) ($body['comment_uuid'] ?? '');
        $isReply = (string) ($body['kind'] ?? 'comment') === 'reply';

        $error = $isReply
            ? InteractionService::deleteReply($readerId, $target)
            : InteractionService::deleteComment($readerId, $target);
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        return $this->ok([
            'comments' => InteractionService::storyCommentThreads((int) $story->id, $readerId),
        ], 'Deleted');
    }

    public function eligibility($request, string $uuid)
    {
        $current = \app\services\AuthService::current();
        $readerId = (int) $current['model']->id;

        $story = \app\models\Story::findOne(['uuid' => $uuid]);
        if (!$story) {
            return $this->fail('Story not found', 404);
        }

        $reason = InteractionService::ratingBlocker($readerId, (int) $story->id);

        return $this->ok([
            'can_rate' => $reason === null,
            'reason' => $reason,
            'rule' => InteractionService::eligibilityRule(),
            'my_review' => StoryService::myReview($readerId, (int) $story->id),
        ], 'Eligibility');
    }
}
