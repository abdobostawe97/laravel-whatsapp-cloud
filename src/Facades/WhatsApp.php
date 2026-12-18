<?php

declare(strict_types=1);

namespace WhatsAppCloud\Facades;

use Illuminate\Support\Facades\Facade;
use WhatsAppCloud\Contracts\WhatsAppClient;
use WhatsAppCloud\FakeWhatsAppClient;

/**
 * @method static \WhatsAppCloud\MessageResponse sendText(string $to, string $body, bool $previewUrl = false)
 * @method static \WhatsAppCloud\MessageResponse sendTemplate(string $to, string $name, string $language = 'en_US', array $components = [])
 * @method static \WhatsAppCloud\MessageResponse sendMedia(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null)
 * @method static bool markAsRead(string $messageId)
 *
 * @see \WhatsAppCloud\WhatsAppClient
 */
final class WhatsApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WhatsAppClient::class;
    }

    /**
     * Swap the real client for a recording fake.
     */
    public static function fake(): FakeWhatsAppClient
    {
        $fake = new FakeWhatsAppClient();

        static::swap($fake);

        return $fake;
    }
}
