<?php

return [
    'enabled' => env('TRAFFIC_ENABLED', true),

    'timezone' => 'Europe/Zurich',

    'cache_store' => env('TRAFFIC_CACHE_STORE', 'traffic'),

    'redis_database' => env('TRAFFIC_REDIS_DB', 2),

    'excluded_paths' => ['admin', 'admin/*', 'livewire*', 'horizon', 'horizon/*', 'up'],

    'secret_parameters' => ['token'],

    'extra_bots' => [],
];
