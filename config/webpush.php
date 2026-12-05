<?php

return [
    /*
     * VAPID identifies this application to the browser push service. Generate
     * a key pair with `php artisan openhr:generate-vapid-keys` and keep the
     * private key out of source control.
     */
    'subject' => env('VAPID_SUBJECT', 'mailto:'.env('MAIL_FROM_ADDRESS', 'admin@example.com')),
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
    'ttl' => (int) env('WEBPUSH_TTL', 3600),
];
