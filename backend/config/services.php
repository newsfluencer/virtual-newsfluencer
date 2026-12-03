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

    'news' => [
        'base_url' => env('NEWS_BASE_URL', 'https://newsapi.org/v2'),
        'api_key' => env('NEWS_API_KEY'),
        'query' => env('NEWS_QUERY', 'Nederland'),
        'language' => env('NEWS_LANGUAGE', 'nl'),
        'page_size' => (int) env('NEWS_PAGE_SIZE', 10),
        'max_pages' => (int) env('NEWS_MAX_PAGES', 1),
        'delay_hours' => (int) env('NEWS_DELAY_HOURS', 24),
        'lookback_hours' => (int) env('NEWS_LOOKBACK_HOURS', 48),
        'schedule' => env('NEWS_SCHEDULE', '0 8,18 * * *'),
        'timezone' => env('NEWS_TIMEZONE', 'Europe/Amsterdam'),
    ],

    'ollama' => [
        'base_url' => env('LLM_BASE_URL', 'http://llm:11434'),
        'model' => env('LLM_MODEL', 'gemma3:4b'),
        'threads' => (int) env('LLM_THREADS', 4),
    ],

    'llm' => [
        'provider' => env('LLM_PROVIDER', 'ollama'),
    ],

    'gemini' => [
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', ''),
    ],

    'fontys' => [
        'base_url' => env('FONTYS_LLM_BASE_URL', ''),
        'api_key' => env('FONTYS_LLM_API_KEY', ''),
        'model' => env('FONTYS_LLM_MODEL', ''),
    ],

    'admin' => [
        'access_key' => env('ADMIN_ACCESS_KEY'),
    ],

    'api' => [
        'access_key' => env('API_ACCESS_KEY'),
    ],
];
