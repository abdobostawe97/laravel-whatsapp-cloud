<?php

declare(strict_types=1);

return [

    /*
    | Access token of the system user or app that owns the phone number.
    */
    'token' => env('WHATSAPP_CLOUD_TOKEN'),

    /*
    | The phone number ID from the WhatsApp Business account, not the phone
    | number itself.
    */
    'phone_number_id' => env('WHATSAPP_CLOUD_PHONE_NUMBER_ID'),

    /*
    | Optional: the WhatsApp Business account ID, useful for template
    | management calls.
    */
    'business_account_id' => env('WHATSAPP_CLOUD_BUSINESS_ACCOUNT_ID'),

    /*
    | Graph API version used in the request URL.
    */
    'api_version' => env('WHATSAPP_CLOUD_API_VERSION', 'v27.0'),

    'base_url' => env('WHATSAPP_CLOUD_BASE_URL', 'https://graph.facebook.com'),

    /*
    | App secret, used to verify the X-Hub-Signature-256 header on webhooks.
    */
    'app_secret' => env('WHATSAPP_CLOUD_APP_SECRET'),

    'webhook' => [

        'enabled' => env('WHATSAPP_CLOUD_WEBHOOK_ENABLED', true),

        'path' => env('WHATSAPP_CLOUD_WEBHOOK_PATH', 'webhooks/whatsapp'),

        'verify_token' => env('WHATSAPP_CLOUD_VERIFY_TOKEN'),

    ],

];
