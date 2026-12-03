# laravel-traffic

Cookie-free visitor statistics for Laravel apps. Requires PHP 8.5 and Laravel 13.

## Install

```bash
composer require etienne-scherrer/laravel-traffic
```

The service provider is auto-discovered. It registers a `traffic` Redis connection
(a copy of your `default` one, on its own database) and a `traffic` cache store,
unless your app already defines them. Publish the config with:

```bash
php artisan vendor:publish --tag=traffic-config
```

## Environment

| Variable | Default | Purpose |
|---|---|---|
| `TRAFFIC_ENABLED` | `true` | Turns counting on or off |
| `TRAFFIC_CACHE_STORE` | `traffic` | Cache store holding the counters |
| `TRAFFIC_REDIS_DB` | `2` | Redis database of the `traffic` connection |

## Filament

Register the plugin on your panel:

```php
->plugin(\EtienneScherrer\Traffic\Filament\TrafficPlugin::make())
```

## Excluding requests

Paths in `traffic.excluded_paths` are never counted. For anything else, pass a
callback to `Traffic::excludeWhen()` that receives the request and returns `true`
to skip it.

## What is stored

Aggregated counts only: page views and visitors per page, referrer and day.

Never stored: cookies, IP addresses, user agents, or any value of a parameter
listed in `traffic.secret_parameters`. A counting failure is reported and never
reaches the visitor.

## License

MIT
