<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Contracts;

/**
 * Finds the access token of a connected Instagram account.
 * Bind your own implementation (e.g. reading from the database) in a service provider.
 */
interface AccessTokenResolver
{
    public function resolve(string $igAccountId): ?string;
}
