<?php

declare(strict_types=1);

namespace WhatsAppCloud;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use WhatsAppCloud\Contracts\WhatsAppClient as WhatsAppClientContract;
use WhatsAppCloud\Exceptions\WhatsAppException;

final class WhatsAppClient implements WhatsAppClientContract
{
    /**
     * @param array{token?: string|null, phone_number_id?: string|null, base_url?: string, api_version?: string} $config
     */
    public function __construct(
        private readonly Factory $http,
        private readonly array $config,
    ) {
    }

    public function sendText(string $to, string $body, bool $previewUrl = false): MessageResponse
    {
        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => 'text',
            'text' => [
                'preview_url' => $previewUrl,
                'body' => $body,
            ],
        ]);
    }

    public function sendTemplate(string $to, string $name, string $language = 'en_US', array $components = []): MessageResponse
    {
        $template = [
            'name' => $name,
            'language' => ['code' => $language],
        ];

        if ($components !== []) {
            $template['components'] = $components;
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => 'template',
            'template' => $template,
        ]);
    }

    public function sendMedia(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null): MessageResponse
    {
        $media = ['link' => $link];

        if ($caption !== null) {
            $media['caption'] = $caption;
        }

        if ($filename !== null && $type === 'document') {
            $media['filename'] = $filename;
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => $type,
            $type => $media,
        ]);
    }

    public function markAsRead(string $messageId): bool
    {
        $response = $this->request()->post($this->endpoint(), [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
        ]);

        if ($response->failed()) {
            throw WhatsAppException::fromResponse($response->status(), (array) $response->json());
        }

        return true;
    }

    /**
     * The messages endpoint this client posts to.
     */
    public function endpoint(): string
    {
        $base = rtrim($this->config['base_url'] ?? 'https://graph.facebook.com', '/');
        $version = trim($this->config['api_version'] ?? 'v27.0', '/');
        $phoneNumberId = $this->config['phone_number_id'] ?? '';

        return "{$base}/{$version}/{$phoneNumberId}/messages";
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function send(array $payload): MessageResponse
    {
        $response = $this->request()->post($this->endpoint(), $payload);

        if ($response->failed()) {
            throw WhatsAppException::fromResponse($response->status(), (array) $response->json());
        }

        return MessageResponse::fromArray((array) $response->json());
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->withToken((string) ($this->config['token'] ?? ''))
            ->acceptJson()
            ->asJson();
    }

    /**
     * WhatsApp expects the number in international format without a plus sign.
     */
    private function normalizeNumber(string $number): string
    {
        return preg_replace('/[^0-9]/', '', $number) ?? $number;
    }
}
