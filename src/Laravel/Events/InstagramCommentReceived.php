<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Events;

use Andmarruda\InstagramLaravel\Application\Webhooks\IncomingComment;

final class InstagramCommentReceived
{
    public function __construct(public readonly IncomingComment $comment) {}
}
