<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Tests\Unit\Infrastructure\Http;

use Andmarruda\InstagramLaravel\Infrastructure\Http\Exceptions\InstagramMediaException;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramMediaHttpAdapter;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class InstagramMediaHttpAdapterTest extends TestCase
{
    public function test_list_media_requests_fields_limit_and_cursor(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')->with(
            'GET',
            'https://graph.instagram.com/v21.0/123/media',
            [
                'headers' => ['Authorization' => 'Bearer tok'],
                'query'   => ['fields' => InstagramMediaHttpAdapter::FIELDS, 'limit' => 100, 'after' => 'CUR'],
            ],
        )->willReturn(new Response(200, [], json_encode([
            'data'   => [[
                'id' => 'm1', 'media_type' => 'VIDEO', 'media_product_type' => 'REELS', 'caption' => 'Comente KIT',
                'thumbnail_url' => 'https://t', 'media_url' => 'https://v', 'permalink' => 'https://p', 'comments_count' => 4,
            ]],
            'paging' => ['cursors' => ['before' => 'B', 'after' => 'A'], 'next' => 'https://next'],
        ])));

        $page = (new InstagramMediaHttpAdapter($client))->listMedia('123', 'tok', 500, 'CUR');

        $this->assertCount(1, $page->items);
        $this->assertSame('m1', $page->items[0]->id);
        $this->assertTrue($page->items[0]->isVideo());
        $this->assertSame('https://t', $page->items[0]->previewUrl());
        $this->assertSame(4, $page->items[0]->commentsCount);
        $this->assertSame('A', $page->nextCursor);
        $this->assertTrue($page->hasMore());
        $this->assertNull($page->previousCursor);
    }

    public function test_last_page_has_no_next_cursor(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('request')->willReturn(new Response(200, [], json_encode([
            'data' => [], 'paging' => ['cursors' => ['before' => 'B', 'after' => 'A']],
        ])));

        $page = (new InstagramMediaHttpAdapter($client))->listMedia('123', 'tok');

        $this->assertFalse($page->hasMore());
    }

    public function test_get_media(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')
            ->with('GET', 'https://graph.instagram.com/v21.0/m1', $this->anything())
            ->willReturn(new Response(200, [], json_encode(['id' => 'm1', 'media_type' => 'IMAGE', 'media_url' => 'https://i'])));

        $media = (new InstagramMediaHttpAdapter($client))->getMedia('m1', 'tok');

        $this->assertFalse($media->isVideo());
        $this->assertSame('https://i', $media->previewUrl());
    }

    public function test_api_error_throws(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('request')->willReturn(new Response(200, [], json_encode(['error' => ['message' => 'bad', 'code' => 190]])));

        $this->expectException(InstagramMediaException::class);
        $this->expectExceptionCode(190);

        (new InstagramMediaHttpAdapter($client))->listMedia('123', 'tok');
    }
}
