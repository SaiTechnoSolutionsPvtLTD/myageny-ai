<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'huggingface' => [
        'key' => env('HUGGINGFACE_KEY'),
    ],

    'ai_agent' => [
        'url'    => env('AI_AGENT_URL', 'http://127.0.0.1:8001'),
        'secret' => env('AI_AGENT_SECRET', ''),
    ],

    'face_recognition' => [
        'base_url' => env('FACE_RECOGNITION_SERVICE_URL', 'http://facerecognition.myagenci.ai/'),
        'api_key'  => env('FACE_RECOGNITION_SERVICE_API_KEY', 'change-me-face-api-key'),
        'timeout'  => env('FACE_RECOGNITION_SERVICE_TIMEOUT', 15),
    ],

    'facebook' => [
        'client_id' => env( 'FACEBOOK_CLIENT_ID' ),
        'client_secret' => env( 'FACEBOOK_CLIENT_SECRET' ),
        'redirect' => 'https://app.myagenci.ai/settings/auth/facebook/callback',
        'marketing_access_token' => env('FACEBOOK_MARKETING_ACCESS_TOKEN'),
        'ad_account_id' => env('FACEBOOK_AD_ACCOUNT_ID'),
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/leads/google/auth/callback'),
    ],

    'fcm' => [
        'enabled'     => filter_var(env('FCM_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'project_id'  => env('FCM_PROJECT_ID', 'myagenci-20aa8'),
        'credentials' => env('FCM_CREDENTIALS_PATH'),
    ],

    'webpush' => [
        'enabled'     => filter_var(env('WEBPUSH_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'subject'     => env('VAPID_SUBJECT', env('APP_URL', 'mailto:admin@myagenci.ai')),
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    'rapidapi' => [
        'key' => env('RAPIDAPI_KEY', 'c4f63193a4msh2bef823dc10174bp1323fcjsn11b4cad9039d'),
    ],

];