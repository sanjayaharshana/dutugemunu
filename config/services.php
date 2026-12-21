<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Card payments for event tickets: the Bank of Ceylon IPG (Mastercard Payment Gateway Services) account.
    // Card payment is offered only once url, merchant_id, api_password and the reCAPTCHA keys are all set,
    // and only to signed-in admins while merchant_id is a test account (starts with TEST).
    'mastercard' => [
        'url' => env('MASTERCARD_GATEWAY_URL'),
        'merchant_id' => env('MASTERCARD_MERCHANT_ID'),
        'api_password' => env('MASTERCARD_API_PASSWORD'),
        'api_version' => env('MASTERCARD_API_VERSION', '100'),
        'currency' => env('MASTERCARD_CURRENCY', 'LKR'),
        'merchant_name' => env('MASTERCARD_MERCHANT_NAME'),
        'webhook_secret' => env('MASTERCARD_WEBHOOK_SECRET'),
        // With the TEST account only signed-in admins can pay, unless this lets every visitor pay for testing.
        'test_payments_for_everyone' => (bool) env('MASTERCARD_TEST_PAYMENTS_FOR_EVERYONE', false),
    ],

    // Google reCAPTCHA v2 ("I'm not a robot" tick box), which the bank requires before its payment page.
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

];
