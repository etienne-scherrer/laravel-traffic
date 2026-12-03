<?php

use Carbon\CarbonImmutable;
use EtienneScherrer\Traffic\Filament\Pages\Statistics;
use EtienneScherrer\Traffic\Filament\TrafficPlugin;
use EtienneScherrer\Traffic\Filament\Widgets\TrafficChart;
use EtienneScherrer\Traffic\Tests\Fixtures\AdminPanelProvider;
use EtienneScherrer\Traffic\Tests\Fixtures\LongerStatistics;
use EtienneScherrer\Traffic\Tests\Fixtures\PanelUser;
use EtienneScherrer\Traffic\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;

uses()->group('filament');

function migrateWithUsers(): void
{
    artisan('migrate')->assertSuccessful();

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->boolean('is_admin')->default(false);
        $table->rememberToken();
        $table->timestamps();
    });
}

function panelUser(bool $isAdmin): PanelUser
{
    return PanelUser::query()->create([
        'name' => $isAdmin ? 'Admin' : 'Editor',
        'email' => $isAdmin ? 'admin@example.test' : 'editor@example.test',
        'password' => 'secret',
        'is_admin' => $isAdmin,
    ]);
}

function trafficPage(string $date, string $host, string $path, int $views, int $visitors): void
{
    DB::table('traffic_days')->updateOrInsert(['date' => $date, 'host' => $host], ['views' => $views, 'visitors' => $visitors]);
    DB::table('traffic_pages')->insert(['date' => $date, 'host' => $host, 'path' => $path, 'views' => $views, 'visitors' => $visitors]);
}

function rebootWithPlugin(Closure $plugin): void
{
    AdminPanelProvider::$plugin = $plugin;

    test()->rebootApplication(); // @phpstan-ignore method.notFound (Pest binds test() to the test case)

    migrateWithUsers();
}

beforeEach(function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-03 12:00:00', 'Europe/Zurich'));

    migrateWithUsers();
});

afterEach(function () {
    AdminPanelProvider::$plugin = null;
    Carbon::setTestNow();
});

it('shows the page to an authorized user', function () {
    actingAs(panelUser(isAdmin: true))
        ->get('/admin/statistics')
        ->assertOk()
        ->assertSee('Statistik');
});

it('forbids the page to anyone else', function () {
    actingAs(panelUser(isAdmin: false))
        ->get('/admin/statistics')
        ->assertForbidden();
});

it('shows the page to nobody without authorize', function () {
    rebootWithPlugin(fn (): TrafficPlugin => TrafficPlugin::make());

    actingAs(panelUser(isAdmin: true))
        ->get('/admin/statistics')
        ->assertForbidden();

    expect(Statistics::canAccess())->toBeFalse();
});

it('lists the top pages of the period', function () {
    trafficPage('2026-12-01', 'a.test', '/', 6, 3);
    trafficPage('2026-12-02', 'a.test', '/kontakt', 10, 5);
    trafficPage('2026-12-03', 'a.test', '/alpha', 1, 1);
    trafficPage('2026-10-01', 'a.test', '/outside', 50, 5);

    actingAs(panelUser(isAdmin: true));

    get('/admin/statistics')
        ->assertOk()
        ->assertSeeInOrder(['Meistbesuchte Seiten', 'Besucher (Summe pro Tag)', '>/kontakt</td>', '>/</td>', '>/alpha</td>'], false)
        ->assertDontSee('/outside');
});

it('shows the host picker only with more than one host', function () {
    actingAs(panelUser(isAdmin: true));
    Filament::setCurrentPanel('admin');

    trafficPage('2026-12-01', 'a.test', '/', 6, 3);

    Livewire::test(Statistics::class)
        ->assertFormFieldHidden('host', 'filtersForm')
        ->assertDontSee('a.test');

    trafficPage('2026-12-02', 'b.test', '/b', 2, 1);

    Livewire::test(Statistics::class)
        ->assertFormFieldVisible('host', 'filtersForm')
        ->assertSee(['Website', 'a.test', 'b.test']);
});

