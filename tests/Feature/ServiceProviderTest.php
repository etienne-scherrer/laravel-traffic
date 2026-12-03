<?php

use EtienneScherrer\Traffic\Http\CountPageView;
use EtienneScherrer\Traffic\TrafficServiceProvider;
use Illuminate\Contracts\Http\Kernel as HttpKernel;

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

it('leaves the http kernel unresolved at boot and adds the counter when it resolves', function () {
    expect(app()->resolved(HttpKernel::class))->toBeFalse();

    expect(app(HttpKernel::class)->getMiddlewareGroups()['web'])->toContain(CountPageView::class);
});

it('adds the counter to a kernel resolved before the provider boots', function () {
    $kernel = app(HttpKernel::class);
    $kernel->setMiddlewareGroups(['web' => []]);

    (new TrafficServiceProvider(app()))->boot();

    expect($kernel->getMiddlewareGroups()['web'])->toBe([CountPageView::class]);
});
