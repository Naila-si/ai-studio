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

    'comfyui' => [
        'url' => env('COMFYUI_URL', 'http://127.0.0.1:8188'),
        'checkpoint' => env('COMFYUI_CHECKPOINT'),

        // Lokasi Python yang digunakan Laravel.
        'python' => env('PYTHON_EXECUTABLE', 'C:\\laragon\\bin\\python\\python-3.10\\python.exe'),
    ],

    'lmstudio' => [
        'url' => env('LMSTUDIO_URL', 'http://127.0.0.1:1234/v1'),
        'model' => env('LMSTUDIO_MODEL', 'qwen2.5-vl-7b-instruct'),
        'timeout' => (int) env('LMSTUDIO_TIMEOUT', 180),
    ],

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

];
