<?php

declare(strict_types=1);

namespace WhatsAppCloud\Tests;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use PHPUnit\Framework\TestCase;
use WhatsAppCloud\Exceptions\WhatsAppException;
use WhatsAppCloud\WhatsAppClient;

final class WhatsAppClientTest extends TestCase
{
    private Factory $http;

    private WhatsAppClient $client;

    protected function setUp(): void
    {
        $this->http = new Factory();
        $this->client = new WhatsAppClient($this->http, [
            'token' => 'test-token',
            'phone_number_id' => '1234567890',
            'api_version' => 'v27.0',
            'base_url' => 'https://graph.facebook.com',
        ]);
    }

    private function respond(array $body = [], int $status = 200): void
    {
        $this->http->fake([
            'graph.facebook.com/*' => $this->http->response(
                $body === [] ? [
                    'messaging_product' => 'whatsapp',
                    'contacts' => [['input' => '201234567890', 'wa_id' => '201234567890']],
                    'messages' => [['id' => 'wamid.TEST123', 'message_status' => 'accepted']],
                ] : $body,
                $status,
            ),
        ]);
    }

    public function test_it_sends_a_text_message(): void
    {
        $this->respond();

        $response = $this->client->sendText('+20 123 456 7890', 'Hello from the test suite');

        $this->assertSame('wamid.TEST123', $response->messageId);
        $this->assertSame('201234567890', $response->waId);

        $this->http->assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://graph.facebook.com/v27.0/1234567890/messages'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $body['messaging_product'] === 'whatsapp'
                && $body['to'] === '201234567890'
                && $body['type'] === 'text'
                && $body['text']['body'] === 'Hello from the test suite'
                && $body['text']['preview_url'] === false;
        });
    }

    public function test_a_text_message_can_enable_link_previews(): void
    {
        $this->respond();

        $this->client->sendText('201234567890', 'https://example.com', previewUrl: true);

        $this->http->assertSent(fn (Request $request): bool => $request->data()['text']['preview_url'] === true);
    }

    public function test_it_sends_a_template_message(): void
    {
        $this->respond();

        $this->client->sendTemplate('201234567890', 'order_update', 'ar', [
            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'ORD-1']]],
        ]);

        $this->http->assertSent(function (Request $request): bool {
            $body = $request->data();

            return $body['type'] === 'template'
                && $body['template']['name'] === 'order_update'
                && $body['template']['language']['code'] === 'ar'
                && $body['template']['components'][0]['parameters'][0]['text'] === 'ORD-1';
        });
    }

    public function test_it_omits_components_when_none_are_given(): void
    {
        $this->respond();

        $this->client->sendTemplate('201234567890', 'hello_world');

        $this->http->assertSent(fn (Request $request): bool => ! isset($request->data()['template']['components']));
    }

    public function test_it_sends_a_document_with_a_filename(): void
    {
        $this->respond();

        $this->client->sendMedia('201234567890', 'document', 'https://example.com/invoice.pdf', 'Your invoice', 'invoice.pdf');

        $this->http->assertSent(function (Request $request): bool {
            $body = $request->data();

            return $body['type'] === 'document'
                && $body['document']['link'] === 'https://example.com/invoice.pdf'
                && $body['document']['caption'] === 'Your invoice'
                && $body['document']['filename'] === 'invoice.pdf';
        });
    }

    public function test_it_sends_an_image_without_a_filename(): void
    {
        $this->respond();

        $this->client->sendMedia('201234567890', 'image', 'https://example.com/photo.jpg');

        $this->http->assertSent(fn (Request $request): bool => ! isset($request->data()['image']['filename'])
            && $request->data()['image']['link'] === 'https://example.com/photo.jpg');
    }

    public function test_it_marks_a_message_as_read(): void
    {
        $this->respond();

        $this->assertTrue($this->client->markAsRead('wamid.INBOUND'));

        $this->http->assertSent(fn (Request $request): bool => $request->data()['status'] === 'read'
            && $request->data()['message_id'] === 'wamid.INBOUND');
    }

    public function test_an_api_error_becomes_an_exception_with_the_meta_error(): void
    {
        $this->respond([
            'error' => [
                'message' => '(#131030) Recipient phone number not in allowed list',
                'type' => 'OAuthException',
                'code' => 131030,
                'fbtrace_id' => 'A1B2C3',
            ],
        ], 400);

        try {
            $this->client->sendText('201234567890', 'Hello');
            $this->fail('Expected a WhatsAppException');
        } catch (WhatsAppException $e) {
            $this->assertSame(400, $e->statusCode);
            $this->assertSame(131030, $e->errorCode);
            $this->assertSame('OAuthException', $e->errorType);
            $this->assertSame('A1B2C3', $e->fbtraceId);
            $this->assertStringContainsString('not in allowed list', $e->getMessage());
        }
    }

    public function test_it_builds_the_endpoint_from_configuration(): void
    {
        $this->assertSame('https://graph.facebook.com/v27.0/1234567890/messages', $this->client->endpoint());

        $custom = new WhatsAppClient($this->http, [
            'phone_number_id' => '999',
            'api_version' => 'v21.0',
            'base_url' => 'https://example.test/',
        ]);

        $this->assertSame('https://example.test/v21.0/999/messages', $custom->endpoint());
    }
}
