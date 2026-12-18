<?php

declare(strict_types=1);

namespace WhatsAppCloud\Tests;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use WhatsAppCloud\Events\MessageReceived;
use WhatsAppCloud\Events\MessageStatusUpdated;
use WhatsAppCloud\Http\WebhookController;
use WhatsAppCloud\Webhook\SignatureValidator;
use WhatsAppCloud\Webhook\WebhookPayload;

final class WebhookTest extends TestCase
{
    private const SECRET = 'app-secret';

    private const PAYLOAD = [
        'object' => 'whatsapp_business_account',
        'entry' => [[
            'id' => '102290129340398',
            'changes' => [[
                'field' => 'messages',
                'value' => [
                    'messaging_product' => 'whatsapp',
                    'metadata' => [
                        'display_phone_number' => '15550001111',
                        'phone_number_id' => '1234567890',
                    ],
                    'contacts' => [[
                        'profile' => ['name' => 'Abdo'],
                        'wa_id' => '201234567890',
                    ]],
                    'messages' => [[
                        'from' => '201234567890',
                        'id' => 'wamid.INBOUND1',
                        'timestamp' => '1766000000',
                        'type' => 'text',
                        'text' => ['body' => 'مرحبا'],
                    ]],
                ],
            ]],
        ]],
    ];

    protected function setUp(): void
    {
        $app = new Container();
        $app->instance('events', new Dispatcher($app));
        Container::setInstance($app);
    }

    public function test_the_signature_validator_accepts_a_correct_signature(): void
    {
        $body = json_encode(self::PAYLOAD);
        $signature = 'sha256=' . hash_hmac('sha256', $body, self::SECRET);

        $this->assertTrue(SignatureValidator::isValid($body, $signature, self::SECRET));
    }

    public function test_the_signature_validator_rejects_bad_input(): void
    {
        $body = '{"a":1}';

        $this->assertFalse(SignatureValidator::isValid($body, 'sha256=' . str_repeat('a', 64), self::SECRET));
        $this->assertFalse(SignatureValidator::isValid($body, null, self::SECRET));
        $this->assertFalse(SignatureValidator::isValid($body, '', self::SECRET));
        $this->assertFalse(SignatureValidator::isValid($body, hash_hmac('sha256', $body, self::SECRET), self::SECRET));
        $this->assertFalse(SignatureValidator::isValid($body, 'sha256=' . hash_hmac('sha256', $body, self::SECRET), ''));
    }

    public function test_it_parses_messages_and_statuses(): void
    {
        $payload = WebhookPayload::fromArray(self::PAYLOAD);

        $this->assertCount(1, $payload->messages);
        $this->assertSame('wamid.INBOUND1', $payload->messages[0]->id);
        $this->assertSame('201234567890', $payload->messages[0]->from);
        $this->assertSame('مرحبا', $payload->messages[0]->text);
        $this->assertSame('Abdo', $payload->messages[0]->contactName);
        $this->assertTrue($payload->messages[0]->isText());
        $this->assertFalse($payload->messages[0]->hasMedia());
        $this->assertSame([], $payload->statuses);
        $this->assertFalse($payload->isEmpty());
    }

    public function test_it_parses_a_status_update(): void
    {
        $payload = WebhookPayload::fromArray(['entry' => [['changes' => [[
            'field' => 'messages',
            'value' => ['statuses' => [[
                'id' => 'wamid.OUT1',
                'status' => 'delivered',
                'timestamp' => '1766000001',
                'recipient_id' => '201234567890',
            ]]],
        ]]]]]);

        $this->assertCount(1, $payload->statuses);
        $this->assertSame('delivered', $payload->statuses[0]->status);
        $this->assertSame('wamid.OUT1', $payload->statuses[0]->id);
        $this->assertFalse($payload->statuses[0]->isFailed());
        $this->assertSame([], $payload->messages);
    }

    public function test_it_parses_a_media_message(): void
    {
        $payload = WebhookPayload::fromArray(['entry' => [['changes' => [[
            'field' => 'messages',
            'value' => ['messages' => [[
                'from' => '201234567890',
                'id' => 'wamid.MEDIA',
                'type' => 'image',
                'image' => ['id' => 'MEDIA-ID-1', 'mime_type' => 'image/jpeg'],
            ]]],
        ]]]]]);

        $this->assertTrue($payload->messages[0]->hasMedia());
        $this->assertSame('MEDIA-ID-1', $payload->messages[0]->mediaId);
        $this->assertNull($payload->messages[0]->text);
    }

    public function test_it_ignores_other_change_fields_and_empty_payloads(): void
    {
        $payload = WebhookPayload::fromArray(['entry' => [['changes' => [[
            'field' => 'account_update',
            'value' => ['x' => 1],
        ]]]]]);

        $this->assertTrue($payload->isEmpty());
        $this->assertTrue(WebhookPayload::fromArray([])->isEmpty());
    }

    public function test_the_controller_dispatches_events_for_a_signed_request(): void
    {
        $body = json_encode(self::PAYLOAD);
        $received = [];
        $statuses = [];

        $events = Container::getInstance()->make('events');
        $events->listen(MessageReceived::class, function (MessageReceived $event) use (&$received): void {
            $received[] = $event->message->text;
        });
        $events->listen(MessageStatusUpdated::class, function (MessageStatusUpdated $event) use (&$statuses): void {
            $statuses[] = $event->status->status;
        });

        $response = $this->controller()->handle($this->signedRequest($body));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['مرحبا'], $received);
        $this->assertSame([], $statuses);
    }

    public function test_the_controller_rejects_an_unsigned_request(): void
    {
        $body = json_encode(self::PAYLOAD);
        $request = Request::create('/webhooks/whatsapp', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);

        $response = $this->controller()->handle($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_the_controller_completes_the_subscription_handshake(): void
    {
        $request = Request::create('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=1158201444');

        $response = $this->controller()->verify($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('1158201444', $response->getContent());
    }

    public function test_the_controller_rejects_a_wrong_verify_token(): void
    {
        $request = Request::create('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=nope&hub_challenge=1');

        $this->assertSame(403, $this->controller()->verify($request)->getStatusCode());
    }

    private function controller(): WebhookController
    {
        return new WebhookController(
            [
                'app_secret' => self::SECRET,
                'webhook' => ['verify_token' => 'verify-me'],
            ],
            Container::getInstance()->make('events'),
        );
    }

    private function signedRequest(string $body): Request
    {
        return Request::create(
            '/webhooks/whatsapp',
            'POST',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . hash_hmac('sha256', $body, self::SECRET),
            ],
            $body,
        );
    }
}
