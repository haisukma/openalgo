<?php

return [
    'cloudflare' => [
        'cloudflare_recaptcha'          => env('CLOUDFLARE_RECAPTCHA', false),
        'scloudflare_turnstile_sitekey' => env('CLOUDFLARE_TURNSTILE_SITEKEY', ''),
        'cloudflare_turnstile_secret'   => env('CLOUDFLARE_TURNSTILE_SECRET', ''),
    ],

];