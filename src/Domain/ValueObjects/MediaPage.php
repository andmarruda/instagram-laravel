<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Domain\ValueObjects;

/** One page of the account's posts, newest first. */
final class MediaPage
{
    /** @param Media[] $items */
    public function __construct(
        public readonly array $items,
        public readonly ?string $nextCursor,
        public readonly ?string $previousCursor,
    ) {}

    /** @param array<string, mixed> $body */
    public static function fromApiResponse(array $body): self
    {
        $cursors = $body['paging']['cursors'] ?? [];

        return new self(
            items: array_map(Media::fromApiResponse(...), $body['data'] ?? []),
            // Graph only returns "next" when there really is an older page.
            nextCursor: isset($body['paging']['next']) ? ($cursors['after'] ?? null) : null,
            previousCursor: isset($body['paging']['previous']) ? ($cursors['before'] ?? null) : null,
        );
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }
}
