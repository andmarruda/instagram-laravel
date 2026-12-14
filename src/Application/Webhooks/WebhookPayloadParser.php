<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Application\Webhooks;

/**
 * Turns a raw Instagram webhook payload into typed events.
 */
final class WebhookPayloadParser
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{comments: IncomingComment[], messages: IncomingMessage[]}
     */
    public static function parse(array $payload): array
    {
        $comments = [];
        $messages = [];

        if (($payload['object'] ?? null) !== 'instagram') {
            return ['comments' => $comments, 'messages' => $messages];
        }

        foreach ($payload['entry'] ?? [] as $entry) {
            $accountId = (string) ($entry['id'] ?? '');

            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'comments' || !isset($change['value']['id'])) {
                    continue;
                }

                $v = $change['value'];
                $comments[] = new IncomingComment(
                    accountId: $accountId,
                    commentId: (string) $v['id'],
                    text: (string) ($v['text'] ?? ''),
                    mediaId: isset($v['media']['id']) ? (string) $v['media']['id'] : null,
                    fromId: isset($v['from']['id']) ? (string) $v['from']['id'] : null,
                    fromUsername: $v['from']['username'] ?? null,
                    parentId: isset($v['parent_id']) ? (string) $v['parent_id'] : null,
                );
            }

            foreach ($entry['messaging'] ?? [] as $event) {
                if (!isset($event['message']['mid'])) {
                    continue;
                }

                $messages[] = new IncomingMessage(
                    accountId: $accountId,
                    senderId: (string) ($event['sender']['id'] ?? ''),
                    messageId: (string) $event['message']['mid'],
                    text: (string) ($event['message']['text'] ?? ''),
                    isEcho: (bool) ($event['message']['is_echo'] ?? false),
                );
            }
        }

        return ['comments' => $comments, 'messages' => $messages];
    }
}
