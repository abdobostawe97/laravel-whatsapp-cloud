# Laravel WhatsApp Cloud

[![Tests](https://github.com/abdobostawe97/laravel-whatsapp-cloud/actions/workflows/tests.yml/badge.svg)](https://github.com/abdobostawe97/laravel-whatsapp-cloud/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

A small, typed wrapper around the WhatsApp Cloud API for Laravel: send text, template and media messages, receive webhooks with signature verification, and fake it all in your tests.

```php
use WhatsAppCloud\Facades\WhatsApp;

WhatsApp::sendText('201234567890', 'Your order is on the way');
```

## What it covers

- Text messages, with an optional link preview
- Template messages, with components
- Media messages by public link: image, video, audio, document, sticker
- Marking an incoming message as read
- Webhook routes with `X-Hub-Signature-256` verification and the GET subscription handshake
- Parsed webhook payloads as `IncomingMessage` and `MessageStatus` objects, dispatched as Laravel events
- A `WhatsApp::fake()` client that records what your app tried to send

## Requirements

PHP 8.1 or newer, Laravel 10, 11 or 12.

## Installation

```bash
composer require abdobostawe97/laravel-whatsapp-cloud
```

Publish the config file:

```bash
php artisan vendor:publish --tag=whatsapp-cloud-config
```

## Configuration

```dotenv
WHATSAPP_CLOUD_TOKEN=EAAG...
WHATSAPP_CLOUD_PHONE_NUMBER_ID=1234567890
WHATSAPP_CLOUD_BUSINESS_ACCOUNT_ID=102290129340398
WHATSAPP_CLOUD_APP_SECRET=your-app-secret
WHATSAPP_CLOUD_VERIFY_TOKEN=any-string-you-choose
```

`api_version` defaults to `v27.0`, the Graph API version current at the time of writing. Meta retires old versions, so check the Graph API changelog and set `WHATSAPP_CLOUD_API_VERSION` when you upgrade.

The phone number ID is the ID of the number in the WhatsApp Business account, not the phone number itself.

## Sending

```php
use WhatsAppCloud\Facades\WhatsApp;

// Text
$response = WhatsApp::sendText('201234567890', 'Hello', previewUrl: true);
$response->messageId;   // wamid....
$response->waId;        // the recipient's WhatsApp ID

// Template
WhatsApp::sendTemplate('201234567890', 'order_update', 'ar', [
    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'ORD-1042']]],
]);

// Media by public link
WhatsApp::sendMedia('201234567890', 'image', 'https://example.com/photo.jpg', 'Your receipt');
WhatsApp::sendMedia('201234567890', 'document', 'https://example.com/invoice.pdf', 'Invoice', 'invoice-1042.pdf');

// Read receipt for an incoming message
WhatsApp::markAsRead($incoming->id);
```

Numbers are normalized: spaces, dashes and a leading `+` are stripped, because the API wants the international number without a plus sign.

A failed call throws `WhatsAppCloud\Exceptions\WhatsAppException`, carrying the HTTP status and Meta's own error code, type and trace ID:

```php
try {
    WhatsApp::sendText('201234567890', 'Hello');
} catch (WhatsAppException $e) {
    $e->statusCode;  // 400
    $e->errorCode;   // 131030
    $e->errorType;   // OAuthException
    $e->fbtraceId;
    $e->getMessage();
}
```

## Webhooks

With `webhook.enabled` on (the default), the package registers two routes under `webhook.path` (default `webhooks/whatsapp`):

| Method | Route | Purpose |
| --- | --- | --- |
| GET | `/webhooks/whatsapp` | Subscription handshake: answers `hub.challenge` when `hub.verify_token` matches |
| POST | `/webhooks/whatsapp` | Notifications: rejected with 403 unless the signature matches `app_secret` |

Point the Meta app's webhook at `https://your-app.test/webhooks/whatsapp`, subscribe to the `messages` field, and set the same verify token in both places.

Incoming notifications are dispatched as events, so you only write listeners:

```php
use WhatsAppCloud\Events\MessageReceived;
use WhatsAppCloud\Events\MessageStatusUpdated;

Event::listen(function (MessageReceived $event) {
    $message = $event->message;

    $message->from;         // 201234567890
    $message->text;         // the body, for text messages
    $message->type;         // text, image, document, ...
    $message->mediaId;      // media id, for media messages
    $message->contactName;  // the sender's WhatsApp profile name
    $message->isText();
    $message->hasMedia();
});

Event::listen(function (MessageStatusUpdated $event) {
    $event->status->id;           // wamid....
    $event->status->status;       // sent, delivered, read, failed
    $event->status->recipientId;
    $event->status->isFailed();
});
```

The raw payload is kept on `$message->raw` and `$status->raw` when you need a field this package does not model yet.

If your app already has a webhook controller, skip the routes with `webhook.enabled => false` and use the pieces directly:

```php
use WhatsAppCloud\Webhook\SignatureValidator;
use WhatsAppCloud\Webhook\WebhookPayload;

$valid = SignatureValidator::isValid($request->getContent(), $request->header('X-Hub-Signature-256'), config('whatsapp.app_secret'));
$payload = WebhookPayload::fromArray($request->json()->all());
```

## Testing

```php
use WhatsAppCloud\Facades\WhatsApp;

$fake = WhatsApp::fake();

// ... run the code under test ...

$fake->assertTextSent('201234567890', 'Your order is on the way');
$fake->assertNothingSent();
$fake->texts;      // every text message, in order
$fake->templates;
$fake->media;
```

To test the real client's HTTP calls instead, use Laravel's own fake: the client goes through `Illuminate\Http\Client`, so `Http::fake()` and `Http::assertSent()` work as usual.

## What is not covered

- Sending interactive messages (buttons, lists, flows) and reactions
- Uploading media to the API: this package sends media by public link only
- Template creation and management, which live on the Business Account API
- Conversation pricing and rate limiting
- WhatsApp Business Calling

The API surface is deliberately small: anything missing can be added without breaking the existing calls.

## Tests

```bash
composer install
composer test
```

The suite runs without network access or credentials: HTTP is faked, and webhook signatures are computed locally.

## License

MIT. See [LICENSE](LICENSE).
