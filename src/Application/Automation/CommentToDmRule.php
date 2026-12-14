<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Automation;

/**
 * "Comment KEYWORD and receive a DM" rule.
 */
final class CommentToDmRule
{
    /**
     * @param  string[]  $keywords  Matched as whole words, case- and accent-insensitive.
     * @param  string|null  $mediaId  Restrict to one post; null = every post.
     * @param  string|null  $accountId  Restrict to one connected account; null = any.
     */
    public function __construct(
        public readonly array $keywords,
        public readonly string $dm,
        public readonly ?string $publicReply = null,
        public readonly ?string $mediaId = null,
        public readonly ?string $accountId = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            keywords: array_values((array) ($data['keywords'] ?? $data['keyword'] ?? [])),
            dm: (string) ($data['dm'] ?? ''),
            publicReply: $data['public_reply'] ?? null,
            mediaId: isset($data['media_id']) ? (string) $data['media_id'] : null,
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
        );
    }

    public function matches(string $accountId, ?string $mediaId, string $text): bool
    {
        if ($this->accountId !== null && $this->accountId !== $accountId) {
            return false;
        }

        if ($this->mediaId !== null && $this->mediaId !== $mediaId) {
            return false;
        }

        $haystack = ' ' . self::normalize($text) . ' ';

        foreach ($this->keywords as $keyword) {
            $needle = self::normalize((string) $keyword);

            if ($needle !== '' && str_contains($haystack, " {$needle} ")) {
                return true;
            }
        }

        return false;
    }

    /** Lowercase, strip accents, turn punctuation/emoji into spaces. */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $text = $ascii === false ? $text : $ascii;
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '';

        return trim($text);
    }
}
