<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel;

use Andmarruda\InstagramLaravel\Laravel\Contracts\AccessTokenResolver;

/** Default resolver: reads tokens from config('instagram.access_tokens'). */
final class ConfigAccessTokenResolver implements AccessTokenResolver
{
    /** @param array<string, string> $tokens  [igAccountId => token], '*' = any account */
    public function __construct(private readonly array $tokens) {}

    public function resolve(string $igAccountId): ?string
    {
        return $this->tokens[$igAccountId] ?? $this->tokens['*'] ?? null;
    }
}
