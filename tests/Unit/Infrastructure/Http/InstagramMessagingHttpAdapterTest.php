<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Tests\Unit\Infrastructure\Http;

use Andmarruda\InstagramLaravel\Infrastructure\Http\Exceptions\InstagramMessagingException;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramMessagingHttpAdapter;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class InstagramMessagingHttpAdapterTest extends TestCase
{
    public function test_private_reply_targets_the_comment(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')->with(
            'POST',
            'https://graph.instagram.com/v21.0/123/messages',
            [
                'headers' => ['Authorization' => 'Bearer tok', 'Content-Type' => 'application/json'],
                'json'    => ['recipient' => ['comment_id' => 'c1'], 'message' => ['text' => 'oi']],
            ],
        )->willReturn(new Response(200, [], json_encode(['recipient_id' => 'u1', 'message_id' => 'm1'])));

        $id = (new InstagramMessagingHttpAdapter($client))->sendPrivateReply('123', 'tok', 'c1', 'oi');

        $this->assertSame('m1', $id);
    }

    public function test_send_message_targets_the_user(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')
            ->with('POST', $this->anything(), $this->callback(
                fn (array $o) => $o['json']['recipient'] === ['id' => 'u1'],
            ))
            ->willReturn(new Response(200, [], json_encode(['message_id' => 'm2'])));

        $this->assertSame('m2', (new InstagramMessagingHttpAdapter($client))->sendMessage('123', 'tok', 'u1', 'oi'));
    }

    public function test_api_error_throws(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('request')->willReturn(new Response(200, [], json_encode(['error' => ['message' => 'nope', 'code' => 10]])));

        $this->expectException(InstagramMessagingException::class);
        $this->expectExceptionCode(10);

        (new InstagramMessagingHttpAdapter($client))->sendPrivateReply('123', 'tok', 'c1', 'oi');
    }

    public function test_empty_text_is_rejected_without_calling_the_api(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->never())->method('request');

        $this->expectException(InstagramMessagingException::class);

        (new InstagramMessagingHttpAdapter($client))->sendPrivateReply('123', 'tok', 'c1', '  ');
    }
}
