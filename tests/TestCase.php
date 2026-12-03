<?php

namespace EtienneScherrer\Traffic\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use EtienneScherrer\Traffic\Traffic;
use EtienneScherrer\Traffic\TrafficServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        if (! $this->usesFilament()) {
            return [TrafficServiceProvider::class];
        }

        return [
            TrafficServiceProvider::class,
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            Fixtures\AdminPanelProvider::class,
        ];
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

        if ($this->usesFilament()) {
            $app['config']->set('app.locale', 'de');
        }
    }

    // Only tests in the filament group boot Filament, so the rest of the suite runs without it installed.
    private function usesFilament(): bool
    {
        return in_array('filament', $this->groups(), true);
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

        if ($this->usesRealDatabase()) {
            Schema::dropAllTables();
        }
    }

    protected function tearDown(): void
    {
        Traffic::flush();

        parent::tearDown();
    }
}
