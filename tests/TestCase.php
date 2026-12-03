<?php

namespace EtienneScherrer\Traffic\Tests;

use EtienneScherrer\Traffic\Traffic;
use EtienneScherrer\Traffic\TrafficServiceProvider;
use Illuminate\Support\Facades\Schema;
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
        // Lets the migrations run once against the production database engine (MariaDB), outside CI.
        if (getenv('DB_CONNECTION')) {
            $app['config']->set('database.default', 'testing');
            $app['config']->set('database.connections.testing', [
                'driver' => getenv('DB_CONNECTION'),
                'host' => getenv('DB_HOST'),
                'database' => getenv('DB_DATABASE'),
                'username' => getenv('DB_USERNAME'),
                'password' => getenv('DB_PASSWORD'),
                'prefix' => '',
            ]);
        }
        $app['config']->set('cache.stores.traffic_array', ['driver' => 'array']);
        $app['config']->set('traffic.cache_store', 'traffic_array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // A real database keeps its tables between tests, unlike the in-memory SQLite default.
        if (getenv('DB_CONNECTION')) {
            Schema::dropAllTables();
        }
    }

    protected function tearDown(): void
    {
        Traffic::flush();

        parent::tearDown();
    }
}