it('filters the top pages by a known host and ignores an unknown one', function () {
    actingAs(panelUser(isAdmin: true));
    Filament::setCurrentPanel('admin');

    trafficPage('2026-12-01', 'a.test', '/only-a', 6, 3);
    trafficPage('2026-12-02', 'b.test', '/only-b', 2, 1);

    // Livewire hydrates a fresh component on every update, so the instance is fetched after each one.
    $host = function ($page): ?string {
        /** @var Statistics $statistics */
        $statistics = $page->instance();

        return $statistics->host();
    };

    $page = Livewire::test(Statistics::class)->set('filters.host', 'b.test');

    expect($host($page))->toBe('b.test');
    $page->assertSee('/only-b')->assertDontSee('/only-a');

    $page->set('filters.host', 'evil.test');

    expect($host($page))->toBeNull();
    $page->assertSee(['/only-a', '/only-b']);
});

it('falls back on bad filter values', function () {
    actingAs(panelUser(isAdmin: true));
    Filament::setCurrentPanel('admin');

    $default = Statistics::defaultPeriod();

    expect($default[0]->toDateString())->toBe('2026-11-04')
        ->and($default[1]->toDateString())->toBe('2026-12-03');

    Livewire::test(Statistics::class)
        ->set('filters.from', 'foo')
        ->set('filters.until', '')
        ->assertOk()
        ->set('filters.from', '2026-12-02')
        ->set('filters.until', '2026-11-20')
        ->assertOk();

    expect(Statistics::periodFrom(['from' => 'foo', 'until' => '']))->toEqual($default)
        ->and(Statistics::periodFrom(null))->toEqual($default)
        ->and(array_map(
            fn (CarbonImmutable $date): string => $date->toDateString(),
            Statistics::periodFrom(['from' => '2026-12-02', 'until' => '2026-11-20']),
        ))->toBe(['2026-11-20', '2026-12-02']);
});

it('bounds the period to three years ending today', function (array $filters, array $expected) {
    $period = Statistics::periodFrom($filters);

    expect(array_map(fn (CarbonImmutable $date): string => $date->toDateString(), $period))->toBe($expected);
})->with([
    'a year typed as 0002' => [['from' => '0002-01-01', 'until' => '2026-12-01'], ['2023-12-01', '2026-12-01']],
    'an until in the future' => [['from' => '2026-11-01', 'until' => '2030-01-01'], ['2026-11-01', '2026-12-03']],
    'both in the future' => [['from' => '2030-01-01', 'until' => '2030-02-01'], ['2026-12-03', '2026-12-03']],
    'both far in the past' => [['from' => '0001-01-01', 'until' => '0005-06-01'], ['0002-06-01', '0005-06-01']],
]);

it('limits the date pickers to three years ending today', function () {
    actingAs(panelUser(isAdmin: true));
    Filament::setCurrentPanel('admin');

    Livewire::test(Statistics::class)
        ->assertFormFieldExists('from', 'filtersForm', fn (DatePicker $field): bool => $field->getMinDate() === '2023-12-03 00:00:00'
            && $field->getMaxDate() === '2026-12-03 23:59:59')
        ->assertFormFieldExists('until', 'filtersForm', fn (DatePicker $field): bool => $field->getMaxDate() === '2026-12-03 23:59:59');
});

it('uses a subclass page and its default period', function () {
    rebootWithPlugin(fn (): TrafficPlugin => TrafficPlugin::make()
        ->authorize(fn (User $user): bool => $user->is_admin)
        ->page(LongerStatistics::class));

    actingAs(panelUser(isAdmin: true));
    Filament::setCurrentPanel('admin');

    expect(TrafficPlugin::get()->getPage())->toBe(LongerStatistics::class);

    $chart = Livewire::test(TrafficChart::class)->instance();
    $data = (new ReflectionMethod($chart, 'getCachedData'))->invoke($chart);

    expect($data['labels'][0])->toBe('05.09.')
        ->and($data['labels'])->toHaveCount(90)
        ->and(array_column($data['datasets'], 'label'))->toBe(['Besucher', 'Seitenaufrufe'])
        ->and($data['datasets'][0]['borderColor'])->toStartWith('rgb(')
        ->and($data['datasets'][1]['borderColor'])->toStartWith('rgb(');

    get('/admin/statistics')->assertOk()->assertSee('Statistik');
});
