<?php

declare(strict_types=1);

namespace WhatsAppCloud\Tests;

use PHPUnit\Framework\TestCase;
use WhatsAppCloud\FakeWhatsAppClient;

final class FakeWhatsAppClientTest extends TestCase
{
    public function test_it_records_what_was_sent(): void
    {
        $fake = new FakeWhatsAppClient();

        $response = $fake->sendText('201234567890', 'Hello');
        $fake->sendTemplate('201234567890', 'hello_world', 'ar');
        $fake->sendMedia('201234567890', 'image', 'https://example.com/a.jpg', 'A caption');
        $fake->markAsRead('wamid.1');

        $this->assertSame('wamid.fake1', $response->messageId);
        $this->assertSame([['to' => '201234567890', 'body' => 'Hello', 'preview_url' => false]], $fake->texts);
        $this->assertSame('hello_world', $fake->templates[0]['name']);
        $this->assertSame('ar', $fake->templates[0]['language']);
        $this->assertSame('image', $fake->media[0]['type']);
        $this->assertSame(['wamid.1'], $fake->readReceipts);

        $fake->assertTextSent('201234567890', 'Hello');
    }

    public function test_assertions_fail_when_nothing_was_sent(): void
    {
        $fake = new FakeWhatsAppClient();

        $this->expectExceptionMessage('No text message to 201234567890 with that body was sent.');
        $fake->assertTextSent('201234567890', 'Hello');
    }

    public function test_assert_nothing_sent_passes_on_a_fresh_fake(): void
    {
        (new FakeWhatsAppClient())->assertNothingSent();

        $this->expectExceptionMessage('Expected no messages to be sent, but some were.');
        $fake = new FakeWhatsAppClient();
        $fake->sendText('201234567890', 'Hi');
        $fake->assertNothingSent();
    }
}
