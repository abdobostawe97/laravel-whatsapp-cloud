<?php

declare(strict_types=1);

namespace WhatsAppCloud\Http;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use WhatsAppCloud\Events\MessageReceived;
use WhatsAppCloud\Events\MessageStatusUpdated;
use WhatsAppCloud\Webhook\SignatureValidator;
use WhatsAppCloud\Webhook\WebhookPayload;

/**
 * Handles the two calls Meta makes to a webhook: the GET subscription
 * handshake and the POST notifications.
 */
final class WebhookController
{
    /**
     * @param array{app_secret?: string|null, webhook?: array{verify_token?: string|null}} $config
     */
    public function __construct(
        private readonly array $config,
        private readonly ?Dispatcher $events = null,
    ) {
    }

    /**
     * The subscription handshake: echo hub.challenge when the verify token matches.
     */
    public function verify(Request $request): Response
    {
        $expected = (string) ($this->config['webhook']['verify_token'] ?? '');

        if ($request->query('hub_mode') !== 'subscribe') {
            return new Response('Forbidden', 403);
        }

        $token = (string) $request->query('hub_verify_token');

        if ($expected === '' || ! hash_equals($expected, $token)) {
            return new Response('Forbidden', 403);
        }

        return new Response((string) $request->query('hub_challenge'), 200);
    }

    /**
     * A notification. Rejected unless the signature matches the app secret.
     */
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) ($this->config['app_secret'] ?? '');

        if ($secret === '') {
            return new JsonResponse(['error' => 'No app secret configured.'], 500);
        }

        $valid = SignatureValidator::isValid(
            $request->getContent(),
            $request->header('X-Hub-Signature-256'),
            $secret,
        );

        if (! $valid) {
            return new JsonResponse(['error' => 'Invalid signature.'], 403);
        }

        $payload = WebhookPayload::fromArray((array) $request->json()->all());

        foreach ($payload->messages as $message) {
            $this->events?->dispatch(new MessageReceived($message));
        }

        foreach ($payload->statuses as $status) {
            $this->events?->dispatch(new MessageStatusUpdated($status));
        }

        return new JsonResponse(['received' => true]);
    }
}
