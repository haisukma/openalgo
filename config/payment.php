<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | Simbol dan kode mata uang default yang digunakan aplikasi.
    |
    */

    'currency' => [
        'symbol' => env('CURRENCY_SYMBOL', '$'),
        'code'   => env('CURRENCY', 'USD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    |
    | Pengaturan untuk integrasi Stripe.
    |
    */

    'stripe' => [
        'enabled'        => env('STRIPE_PAYMENT', false),
        'key'            => env('STRIPE_KEY'),
        'secret'         => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paypal Configuration
    |--------------------------------------------------------------------------
    |
    | Pengaturan untuk integrasi Paypal.
    |
    */

    'paypal' => [
        'enabled'    => env('PAYPAL_PAYMENT', false),
        'mode'       => env('PAYPAL_MODE', 'sandbox'), // sandbox | live
        'client_id'  => env('PAYPAL_CLIENT_ID'),
        'secret_key' => env('PAYPAL_SECRET_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bank Transfer Configuration
    |--------------------------------------------------------------------------
    |
    | Pengaturan untuk pembayaran via transfer bank manual.
    |
    */

    'bank_transfer' => [
        'enabled'       => env('BANK_TRANSFER_PAYMENT', false),
        'bank_name'     => env('BANK_NAME'),
        'holder_name'   => env('BANK_HOLDER_NAME'),
        'account_number'=> env('BANK_ACCOUNT_NUMBER'),
        'ifsc_code'     => env('BANK_IFSC_CODE'),
        'other_details' => env('BANK_OTHER_DETAILS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Flutterwave Configuration
    |--------------------------------------------------------------------------
    |
    | Pengaturan untuk integrasi Flutterwave.
    |
    */

    'flutterwave' => [
        'enabled'     => env('FLUTTERWAVE_PAYMENT', false),
        'public_key'  => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key'  => env('FLUTTERWAVE_SECRET_KEY'),
    ],

];