<?php

namespace EtienneScherrer\Traffic;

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

        $this->publishes([
            __DIR__.'/../config/traffic.php' => config_path('traffic.php'),
        ], 'traffic-config');
    }
}
