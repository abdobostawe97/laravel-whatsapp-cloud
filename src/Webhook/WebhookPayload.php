<?php

declare(strict_types=1);

namespace WhatsAppCloud\Webhook;

/**
 * A parsed WhatsApp webhook notification: the incoming messages and the
 * status updates it carries, across every entry and change.
 */
final class WebhookPayload
{
    /**
     * @param list<IncomingMessage> $messages
     * @param list<MessageStatus>   $statuses
     * @param array<string, mixed>  $raw
     */
    private function __construct(
        public readonly array $messages,
        public readonly array $statuses,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $messages = [];
        $statuses = [];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];

                $names = [];
                foreach ($value['contacts'] ?? [] as $contact) {
                    if (isset($contact['wa_id'])) {
                        $names[(string) $contact['wa_id']] = $contact['profile']['name'] ?? null;
                    }
                }

                foreach ($value['messages'] ?? [] as $message) {
                    $from = (string) ($message['from'] ?? '');

                    $messages[] = IncomingMessage::fromArray($message, $names[$from] ?? null);
                }

                foreach ($value['statuses'] ?? [] as $status) {
                    $statuses[] = MessageStatus::fromArray($status);
                }
            }
        }

        return new self($messages, $statuses, $payload);
    }

    public function isEmpty(): bool
    {
        return $this->messages === [] && $this->statuses === [];
    }

    /**
     * @return list<IncomingMessage>
     */
    public function textMessages(): array
    {
        return array_values(array_filter($this->messages, static fn (IncomingMessage $m): bool => $m->isText()));
    }
}
