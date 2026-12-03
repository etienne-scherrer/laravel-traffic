<?php

namespace EtienneScherrer\Traffic;

use Closure;
use Illuminate\Http\Request;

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
}
