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
        $app['config']->set('app.cipher', 'AES-256-CBC');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', $this->usesRealDatabase() ? [
            'driver' => getenv('TRAFFIC_TEST_DB_CONNECTION'),
            'host' => getenv('TRAFFIC_TEST_DB_HOST'),
            'port' => getenv('TRAFFIC_TEST_DB_PORT') ?: null,
            'database' => getenv('TRAFFIC_TEST_DB_DATABASE'),
            'username' => getenv('TRAFFIC_TEST_DB_USERNAME'),
            'password' => getenv('TRAFFIC_TEST_DB_PASSWORD'),
            'prefix' => '',
        ] : [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('cache.stores.traffic_array', ['driver' => 'array']);
        $app['config']->set('traffic.cache_store', 'traffic_array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // A real database keeps its tables between tests, unlike the in-memory SQLite default.
        if ($this->usesRealDatabase()) {
            Schema::dropAllTables();
        }
    }

    // Only the package-specific variables opt in, so the app containers' own DB_* never reach this.
    private function usesRealDatabase(): bool
    {
        return (bool) getenv('TRAFFIC_TEST_DB_CONNECTION');
    }

    public function rebootApplication(): void
    {
        $this->refreshApplication();
    }

    protected function tearDown(): void
    {
        Traffic::flush();

        parent::tearDown();
    }
}
