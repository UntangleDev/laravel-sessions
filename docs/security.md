# Security and Privacy

## Data Stored
By default, the package stores:
- IP address
- User agent
- Device fingerprint (derived from IP subnet + UA)
- Optional location string
- Anomaly metadata (timestamp and count)
- Device trust records (fingerprint + trusted_until)

## Minimizing Data
Use configuration to reduce personal data:
```php
'fingerprint' => [
    'enabled' => false,
],

'tracking' => [
    'capture_ip' => false,
    'capture_user_agent' => false,
    'ip_mode' => 'none',
    'detect_anomalies' => false,
    'revoke_on_logout' => false,
],

'trust' => [
    'scope' => 'session',
],
```

## Location Lookups
Set `geo.resolve_on_track` to `false` and call `$session->resolveLocation()` manually to avoid running lookups during request termination.

## Orphan Cleanup
If you use the database session driver, prune orphan metadata records:
```
php artisan sessions:prune --orphans --days=0
```

## Retention
Schedule pruning to match your retention policy. See `docs/troubleshooting.md` for scheduler hints.
