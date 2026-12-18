<?php

declare(strict_types=1);

namespace WhatsAppCloud\Contracts;

use WhatsAppCloud\MessageResponse;

interface WhatsAppClient
{
    /**
     * Send a plain text message.
     */
    public function sendText(string $to, string $body, bool $previewUrl = false): MessageResponse;

    /**
     * Send a pre-approved template message.
     *
     * @param array<int, array<string, mixed>> $components template components (header, body, buttons)
     */
    public function sendTemplate(string $to, string $name, string $language = 'en_US', array $components = []): MessageResponse;

    /**
     * Send media by public link.
     *
     * @param string $type image, video, audio, document or sticker
     */
    public function sendMedia(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null): MessageResponse;

    /**
     * Mark an incoming message as read.
     */
    public function markAsRead(string $messageId): bool;
}
