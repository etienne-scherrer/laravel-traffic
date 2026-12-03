<?php

use Carbon\CarbonImmutable;
use EtienneScherrer\Traffic\Traffic;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

function requestFrom(string $ip, string $userAgent = 'Firefox'): Request
{
    return Request::create('/', 'GET', server: [
        'REMOTE_ADDR' => $ip,
        'HTTP_USER_AGENT' => $userAgent,
    ]);
}

it('gives the same visitor the same hash within a day', function () {
    $first = Traffic::visitorHash(requestFrom('203.0.113.5'));
    $second = Traffic::visitorHash(requestFrom('203.0.113.5'));

    expect($first)->toBe($second)->toMatch('/^[0-9a-f]{64}$/');
});

it('gives a different browser a different hash', function () {
    $firefox = Traffic::visitorHash(requestFrom('203.0.113.5', 'Firefox'));
    $safari = Traffic::visitorHash(requestFrom('203.0.113.5', 'Safari'));

    expect($firefox)->not->toBe($safari);
});

it('gives a different IP a different hash', function () {
    $first = Traffic::visitorHash(requestFrom('203.0.113.5'));
    $second = Traffic::visitorHash(requestFrom('203.0.113.6'));

    expect($first)->not->toBe($second);
});

it('changes the hash the next day', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-11-24 10:00:00', 'Europe/Zurich'));
    $today = Traffic::visitorHash(requestFrom('203.0.113.5'));

    Carbon::setTestNow(CarbonImmutable::parse('2026-11-25 10:00:00', 'Europe/Zurich'));
    $tomorrow = Traffic::visitorHash(requestFrom('203.0.113.5'));

    expect($today)->not->toBe($tomorrow);
});

it('starts a new day at midnight in Zurich', function () {
    Carbon::setTestNow('2026-12-03 22:30:00 UTC');
    $before = Traffic::visitorHash(requestFrom('203.0.113.5'));

    Carbon::setTestNow('2026-12-03 23:30:00 UTC');
    $after = Traffic::visitorHash(requestFrom('203.0.113.5'));

    expect(Traffic::today()->toDateString())->toBe('2026-12-04')
        ->and($after)->not->toBe($before);
});

it('keeps the IP out of the hash and the stored salt', function () {
    $hash = Traffic::visitorHash(requestFrom('203.0.113.5'));

    expect($hash)->not->toContain('203.0.113.5')
        ->and(Traffic::store()->get('analytics-salt:'.Traffic::today()->format('Y-m-d')))
        ->not->toContain('203.0.113.5');
});

it('keeps the salt in the configured store only, never the database', function () {
    Traffic::visitorHash(requestFrom('203.0.113.5'));

    expect(Traffic::store()->has('analytics-salt:'.Traffic::today()->format('Y-m-d')))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeFalse();
});

it('keeps the salt when the default cache is cleared', function () {
    $before = Traffic::visitorHash(requestFrom('203.0.113.5'));

    Artisan::call('cache:clear');

    expect(Traffic::visitorHash(requestFrom('203.0.113.5')))->toBe($before);
});
