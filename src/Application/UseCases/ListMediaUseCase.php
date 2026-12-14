<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\UseCases;

use Andmarruda\InstagramLaravel\Domain\Contracts\MediaClientInterface;
use Andmarruda\InstagramLaravel\Domain\ValueObjects\MediaPage;

final class ListMediaUseCase
{
    public function __construct(
        private readonly MediaClientInterface $mediaClient,
    ) {}

    public function execute(string $igId, string $accessToken, int $limit = 15, ?string $after = null): MediaPage
    {
        return $this->mediaClient->listMedia($igId, $accessToken, $limit, $after);
    }
}
