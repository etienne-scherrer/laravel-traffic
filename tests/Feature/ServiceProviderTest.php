<?php

use EtienneScherrer\Traffic\TrafficServiceProvider;

it('merges the default config', function () {
    expect(config('traffic.timezone'))->toBe('Europe/Zurich')
        ->and(config('traffic.secret_parameters'))->toBe(['token'])
        ->and(config('traffic.excluded_paths'))->toBe(['admin', 'admin/*', 'livewire*', 'horizon', 'horizon/*', 'up']);
});

it('registers a traffic redis connection and cache store when the app has none', function () {
    expect(config('database.redis.traffic.database'))->toBe(2)
        ->and(config('cache.stores.traffic.driver'))->toBe('redis')
        ->and(config('cache.stores.traffic.connection'))->toBe('traffic');
});

it('keeps a traffic store the app defined itself', function () {
    config(['cache.stores.traffic' => ['driver' => 'array']]);

    (new TrafficServiceProvider(app()))->register();

    expect(config('cache.stores.traffic'))->toBe(['driver' => 'array']);
});
