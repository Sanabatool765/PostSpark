<?php

return [

    'provider' => env('IMAGE_PROVIDER', 'pollinations'),

    'providers' => [

        'pollinations' => [
            'base_url' => env('POLLINATIONS_BASE_URL', 'https://image.pollinations.ai'),
            'timeout' => env('POLLINATIONS_TIMEOUT', 60),
            'model' => env('POLLINATIONS_MODEL', 'flux'),
            'width' => env('POLLINATIONS_WIDTH', 1024),
            'height' => env('POLLINATIONS_HEIGHT', 1024),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'timeout' => env('OPENAI_IMAGE_TIMEOUT', 60),
        ],

        'huggingface' => [
            'api_key' => env('HUGGINGFACE_API_KEY'),
            'timeout' => env('HUGGINGFACE_TIMEOUT', 60),
        ],

        'stability' => [
            'api_key' => env('STABILITY_API_KEY'),
            'timeout' => env('STABILITY_TIMEOUT', 60),
        ],

    ],

];
