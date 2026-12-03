<?php

namespace EtienneScherrer\Traffic;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class Traffic
{
    /** @var list<Closure(Request): bool> */
    protected static array $exclusions = [];

    /**
     * Registers a callback that claims requests the app does not want counted.
     *
     * @param  Closure(Request): bool  $callback
     */
    public static function excludeWhen(Closure $callback): void
    {
        static::$exclusions[] = $callback;
    }

    public static function isExcluded(Request $request): bool
    {
        foreach (static::$exclusions as $callback) {
            if ($callback($request)) {
                return true;
            }
        }

        return false;
    }

    public static function flush(): void
    {
        static::$exclusions = [];
    }

    public static function store(): Repository
    {
        return Cache::store(config('traffic.cache_store'));
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('traffic.timezone'));
    }

    /**
     * A one-way hash that only matches within a day in the configured timezone: the salt
     * is random, kept for 50 hours and then expires, so a past hash cannot be traced back to an IP.
     */
    public static function visitorHash(Request $request): string
    {
        $salt = static::store()->remember(
            'analytics-salt:'.static::today()->format('Y-m-d'),
            now()->addHours(50),
            fn (): string => bin2hex(random_bytes(32)),
        );

        return hash('sha256', $salt.'|'.$request->ip().'|'.$request->userAgent());
    }
}
