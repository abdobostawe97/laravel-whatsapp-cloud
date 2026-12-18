<?php

declare(strict_types=1);

namespace WhatsAppCloud\Webhook;

final class SignatureValidator
{
    /**
     * Verify the X-Hub-Signature-256 header Meta sends with every webhook.
     *
     * @param string      $payload         the raw request body, exactly as received
     * @param string|null $signatureHeader the header value, "sha256=<hex>"
     * @param string      $appSecret       the app secret from the Meta app dashboard
     */
    public static function isValid(string $payload, ?string $signatureHeader, string $appSecret): bool
    {
        if ($signatureHeader === null || $signatureHeader === '' || $appSecret === '') {
            return false;
        }

        if (! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $appSecret), substr($signatureHeader, 7));
    }
}
