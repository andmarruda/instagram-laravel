<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\UseCases;

use Andmarruda\InstagramLaravel\Domain\Contracts\MediaClientInterface;
use Andmarruda\InstagramLaravel\Domain\ValueObjects\Media;

final class GetMediaUseCase
{
    public function __construct(
        private readonly MediaClientInterface $mediaClient,
    ) {}

    public function execute(string $mediaId, string $accessToken): Media
    {
        return $this->mediaClient->getMedia($mediaId, $accessToken);
    }
}
