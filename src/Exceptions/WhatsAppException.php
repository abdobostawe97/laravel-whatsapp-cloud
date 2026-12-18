<?php

declare(strict_types=1);

namespace WhatsAppCloud\Exceptions;

use RuntimeException;

final class WhatsAppException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?int $errorCode = null,
        public readonly ?string $errorType = null,
        public readonly ?string $fbtraceId = null,
    ) {
        parent::__construct($message, $errorCode ?? 0);
    }

    /**
     * @param array<string, mixed> $body decoded error body
     */
    public static function fromResponse(int $statusCode, array $body): self
    {
        $error = $body['error'] ?? [];

        return new self(
            message: is_string($error['message'] ?? null)
                ? $error['message']
                : 'The WhatsApp Cloud API rejected the request.',
            statusCode: $statusCode,
            errorCode: isset($error['code']) ? (int) $error['code'] : null,
            errorType: isset($error['type']) ? (string) $error['type'] : null,
            fbtraceId: isset($error['fbtrace_id']) ? (string) $error['fbtrace_id'] : null,
        );
    }
}
