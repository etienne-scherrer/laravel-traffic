<?php

namespace EtienneScherrer\Traffic\Detection;

class BotUserAgent
{
    /**
     * Families listed: search and AI crawlers (bot, crawl, spider, slurp, gpt, claude,
     * perplexity, ahrefs, semrush), uptime probes and scanners (blackbox, scan, headless),
     * scripting clients and HTTP libraries (curl, wget, python, go-http, java/, okhttp,
     * axios, node-fetch, libwww) and link-preview fetchers (preview, facebookexternalhit).
     * An empty agent is no browser either. Each entry of `traffic.extra_bots` is added as a
     * case-insensitive substring.
     */
    public static function matches(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        $extra = array_map(
            fn (string $bot): string => preg_quote($bot, '/'),
            array_filter(
                (array) config('traffic.extra_bots', []),
                fn (mixed $bot): bool => is_string($bot) && trim($bot) !== '',
            ),
        );

        $pattern = '/bot|crawl|spider|slurp|blackbox|curl|wget|python|go-http|java\/|okhttp|axios|node-fetch|libwww|headless|preview|facebookexternalhit|scan|gpt|claude|perplexity|ahrefs|semrush'
            .($extra === [] ? '' : '|'.implode('|', $extra))
            .'/i';

        return (bool) preg_match($pattern, $userAgent);
    }
}
