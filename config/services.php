<?php

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'ocr' => [
        'service' => env('OCR_SERVICE', 'tesseract'),
        'languages' => explode(',', env('OCR_LANGUAGES', 'pol,eng')),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',

        // Model Selection Strategy - Cost Optimization
        'models' => [
            'flash' => env('GEMINI_MODEL_FLASH', 'gemini-2.5-flash'), // Cheap & fast: flashcards, quiz, title, OCR
            'pro' => env('GEMINI_MODEL_PRO', 'gemini-2.5-pro'),       // Creative: podcast, detailed summary
        ],

        // Default model (fallback)
        'default_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

];
