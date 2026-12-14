<?php

return [
    // Fixed standards matching aspire_grid.py (do not change unless Jordan asks)
    'defaults' => [
        'cols' => 5,
        'rows' => 5,
        'spacing_mi' => 1.0,
        'zoom' => '14z',
        'device' => 'mobile',
        'os' => 'android',
        'depth' => 100,
        'search_this_area' => false,
    ],

    // Ranks beyond 20 count as "not in top 20" (scored as 21)
    'cap' => 20,

    // Pause between task_post calls (seconds); avoids DataForSEO 40201 fraud pause
    'post_delay_s' => 4,

    // Estimated DataForSEO standard queue cost per pin
    'cost_per_pin' => 0.0006,

    // Map image settings for Google Static Maps
    'map' => [
        'zoom' => 13,
        'width' => 640,
        'height' => 640,
        'scale' => 2,
    ],

    // Directories scanned for meta.json projects (no database required)
    'storage_root' => storage_path('app/grids'),

    // Optional path to secrets.env (falls back to ./secrets.env, ../secrets.env, or .env keys)
    'secrets_path' => env('GRID_SECRETS'),

    // Credentials loaded from .env (used directly or alongside secrets.env)
    'credentials' => [
        'DFS_LOGIN' => env('DFS_LOGIN'),
        'DFS_PASSWORD' => env('DFS_PASSWORD'),
        'GMAPS_KEY' => env('GMAPS_KEY'),
    ],

    // Aspire logo path
    'logo_path' => public_path('images/aspire-logo.png'),
];

