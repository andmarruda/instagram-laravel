<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Webhooks;

final class IncomingMessage
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $senderId,
        public readonly string $messageId,
        public readonly string $text,
        public readonly bool $isEcho,
    ) {}
}
