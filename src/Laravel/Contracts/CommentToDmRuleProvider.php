<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Contracts;

use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmRule;

/**
 * Supplies comment-to-DM rules for an account.
 * Bind your own implementation to load rules from the database.
 */
interface CommentToDmRuleProvider
{
    /** @return CommentToDmRule[] */
    public function rulesFor(string $igAccountId): array;
}
