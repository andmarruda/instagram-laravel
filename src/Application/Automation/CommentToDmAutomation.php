<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Automation;

use Andmarruda\InstagramLaravel\Application\Webhooks\IncomingComment;
use Andmarruda\InstagramLaravel\Domain\Contracts\CommentModerationClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\MessagingClientInterface;

/**
 * Runs comment-to-DM rules against an incoming comment.
 * Framework-free: dedupe and token lookup are passed in as callables.
 */
final class CommentToDmAutomation
{
    public function __construct(
        private readonly MessagingClientInterface $messaging,
        private readonly CommentModerationClientInterface $comments,
    ) {}

    /**
     * @param  CommentToDmRule[]  $rules
     * @param  callable(string $commentId): bool  $claim  Returns false if the comment was already handled.
     * @return CommentToDmRule|null The rule that fired, if any.
     */
    public function handle(IncomingComment $comment, array $rules, string $accessToken, callable $claim): ?CommentToDmRule
    {
        // Ignore our own replies and replies inside threads.
        if ($comment->isFromAccount() || $comment->parentId !== null) {
            return null;
        }

        foreach ($rules as $rule) {
            if (!$rule->matches($comment->accountId, $comment->mediaId, $comment->text)) {
                continue;
            }

            if (!$claim($comment->commentId)) {
                return null;
            }

            $this->messaging->sendPrivateReply($comment->accountId, $accessToken, $comment->commentId, $rule->dm);

            if ($rule->publicReply !== null && trim($rule->publicReply) !== '') {
                $this->comments->replyToComment($comment->commentId, $accessToken, $rule->publicReply);
            }

            return $rule;
        }

        return null;
    }
}
