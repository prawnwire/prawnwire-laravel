<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    |
    | Create a key in the Prawnwire console. A key with the `email:send` scope
    | is enough for the mail transport. When this is empty the client reads the
    | PRAWNWIRE_API_KEY environment variable itself.
    |
    */

    'key' => env('PRAWNWIRE_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL and timeout
    |--------------------------------------------------------------------------
    |
    | Leave the base URL empty for https://api.prawnwire.com/v1. The timeout is
    | in seconds and covers the whole exchange; 0 turns it off.
    |
    */

    'base_url' => env('PRAWNWIRE_BASE_URL'),

    'timeout' => (float) env('PRAWNWIRE_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | Prawnwire POSTs signed events to your endpoint. This package registers
    | that endpoint for you: it checks the Prawnwire-Signature header against
    | `secret` (the whsec_... value returned when the endpoint was created) and
    | then fires Laravel events. The route sits outside the `web` middleware
    | group, so it needs no CSRF exemption.
    |
    | `tolerance` is how many seconds the signed time may differ from now.
    | `middleware` runs before the signature check, for example a throttle.
    | Set `enabled` to false to register no route and use the middleware
    | (`prawnwire.signature`) on a route of your own.
    |
    */

    'webhook' => [
        'enabled' => true,
        'path' => env('PRAWNWIRE_WEBHOOK_PATH', 'prawnwire/webhook'),
        'secret' => env('PRAWNWIRE_WEBHOOK_SECRET'),
        'tolerance' => 300,
        'middleware' => [],
    ],

];
