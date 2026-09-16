<?php

return [
    'name' => 'Mobile',

    'request_attempts' => [
        'max_size_mb' => env('MOBILE_SAVE_REQUEST_ATTEMPTS_MAX_MB', 100),
    ],
];
