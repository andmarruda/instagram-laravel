<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Domain\Contracts;

use Andmarruda\InstagramLaravel\Domain\ValueObjects\Media;
use Andmarruda\InstagramLaravel\Domain\ValueObjects\MediaPage;

interface MediaClientInterface
{
    /**
     * List the account's published posts, newest first.
     *
     * @see https://developers.facebook.com/docs/instagram-platform/instagram-graph-api/reference/ig-user/media
     */
    public function listMedia(string $igId, string $accessToken, int $limit = 15, ?string $after = null): MediaPage;

    public function getMedia(string $mediaId, string $accessToken): Media;
}
