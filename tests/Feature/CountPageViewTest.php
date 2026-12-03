<?php

use EtienneScherrer\Traffic\Http\CountPageView;
use EtienneScherrer\Traffic\Tests\Fixtures\ThrowingStore;
use EtienneScherrer\Traffic\Tests\Fixtures\User;
use EtienneScherrer\Traffic\Traffic;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\withHeaders;
use function Pest\Laravel\withoutMiddleware;
use function Pest\Laravel\withServerVariables;

beforeEach(function () {
    artisan('migrate')->assertSuccessful();

    Route::middleware('web')->group(function () {
        $page = fn () => response('<html><body>ok</body></html>');

        Route::get('/', $page);
        Route::get('/kontakt', $page);
        Route::get('/admin/login', $page);
        Route::get('/up', $page);
        Route::get('/quiz/join/{sessionCode}', $page);
        Route::get('/share/{token}', $page);
        Route::get('/json', fn () => response()->json(['ok' => true]));
        Route::get('/gone', fn () => abort(404));
        Route::get('/{slug}', $page)->where('slug', '.*');
        Route::post('/kontakt/senden', $page);
    });
});

function todayZurich(): string
{
    return Traffic::today()->format('Y-m-d');
}

function countedRows(): int
{
    return DB::table('traffic_days')->count() + DB::table('traffic_pages')->count();
}

it('counts a page view and a visitor', function () {
    get('/kontakt')->assertOk();

    $day = DB::table('traffic_days')->where('date', todayZurich())->first();
    $page = DB::table('traffic_pages')->where('date', todayZurich())->where('path', '/kontakt')->first();

    expect($day->views)->toBe(1)->and($day->visitors)->toBe(1)
        ->and($day->host)->toBe('localhost')
        ->and($page->views)->toBe(1)->and($page->visitors)->toBe(1);
});

it('adds a view but no visitor when the same visitor returns', function () {
    get('/kontakt')->assertOk();
    get('/kontakt')->assertOk();
    get('/')->assertOk();

    $day = DB::table('traffic_days')->first();
    $contact = DB::table('traffic_pages')->where('path', '/kontakt')->first();
    $home = DB::table('traffic_pages')->where('path', '/')->first();

    expect($day->views)->toBe(3)->and($day->visitors)->toBe(1)
        ->and($contact->views)->toBe(2)->and($contact->visitors)->toBe(1)
        ->and($home->views)->toBe(1)->and($home->visitors)->toBe(1);
});

it('counts two visitors apart', function () {
    withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get('/kontakt')->assertOk();
    withServerVariables(['REMOTE_ADDR' => '203.0.113.6'])->get('/kontakt')->assertOk();

    $day = DB::table('traffic_days')->first();

    expect($day->views)->toBe(2)->and($day->visitors)->toBe(2);
});

it('does not count bots', function (string $userAgent) {
    withHeaders(['User-Agent' => $userAgent])->get('/kontakt')->assertOk();

    expect(countedRows())->toBe(0);
})->with([
    'blackbox' => 'Blackbox-Exporter/0.29.1',
    'curl' => 'curl/8.23.0',
    'googlebot' => 'Googlebot/2.1',
    'gptbot' => 'GPTBot/1.1',
    'facebook' => 'facebookexternalhit/1.1',
    'python' => 'python-requests/2.32',
    'empty' => '',
]);

it('does not count a signed in user', function () {
    actingAs(new User)->get('/')->assertOk();

    expect(countedRows())->toBe(0);
});

it('does not count JSON', function () {
    get('/json')->assertOk();

    expect(countedRows())->toBe(0);
});

it('does not count a post', function () {
    // Without the forgery check the post answers 200, so only the method rule can reject it.
    withoutMiddleware(PreventRequestForgery::class)->post('/kontakt/senden')->assertOk();

    expect(countedRows())->toBe(0);
});

it('does not count a 404', function () {
    get('/gone')->assertNotFound();

    expect(countedRows())->toBe(0);
});

it('does not count an excluded path', function () {
    get('/up');
    get('/admin/login');

    expect(countedRows())->toBe(0);
});

