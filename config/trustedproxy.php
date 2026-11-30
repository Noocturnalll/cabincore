<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Set TRUSTED_PROXIES=* (or a comma-separated list of proxy IPs) when
    | running behind Nginx, Cloudflare, or a load balancer terminating HTTPS.
    | Kept in config/ so `php artisan config:cache` preserves it in production.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
