<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\UseCases;

use Andmarruda\InstagramLaravel\Domain\Contracts\MessagingClientInterface;

final class SendPrivateReplyUseCase
{
    public function __construct(
        private readonly MessagingClientInterface $messagingClient,
    ) {}

    public function execute(string $igId, string $accessToken, string $commentId, string $text): string
    {
        return $this->messagingClient->sendPrivateReply($igId, $accessToken, $commentId, $text);
    }
}
