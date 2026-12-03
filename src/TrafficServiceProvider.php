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

        // The daily salt and the seen keys live on their own Redis database, so the optimize:clear of a deploy
        // keeps them and nobody is counted twice that day. The counters themselves are in the database.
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
            // A group added to the router alone is overwritten when the kernel resolves and copies its own
            // groups over. Waiting for that keeps artisan and queue workers from building an HTTP kernel.
            $this->callAfterResolving(Kernel::class, fn (Kernel $kernel) => $kernel->appendMiddlewareToGroup('web', CountPageView::class));
        }
    }
}
