<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Webhooks;

final class IncomingComment
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $commentId,
        public readonly string $text,
        public readonly ?string $mediaId,
        public readonly ?string $fromId,
        public readonly ?string $fromUsername,
        public readonly ?string $parentId = null,
    ) {}

    /** True when the account itself wrote the comment (e.g. our own public reply). */
    public function isFromAccount(): bool
    {
        return $this->fromId !== null && $this->fromId === $this->accountId;
    }
}
