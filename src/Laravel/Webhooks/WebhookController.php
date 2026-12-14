<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel\Webhooks;

use Andmarruda\InstagramLaravel\Application\Webhooks\WebhookPayloadParser;
use Andmarruda\InstagramLaravel\Application\Webhooks\WebhookSignature;
use Andmarruda\InstagramLaravel\Laravel\Events\InstagramCommentReceived;
use Andmarruda\InstagramLaravel\Laravel\Events\InstagramMessageReceived;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class WebhookController
{
    /** GET: Meta's subscription handshake. */
    public function verify(Request $request): Response
    {
        $expected = (string) config('instagram.webhook.verify_token');

        if (
            $expected !== ''
            && $request->query('hub_mode') === 'subscribe'
            && hash_equals($expected, (string) $request->query('hub_verify_token'))
        ) {
            return new Response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
        }

        return new Response('Forbidden', 403);
    }

    /** POST: events. Validates the signature, dispatches events, answers fast. */
    public function handle(Request $request, Dispatcher $events): Response
    {
        $raw = $request->getContent();

        if (!WebhookSignature::isValid($raw, $request->header('X-Hub-Signature-256'), (string) config('instagram.client_secret'))) {
            return new Response('Invalid signature', 403);
        }

        $parsed = WebhookPayloadParser::parse(json_decode($raw, true) ?: []);

        foreach ($parsed['comments'] as $comment) {
            $events->dispatch(new InstagramCommentReceived($comment));
        }

        foreach ($parsed['messages'] as $message) {
            if (!$message->isEcho) {
                $events->dispatch(new InstagramMessageReceived($message));
            }
        }

        return new Response('EVENT_RECEIVED', 200);
    }
}
