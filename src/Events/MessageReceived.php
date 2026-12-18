<?php

declare(strict_types=1);

namespace WhatsAppCloud\Events;

use WhatsAppCloud\Webhook\IncomingMessage;

/**
 * Dispatched when an incoming message arrives on the webhook.
 */
final class MessageReceived
{
    public function __construct(public readonly IncomingMessage $message)
    {
    }
}
