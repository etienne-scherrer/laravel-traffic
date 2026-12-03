<?php

namespace EtienneScherrer\Traffic\Http;

use Closure;
use EtienneScherrer\Traffic\Detection\BotUserAgent;
use EtienneScherrer\Traffic\Detection\SignedIn;
use EtienneScherrer\Traffic\Traffic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CountPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Counting runs after the response is sent and must never break a page.
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! $this->counts($request, $response)) {
                return;
            }

            $date = Traffic::today()->format('Y-m-d');
            $host = self::hostOf($request);
            $path = self::pathOf($request);
            $hash = Traffic::visitorHash($request);
            $expiry = now()->addHours(50);

            $newToday = Traffic::store()->add("seen:{$date}:{$host}:{$hash}", true, $expiry);
            $newOnPage = Traffic::store()->add("seen:{$date}:{$host}:{$hash}:".sha1($path), true, $expiry);

            $this->increment('traffic_days', ['date' => $date, 'host' => $host], ['date', 'host'], $newToday);
            $this->increment('traffic_pages', ['date' => $date, 'host' => $host, 'path' => $path], ['date', 'host', 'path'], $newOnPage);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * A route with a secret parameter is stored as its pattern, so a secret link never lands in the statistics.
     */
    public static function pathOf(Request $request): string
    {
        $route = $request->route();

        if ($route !== null && array_any(config('traffic.secret_parameters'), fn (string $name): bool => $route->hasParameter($name))) {
            $path = '/'.ltrim($route->uri(), '/');
        } else {
            $path = '/'.ltrim($request->path(), '/');
        }

        // The column holds 255 characters, and a longer path would make the upsert throw.
        return mb_substr($path, 0, 255);
    }

    public static function hostOf(Request $request): string
    {
        return strtolower($request->getHost());
    }

    private function counts(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! SignedIn::check($request)
            && ! BotUserAgent::matches($request->userAgent())
            && ! $request->is(...config('traffic.excluded_paths'))
            && ! Traffic::isExcluded($request);
    }

    /**
     * @param  array<string, string>  $keys
     * @param  list<string>  $uniqueBy
     */
    private function increment(string $table, array $keys, array $uniqueBy, bool $newVisitor): void
    {
        $visitors = $newVisitor ? 1 : 0;
        $now = now();

        DB::table($table)->upsert(
            [$keys + ['views' => 1, 'visitors' => $visitors, 'created_at' => $now, 'updated_at' => $now]],
            $uniqueBy,
            [
                'views' => DB::raw('views + 1'),
                'visitors' => DB::raw("visitors + {$visitors}"),
                'updated_at' => $now,
            ],
        );
    }
}
