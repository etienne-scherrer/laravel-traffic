<?php

namespace EtienneScherrer\Traffic;

use EtienneScherrer\Traffic\Http\CountPageView;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;

class TrafficServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/traffic.php', 'traffic');

        // Counting runs on its own Redis database so a cache flush in the app never wipes the counters.
        if (config('database.redis.traffic') === null) {
            config(['database.redis.traffic' => array_merge(
                config('database.redis.default', []),
                ['database' => config('traffic.redis_database')],
            )]);
        }

        if (config('cache.stores.traffic') === null) {
            config(['cache.stores.traffic' => [
                'driver' => 'redis',
                'connection' => 'traffic',
                'lock_connection' => 'default',
            ]]);
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'traffic');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'traffic');

        $this->publishes([
            __DIR__.'/../config/traffic.php' => config_path('traffic.php'),
        ], 'traffic-config');

        if (config('traffic.enabled')) {
            // The router alone is not enough: the HTTP kernel rebuilds the router's groups from its own on every request.
            $this->app->make(Kernel::class)->appendMiddlewareToGroup('web', CountPageView::class);
        }
    }
}
