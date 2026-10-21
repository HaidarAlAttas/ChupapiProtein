<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
| Allows the React frontend (Vite dev server, http://localhost:5173 by default)
| to call this API from the browser. Change FRONTEND_URL in .env if the
| frontend runs on another address.
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', env('FRONTEND_URL', 'http://localhost:5173,http://127.0.0.1:5173'))
    )),

    // Also allow the React dev server on ANY local port (Vite moves to 5174, 5175...
    // when 5173 is busy), so local development never gets blocked.
    'allowed_origins_patterns' => [
        '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
