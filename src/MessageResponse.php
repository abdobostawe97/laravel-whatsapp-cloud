<?php

declare(strict_types=1);

namespace WhatsAppCloud;

final class MessageResponse
{
    /**
     * @param array<string, mixed> $raw
     */
    private function __construct(
        public readonly ?string $messageId,
        public readonly ?string $waId,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromArray(array $body): self
    {
        return new self(
            messageId: $body['messages'][0]['id'] ?? null,
            waId: $body['contacts'][0]['wa_id'] ?? null,
            raw: $body,
        );
    }
}
