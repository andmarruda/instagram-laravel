<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Tests\Unit\Application\Webhooks;

use Andmarruda\InstagramLaravel\Application\Webhooks\WebhookPayloadParser;
use Andmarruda\InstagramLaravel\Application\Webhooks\WebhookSignature;
use PHPUnit\Framework\TestCase;

class WebhookTest extends TestCase
{
    public function test_signature_validation(): void
    {
        $body = '{"a":1}';
        $sig  = 'sha256=' . hash_hmac('sha256', $body, 'secret');

        $this->assertTrue(WebhookSignature::isValid($body, $sig, 'secret'));
        $this->assertFalse(WebhookSignature::isValid($body, $sig, 'other'));
        $this->assertFalse(WebhookSignature::isValid($body . ' ', $sig, 'secret'));
        $this->assertFalse(WebhookSignature::isValid($body, null, 'secret'));
        $this->assertFalse(WebhookSignature::isValid($body, $sig, ''));
    }

    public function test_parses_comments_and_messages(): void
    {
        $parsed = WebhookPayloadParser::parse([
            'object' => 'instagram',
            'entry'  => [[
                'id'      => 'acc',
                'changes' => [[
                    'field' => 'comments',
                    'value' => ['id' => 'c1', 'text' => 'KIT', 'from' => ['id' => 'u1', 'username' => 'ana'], 'media' => ['id' => 'm1']],
                ], ['field' => 'mentions', 'value' => ['x' => 1]]],
                'messaging' => [
                    ['sender' => ['id' => 'u1'], 'message' => ['mid' => 'mid1', 'text' => 'ana@x.com']],
                    ['sender' => ['id' => 'acc'], 'message' => ['mid' => 'mid2', 'text' => 'oi', 'is_echo' => true]],
                ],
            ]],
        ]);

        $this->assertCount(1, $parsed['comments']);
        $c = $parsed['comments'][0];
        $this->assertSame(['acc', 'c1', 'KIT', 'm1', 'u1', 'ana'], [$c->accountId, $c->commentId, $c->text, $c->mediaId, $c->fromId, $c->fromUsername]);

        $this->assertCount(2, $parsed['messages']);
        $this->assertSame('ana@x.com', $parsed['messages'][0]->text);
        $this->assertTrue($parsed['messages'][1]->isEcho);
    }

    public function test_ignores_other_objects(): void
    {
        $this->assertSame(['comments' => [], 'messages' => []], WebhookPayloadParser::parse(['object' => 'page', 'entry' => [['id' => 'x']]]));
    }
}
