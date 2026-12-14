<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Infrastructure\Http;

use Andmarruda\InstagramLaravel\Domain\Contracts\MessagingClientInterface;
use Andmarruda\InstagramLaravel\Infrastructure\Http\Concerns\GraphApiTrait;
use Andmarruda\InstagramLaravel\Infrastructure\Http\Exceptions\InstagramMessagingException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

final class InstagramMessagingHttpAdapter implements MessagingClientInterface
{
    use GraphApiTrait;

    public function __construct(
        private readonly ClientInterface $httpClient,
    ) {}

    public function sendPrivateReply(string $igId, string $accessToken, string $commentId, string $text): string
    {
        return $this->send($igId, $accessToken, ['comment_id' => $commentId], $text, 'private reply');
    }

    public function sendMessage(string $igId, string $accessToken, string $recipientId, string $text): string
    {
        return $this->send($igId, $accessToken, ['id' => $recipientId], $text, 'message');
    }

    /** @param array<string, string> $recipient */
    private function send(string $igId, string $accessToken, array $recipient, string $text, string $what): string
    {
        if (trim($text) === '') {
            throw new InstagramMessagingException("Cannot send an empty {$what}.");
        }

        try {
            $response = $this->httpClient->request('POST', $this->url("{$igId}/messages"), [
                'headers' => $this->buildHeaders($accessToken, json: true),
                'json'    => [
                    'recipient' => $recipient,
                    'message'   => ['text' => $text],
                ],
            ]);

            $body = $this->decode($response->getBody());
        } catch (GuzzleException $e) {
            throw new InstagramMessagingException("Failed to send {$what}: " . $e->getMessage(), previous: $e);
        }

        if (isset($body['error'])) {
            throw new InstagramMessagingException(
                $body['error']['message'] ?? 'Unknown Instagram Messaging error',
                (int) ($body['error']['code'] ?? 0),
            );
        }

        return (string) ($body['message_id'] ?? '');
    }
}
