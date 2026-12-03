<?php

namespace EtienneScherrer\Traffic\Tests;

use EtienneScherrer\Traffic\Traffic;
use EtienneScherrer\Traffic\TrafficServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [TrafficServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('cache.stores.traffic_array', ['driver' => 'array']);
        $app['config']->set('traffic.cache_store', 'traffic_array');
    }

    protected function tearDown(): void
    {
        Traffic::flush();

        parent::tearDown();
    }
}
