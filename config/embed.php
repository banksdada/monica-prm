<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed embed origins
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of origins (scheme + host, and port if needed) that
    | are allowed to embed this application in an iframe, e.g.
    | "https://webawesome.co.uk,https://app.example.com".
    |
    | When empty, the application can only be embedded by itself
    | (X-Frame-Options: SAMEORIGIN).
    |
    */
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('EMBED_ALLOWED_ORIGINS', ''))
    ))),

];
