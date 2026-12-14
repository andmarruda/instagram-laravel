<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Events;

use Andmarruda\InstagramLaravel\Application\Webhooks\IncomingMessage;

/** A user replied in DM. Opens Meta's 24h window: use Instagram::sendMessage() to answer. */
final class InstagramMessageReceived
{
    public function __construct(public readonly IncomingMessage $message) {}
}