it('skips a request an app exclusion claims', function () {
    Traffic::excludeWhen(fn (Request $request) => $request->is('kontakt'));

    get('/kontakt')->assertOk();
    get('/')->assertOk();

    expect(DB::table('traffic_pages')->pluck('path')->all())->toBe(['/']);
});

it('strips the query string', function () {
    get('/kontakt?utm_source=x')->assertOk();

    expect(DB::table('traffic_pages')->pluck('path')->all())->toBe(['/kontakt']);
});

it('stores a token route as its pattern', function () {
    get('/share/abc123secret')->assertOk();

    $paths = DB::table('traffic_pages')->pluck('path')->all();

    expect($paths)->toBe(['/share/{token}'])
        ->and(implode(' ', $paths))->not->toContain('abc123secret');
});

it('stores any configured secret parameter as the route pattern', function () {
    config(['traffic.secret_parameters' => ['token', 'sessionCode']]);

    get('/quiz/join/XYZ789')->assertOk();

    expect(DB::table('traffic_pages')->pluck('path')->all())->toBe(['/quiz/join/{sessionCode}']);
});

it('counts each host on its own', function () {
    get('http://a.test/')->assertOk();
    get('http://b.test/')->assertOk();

    $days = DB::table('traffic_days')->orderBy('host')->get();
    $pages = DB::table('traffic_pages')->orderBy('host')->get();

    expect($days->pluck('host')->all())->toBe(['a.test', 'b.test'])
        ->and($days->pluck('visitors')->all())->toBe([1, 1])
        ->and($pages->pluck('host')->all())->toBe(['a.test', 'b.test'])
        ->and($pages->pluck('visitors')->all())->toBe([1, 1]);
});

it('stores the host lowercased and without port', function () {
    get('http://Example.CH:8443/')->assertOk();

    expect(DB::table('traffic_days')->pluck('host')->all())->toBe(['example.ch']);
});

it('truncates a path longer than 255 characters', function () {
    get('/'.str_repeat('a', 300))->assertOk();

    $paths = DB::table('traffic_pages')->pluck('path')->all();

    expect($paths)->toHaveCount(1)
        ->and(mb_strlen($paths[0]))->toBe(255);
});

it('serves the page when the cache store fails', function () {
    Exceptions::fake();
    Cache::extend('throwing', fn () => Cache::repository(new ThrowingStore));
    config(['cache.stores.traffic_throwing' => ['driver' => 'throwing'], 'traffic.cache_store' => 'traffic_throwing']);

    get('/kontakt')->assertOk();

    expect(DB::table('traffic_days')->count())->toBe(0);
    Exceptions::assertReported(RuntimeException::class);
});

it('serves the page when the counter tables are missing', function () {
    Exceptions::fake();
    Schema::drop('traffic_days');

    get('/kontakt')->assertOk();

    Exceptions::assertReported(QueryException::class);
});

it('counts on the Zurich date', function () {
    Carbon::setTestNow('2026-12-03 23:30:00 UTC');

    get('/kontakt')->assertOk();

    expect(DB::table('traffic_days')->value('date'))->toBe('2026-12-04');

    Carbon::setTestNow();
});

it('exposes the path and host helpers', function () {
    $request = Request::create('http://Example.CH:8443/a/b?x=1');

    expect(CountPageView::pathOf($request))->toBe('/a/b')
        ->and(CountPageView::hostOf($request))->toBe('example.ch');
});

it('counts nothing when disabled', function () {
    // The provider decides at boot, so the app is rebuilt with the switch off.
    putenv('TRAFFIC_ENABLED=false');

    try {
        $this->rebootApplication(); // @phpstan-ignore method.notFound (Pest binds $this to the test case)
        artisan('migrate')->assertSuccessful();
        Route::middleware('web')->get('/kontakt', fn () => response('<html></html>'));

        get('/kontakt')->assertOk();

        expect(config('traffic.enabled'))->toBeFalse()
            ->and(countedRows())->toBe(0);
    } finally {
        putenv('TRAFFIC_ENABLED');
    }
});
