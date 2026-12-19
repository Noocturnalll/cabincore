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

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'allowed_chat_ids' => env('TELEGRAM_ALLOWED_CHAT_IDS', ''),
    ],

    'sheets_sync' => [
        'token' => env('SHEETS_SYNC_TOKEN'),
        'service_account_email' => env('GOOGLE_SERVICE_ACCOUNT_EMAIL'),
    ],

    'whatsapp' => [
        'url' => env('WHATSAPP_SERVICE_URL', 'http://127.0.0.1:3001/send-message'),
        'report_group' => env('WHATSAPP_REPORT_GROUP', '081234567890'),
        'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET'),
        'service_secret' => env('WHATSAPP_SERVICE_SECRET'),
        'reply_evidence_ack' => env('WHATSAPP_REPLY_EVIDENCE_ACK', true),
    ],

    'google_drive' => [
        'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        // Backward-compatible single token or primary Account 1 token
        'refresh_token' => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
        // Multi-account tokens: Account 1 and Account 2
        'refresh_token_1' => env('GOOGLE_DRIVE_REFRESH_TOKEN_1', env('GOOGLE_DRIVE_REFRESH_TOKEN')),
        'refresh_token_2' => env('GOOGLE_DRIVE_REFRESH_TOKEN_2'),
        'folder' => env('GOOGLE_DRIVE_FOLDER', 'CBM_ACSC'),
        // Auto-spillover threshold: when an account reaches 85% capacity (or ~12.75 GB out of 15 GB)
        'spillover_ratio' => (float) env('GOOGLE_DRIVE_SPILLOVER_RATIO', 0.85),
    ],

    'microsoft' => [
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'tenant_id' => env('MICROSOFT_TENANT_ID', 'common'),
        'user_id' => env('MICROSOFT_USER_ID'), // Email or ID of Outlook / M365 account with 1TB OneDrive
        'drive_id' => env('MICROSOFT_DRIVE_ID'),
        'folder' => env('MICROSOFT_ONEDRIVE_FOLDER', 'CBM_Evidence'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 15),
    ],

];
