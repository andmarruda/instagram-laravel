<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Listeners;

use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmAutomation;
use Andmarruda\InstagramLaravel\Laravel\Contracts\AccessTokenResolver;
use Andmarruda\InstagramLaravel\Laravel\Contracts\CommentToDmRuleProvider;
use Andmarruda\InstagramLaravel\Laravel\Events\CommentToDmSent;
use Andmarruda\InstagramLaravel\Laravel\Events\InstagramCommentReceived;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queued: the webhook answers 200 immediately and the DM is sent by a worker.
 * Without a queue worker (QUEUE_CONNECTION=sync) it runs inline.
 */
final class HandleCommentToDm implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(
        private readonly CommentToDmAutomation $automation,
        private readonly CommentToDmRuleProvider $rules,
        private readonly AccessTokenResolver $tokens,
        private readonly Cache $cache,
        private readonly Dispatcher $events,
    ) {}

    public function handle(InstagramCommentReceived $event): void
    {
        $comment = $event->comment;
        $rules   = $this->rules->rulesFor($comment->accountId);
        $token   = $rules === [] ? null : $this->tokens->resolve($comment->accountId);

        if ($token === null) {
            return;
        }

        // Meta retries webhooks; claim each comment once (8 days > 7-day private-reply window).
        $claim = fn (string $commentId): bool =>
            $this->cache->add("instagram:comment-to-dm:{$commentId}", true, 60 * 60 * 24 * 8);

        $rule = $this->automation->handle($comment, $rules, $token, $claim);

        if ($rule !== null) {
            $this->events->dispatch(new CommentToDmSent($comment, $rule));
        }
    }
}
