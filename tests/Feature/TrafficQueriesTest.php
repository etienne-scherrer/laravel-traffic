<?php

use EtienneScherrer\Traffic\Traffic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\artisan;

beforeEach(function () {
    artisan('migrate')->assertSuccessful();

    $day = fn (string $date, string $host, int $views, int $visitors) => DB::table('traffic_days')->insert([
        'date' => $date, 'host' => $host, 'views' => $views, 'visitors' => $visitors,
    ]);
    $page = fn (string $date, string $host, string $path, int $views, int $visitors) => DB::table('traffic_pages')->insert([
        'date' => $date, 'host' => $host, 'path' => $path, 'views' => $views, 'visitors' => $visitors,
    ]);

    $day('2026-12-01', 'a.test', 10, 4);
    $day('2026-12-01', 'b.test', 5, 2);
    $day('2026-12-03', 'a.test', 7, 3);
    $day('2026-12-04', 'a.test', 99, 99);
    $day('2026-11-30', 'c.test', 99, 99);

    $page('2026-12-01', 'a.test', '/', 6, 3);
    $page('2026-12-03', 'a.test', '/', 4, 2);
    $page('2026-12-01', 'a.test', '/kontakt', 10, 5);
    $page('2026-12-01', 'b.test', '/b', 10, 1);
    $page('2026-12-01', 'a.test', '/alpha', 1, 1);
    $page('2026-12-05', 'a.test', '/outside', 50, 5);
});

it('returns a zero-filled day for every date of the period including both ends', function () {
    $days = Traffic::days(Carbon::parse('2026-12-01')->toImmutable(), Carbon::parse('2026-12-03')->toImmutable());

    expect($days->keys()->all())->toBe(['2026-12-01', '2026-12-02', '2026-12-03'])
        ->and($days['2026-12-01']->views)->toBe(15)
        ->and($days['2026-12-01']->visitors)->toBe(6)
        ->and($days['2026-12-02']->views)->toBe(0)
        ->and($days['2026-12-02']->visitors)->toBe(0)
        ->and($days['2026-12-03']->views)->toBe(7);
});

it('filters days by host', function () {
    $days = Traffic::days(Carbon::parse('2026-12-01')->toImmutable(), Carbon::parse('2026-12-03')->toImmutable(), 'b.test');

    expect($days['2026-12-01']->views)->toBe(5)
        ->and($days['2026-12-03']->views)->toBe(0);
});

it('orders top pages by views then path and applies the limit', function () {
    $from = Carbon::parse('2026-12-01')->toImmutable();
    $until = Carbon::parse('2026-12-03')->toImmutable();

    $pages = Traffic::topPages($from, $until);

    expect($pages->pluck('path')->all())->toBe(['/', '/b', '/kontakt', '/alpha'])
        ->and($pages->first()->views)->toBe(10)
        ->and($pages->first()->host)->toBe('a.test')
        ->and(Traffic::topPages($from, $until, null, 2))->toHaveCount(2)
        ->and(Traffic::topPages($from, $until, 'b.test')->pluck('path')->all())->toBe(['/b']);
});

it('lists the hosts with rows in the period, sorted', function () {
    expect(Traffic::hosts(Carbon::parse('2026-12-01')->toImmutable(), Carbon::parse('2026-12-03')->toImmutable()))
        ->toBe(['a.test', 'b.test']);
});

it('keeps the last day when the bounds carry a time', function () {
    $from = Carbon::parse('2026-12-01 15:00', 'Europe/Zurich')->toImmutable();
    $until = Carbon::parse('2026-12-03 10:00', 'Europe/Zurich')->toImmutable();

    $days = Traffic::days($from, $until);

    expect($days->keys()->all())->toBe(['2026-12-01', '2026-12-02', '2026-12-03'])
        ->and($days['2026-12-03']->views)->toBe(7);
});
