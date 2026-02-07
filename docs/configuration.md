# Configuration

The config file is `config/laravel-sessions.php`.

## Sessions
```php
'sessions' => [
    'max_active' => 5,
    'eviction' => 'oldest', // or 'prevent' (also accepts EvictionStrategy enum)
],
```

## Middleware
```php
'middleware' => [
    'auto_register' => true,
    'group' => 'web',
],
```

## Tracking
```php
'tracking' => [
    'emit_skipped' => false,
    'capture_ip' => true,
    'capture_user_agent' => true,
    'ip_mode' => 'full', // full | anonymized | none
    'require_persisted' => false,
],
```

## Geo
```php
'geo' => [
    'driver' => 'null', // null | maxmind
    'resolve_on_track' => true,
    'maxmind' => [
        'database_path' => storage_path('app/geoip/GeoLite2-City.mmdb'),
    ],
],
```

## Fingerprint
```php
'fingerprint' => [
    'enabled' => true,
],
```

## Current Session Resolver
```php
'current_session_resolver' => App\Support\MySessionResolver::class,
```

Your resolver should implement `UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver`.

## Pruning
```php
'prune' => [
    'days' => 90,
    'revoke' => false,
    'orphans' => false,
],
```
