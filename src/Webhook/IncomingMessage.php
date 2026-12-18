<?php

declare(strict_types=1);

namespace WhatsAppCloud\Webhook;

final class IncomingMessage
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $from,
        public readonly string $type,
        public readonly ?string $text,
        public readonly ?string $mediaId,
        public readonly ?string $contactName,
        public readonly string $timestamp,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $message
     */
    public static function fromArray(array $message, ?string $contactName = null): self
    {
        $type = (string) ($message['type'] ?? 'unknown');

        return new self(
            id: (string) ($message['id'] ?? ''),
            from: (string) ($message['from'] ?? ''),
            type: $type,
            text: isset($message['text']['body']) ? (string) $message['text']['body'] : null,
            mediaId: isset($message[$type]['id']) ? (string) $message[$type]['id'] : null,
            contactName: $contactName,
            timestamp: (string) ($message['timestamp'] ?? ''),
            raw: $message,
        );
    }

    public function isText(): bool
    {
        return $this->type === 'text' && $this->text !== null;
    }

    public function hasMedia(): bool
    {
        return in_array($this->type, ['image', 'video', 'audio', 'document', 'sticker'], true);
    }
}
