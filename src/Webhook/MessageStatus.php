<?php

declare(strict_types=1);

namespace WhatsAppCloud\Webhook;

final class MessageStatus
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly string $recipientId,
        public readonly string $timestamp,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $status
     */
    public static function fromArray(array $status): self
    {
        return new self(
            id: (string) ($status['id'] ?? ''),
            status: (string) ($status['status'] ?? ''),
            recipientId: (string) ($status['recipient_id'] ?? ''),
            timestamp: (string) ($status['timestamp'] ?? ''),
            raw: $status,
        );
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
