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
    'mpesa' => [
        'environment' => env('MPESA_ENV', 'sandbox'),

        'consumer_key' => env('MPESA_CONSUMER_KEY'),
        'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

        'shortcode' => env('MPESA_SHORTCODE'),
        'passkey' => env('MPESA_PASSKEY'),

        'callback_url' => env('MPESA_CALLBACK_URL'),
        'callback_secret' => env('MPESA_CALLBACK_SECRET'),
        'callback_allowed_ips' => env('MPESA_CALLBACK_ALLOWED_IPS'),

        'transaction_type' => env(
            'MPESA_TRANSACTION_TYPE',
            'CustomerPayBillOnline'
        ),
    ],
    'mikrotik' => [
        'webhook_secret' => env('MIKROTIK_WEBHOOK_SECRET'),
    ],
    'wireguard' => [
        'interface' => env('WIREGUARD_INTERFACE', 'wg-devices'),
        'server_public_key' => env('WIREGUARD_SERVER_PUBLIC_KEY'),
        'server_endpoint' => env('WIREGUARD_SERVER_ENDPOINT'),
        'server_tunnel_ip' => env('WIREGUARD_SERVER_TUNNEL_IP', '10.99.0.1'),
        'tunnel_subnet' => env('WIREGUARD_TUNNEL_SUBNET', '10.99.0.0/24'),
        'listen_port' => (int) env('WIREGUARD_LISTEN_PORT', 51820),
    ],

];
