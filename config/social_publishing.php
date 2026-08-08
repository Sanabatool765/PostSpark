<?php

return [

    'providers' => [

        'meta' => [
            'client_id' => env('META_APP_ID'),
            'client_secret' => env('META_APP_SECRET'),
            'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
            'timeout' => env('META_API_TIMEOUT', 30),
        ],

        'linkedin' => [
            'client_id' => env('LINKEDIN_CLIENT_ID'),
            'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
            'timeout' => env('LINKEDIN_API_TIMEOUT', 30),
        ],

        'x' => [
            'client_id' => env('X_CLIENT_ID'),
            'client_secret' => env('X_CLIENT_SECRET'),
            'timeout' => env('X_API_TIMEOUT', 30),
        ],

    ],

];
