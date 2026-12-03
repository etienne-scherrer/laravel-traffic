<?php

namespace EtienneScherrer\Traffic;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

    /**
     * @return Collection<string, object{views: int, visitors: int}>
     */
    public static function days(CarbonImmutable $from, CarbonImmutable $until, ?string $host = null): Collection
    {
        [$from, $until] = static::wholeDays($from, $until);

        $totals = DB::table('traffic_days')
            ->selectRaw('date, SUM(views) as views, SUM(visitors) as visitors')
            ->where('date', '>=', $from->toDateString())
            ->where('date', '<', $until->addDay()->toDateString())
            ->when($host !== null, fn ($query) => $query->where('host', $host))
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $days = collect();

        for ($date = $from; $date->lte($until); $date = $date->addDay()) {
            $key = $date->toDateString();
            $row = $totals->get($key);

            $days[$key] = (object) [
                'views' => (int) ($row->views ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
            ];
        }

        return $days;
    }

    /**
     * @return Collection<int, object{host: string, path: string, views: int, visitors: int}>
     */
    public static function topPages(CarbonImmutable $from, CarbonImmutable $until, ?string $host = null, int $limit = 10): Collection
    {
        [$from, $until] = static::wholeDays($from, $until);

        /** @phpstan-ignore return.type (the cast yields object&stdClass, which Collection's invariance rejects) */
        return DB::table('traffic_pages')
            ->selectRaw('host, path, SUM(views) as views, SUM(visitors) as visitors')
            ->where('date', '>=', $from->toDateString())
            ->where('date', '<', $until->addDay()->toDateString())
            ->when($host !== null, fn ($query) => $query->where('host', $host))
            ->groupBy('host', 'path')
            ->orderByDesc('views')
            ->orderBy('path')
            ->orderBy('host')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): object => (object) [
                'host' => (string) $row->host,
                'path' => (string) $row->path,
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
            ])
            ->values();
    }

    /**
     * @return list<string>
     */
    public static function hosts(CarbonImmutable $from, CarbonImmutable $until): array
    {
        [$from, $until] = static::wholeDays($from, $until);

        return DB::table('traffic_days')
            ->where('date', '>=', $from->toDateString())
            ->where('date', '<', $until->addDay()->toDateString())
            ->distinct()
            ->orderBy('host')
            ->pluck('host')
            ->map(fn ($host): string => (string) $host)
            ->values()
            ->all();
    }

    /**
     * Dates are stored in the configured timezone, so the bounds are read in it too.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    protected static function wholeDays(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $timezone = config('traffic.timezone');

        return [$from->setTimezone($timezone)->startOfDay(), $until->setTimezone($timezone)->startOfDay()];
    }
}
