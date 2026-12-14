<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel;

use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmRule;
use Andmarruda\InstagramLaravel\Laravel\Contracts\CommentToDmRuleProvider;

/** Default provider: reads rules from config('instagram.comment_to_dm.rules'). */
final class ConfigCommentToDmRuleProvider implements CommentToDmRuleProvider
{
    /** @param array<int, array<string, mixed>> $rules */
    public function __construct(private readonly array $rules) {}

    public function rulesFor(string $igAccountId): array
    {
        return array_map(CommentToDmRule::fromArray(...), $this->rules);
    }
}
