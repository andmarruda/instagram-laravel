<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Webhooks;

/**
 * Validates the X-Hub-Signature-256 header Meta sends with every webhook.
 */
final class WebhookSignature
{
    public static function isValid(string $rawBody, ?string $header, string $appSecret): bool
    {
        if ($header === null || $appSecret === '' || !str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $appSecret);

        return hash_equals($expected, $header);
    }
}
