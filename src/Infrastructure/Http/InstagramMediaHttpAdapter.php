<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Infrastructure\Http;

use Andmarruda\InstagramLaravel\Domain\Contracts\MediaClientInterface;
use Andmarruda\InstagramLaravel\Domain\ValueObjects\Media;
use Andmarruda\InstagramLaravel\Domain\ValueObjects\MediaPage;
use Andmarruda\InstagramLaravel\Infrastructure\Http\Concerns\GraphApiTrait;
use Andmarruda\InstagramLaravel\Infrastructure\Http\Exceptions\InstagramMediaException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

final class InstagramMediaHttpAdapter implements MediaClientInterface
{
    use GraphApiTrait;

    public const FIELDS = 'id,media_type,media_product_type,caption,media_url,thumbnail_url,permalink,timestamp,comments_count,like_count';

    /** Graph API maximum page size for /media. */
    private const MAX_LIMIT = 100;

    public function __construct(
        private readonly ClientInterface $httpClient,
    ) {}

    public function listMedia(string $igId, string $accessToken, int $limit = 25, ?string $after = null): MediaPage
    {
        $query = [
            'fields' => self::FIELDS,
            'limit'  => max(1, min($limit, self::MAX_LIMIT)),
        ];

        if ($after !== null && $after !== '') {
            $query['after'] = $after;
        }

        return MediaPage::fromApiResponse($this->get("{$igId}/media", $accessToken, $query, 'list media'));
    }

    public function getMedia(string $mediaId, string $accessToken): Media
    {
        return Media::fromApiResponse($this->get($mediaId, $accessToken, ['fields' => self::FIELDS], 'get media'));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, string $accessToken, array $query, string $what): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->url($path), [
                'headers' => $this->buildHeaders($accessToken),
                'query'   => $query,
            ]);

            $body = $this->decode($response->getBody());
        } catch (GuzzleException $e) {
            throw new InstagramMediaException("Failed to {$what}: " . $e->getMessage(), previous: $e);
        }

        if (isset($body['error'])) {
            throw new InstagramMediaException(
                $body['error']['message'] ?? 'Unknown Instagram Media error',
                (int) ($body['error']['code'] ?? 0),
            );
        }

        return $body;
    }
}
