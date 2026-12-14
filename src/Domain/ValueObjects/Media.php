<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Domain\ValueObjects;

/** A published post (image, video/reel or carousel) of the account. */
final class Media
{
    public function __construct(
        public readonly string $id,
        public readonly string $mediaType,
        public readonly ?string $mediaProductType,
        public readonly ?string $caption,
        public readonly ?string $mediaUrl,
        public readonly ?string $thumbnailUrl,
        public readonly ?string $permalink,
        public readonly ?string $timestamp,
        public readonly ?int $commentsCount,
        public readonly ?int $likeCount,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromApiResponse(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            mediaType: (string) ($data['media_type'] ?? ''),
            mediaProductType: $data['media_product_type'] ?? null,
            caption: $data['caption'] ?? null,
            mediaUrl: $data['media_url'] ?? null,
            thumbnailUrl: $data['thumbnail_url'] ?? null,
            permalink: $data['permalink'] ?? null,
            timestamp: $data['timestamp'] ?? null,
            commentsCount: isset($data['comments_count']) ? (int) $data['comments_count'] : null,
            likeCount: isset($data['like_count']) ? (int) $data['like_count'] : null,
        );
    }

    public function isVideo(): bool
    {
        return $this->mediaType === 'VIDEO';
    }

    /** Image to show in a picker: video thumbnail, or the image itself. */
    public function previewUrl(): ?string
    {
        return $this->thumbnailUrl ?? $this->mediaUrl;
    }
}
