<?php

declare(strict_types=1);

namespace WhatsAppCloud\Events;

use WhatsAppCloud\Webhook\MessageStatus;

/**
 * Dispatched when the platform reports a new status for a message we sent.
 */
final class MessageStatusUpdated
{
    public function __construct(public readonly MessageStatus $status)
    {
    }
}
