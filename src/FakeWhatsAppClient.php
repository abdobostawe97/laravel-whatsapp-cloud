<?php

declare(strict_types=1);

namespace WhatsAppCloud;

use RuntimeException;
use WhatsAppCloud\Contracts\WhatsAppClient;

/**
 * Records outgoing calls instead of hitting the API. Swap it in with
 * WhatsApp::fake() and assert on what your application tried to send.
 */
final class FakeWhatsAppClient implements WhatsAppClient
{
    /**
     * @var list<array{to: string, body: string, preview_url: bool}>
     */
    public array $texts = [];

    /**
     * @var list<array{to: string, name: string, language: string, components: array<int, mixed>}>
     */
    public array $templates = [];

    /**
     * @var list<array{to: string, type: string, link: string, caption: ?string, filename: ?string}>
     */
    public array $media = [];

    /**
     * @var list<string>
     */
    public array $readReceipts = [];

    public int $nextId = 1;

    public function sendText(string $to, string $body, bool $previewUrl = false): MessageResponse
    {
        $this->texts[] = ['to' => $to, 'body' => $body, 'preview_url' => $previewUrl];

        return $this->response();
    }

    public function sendTemplate(string $to, string $name, string $language = 'en_US', array $components = []): MessageResponse
    {
        $this->templates[] = [
            'to' => $to,
            'name' => $name,
            'language' => $language,
            'components' => $components,
        ];

        return $this->response();
    }

    public function sendMedia(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null): MessageResponse
    {
        $this->media[] = [
            'to' => $to,
            'type' => $type,
            'link' => $link,
            'caption' => $caption,
            'filename' => $filename,
        ];

        return $this->response();
    }

    public function markAsRead(string $messageId): bool
    {
        $this->readReceipts[] = $messageId;

        return true;
    }

    public function assertTextSent(string $to, string $body): void
    {
        foreach ($this->texts as $text) {
            if ($text['to'] === $to && $text['body'] === $body) {
                return;
            }
        }

        throw new RuntimeException("No text message to {$to} with that body was sent.");
    }

    public function assertNothingSent(): void
    {
        if ($this->texts !== [] || $this->templates !== [] || $this->media !== []) {
            throw new RuntimeException('Expected no messages to be sent, but some were.');
        }
    }

    private function response(): MessageResponse
    {
        return MessageResponse::fromArray([
            'messaging_product' => 'whatsapp',
            'contacts' => [['input' => 'x', 'wa_id' => 'x']],
            'messages' => [['id' => 'wamid.fake' . $this->nextId++, 'message_status' => 'accepted']],
        ]);
    }
}
