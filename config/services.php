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

    // Secret bersama dengan payment gateway untuk verifikasi signature webhook.
    // Nilainya HANYA di .env, jangan pernah di-commit ke Git.
    'payment_gateway' => [
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
    ],

    // Payment gateway Midtrans (Snap). Kunci diambil dari dashboard Midtrans:
    // Settings > Access Keys. Selama MIDTRANS_IS_PRODUCTION=false, semua pembayaran
    // memakai Sandbox (uang mainan). Server key RAHASIA: hanya di .env.
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        // Batas waktu membayar setelah halaman pembayaran dibuka (menit).
        'expiry_menit' => (int) env('MIDTRANS_EXPIRY_MENIT', 60),
    ],

    // Login dengan Google / Facebook (Laravel Socialite).
    // redirect diawali "/" -> otomatis memakai alamat situs yang sedang dibuka,
    // mis. http://localhost:8000/auth/google/callback
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => '/auth/facebook/callback',
    ],

    // Nomor WhatsApp customer service, format 628xxxxxxxxxx. Kosongkan jika belum ada.
    'cs' => [
        'whatsapp' => env('CS_WHATSAPP'),
    ],

    // Aplikasi Android (halaman /aplikasi). File APK disimpan di GitHub Releases repo aplikasi.
    // Alamat ".../releases/latest/download/..." selalu menunjuk ke rilis terbaru, jadi tidak perlu
    // diubah setiap ada versi baru. Cukup perbarui versi & ukuran di bawah.
    'aplikasi_android' => [
        'url' => env('APLIKASI_ANDROID_URL', 'https://github.com/rusit591-byte/sobat-topup-app/releases/latest/download/sobat-topup.apk'),
        'versi' => '1.0.0',
        'ukuran' => '51 MB',
        'android_minimal' => '7.0',
    ],

];
