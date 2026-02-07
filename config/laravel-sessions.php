<?php

declare(strict_types=1);

return [
    'sessions' => [
        'max_active' => 5,
        'eviction' => 'oldest', // or "prevent"
    ],

    'middleware' => [
        'auto_register' => true,
        'group' => 'web',
    ],

    'tracking' => [
        'emit_skipped' => false,
        'capture_ip' => true,
        'capture_user_agent' => true,
        'ip_mode' => 'full', // full | anonymized | none
        'require_persisted' => false,
        'detect_anomalies' => true,
        'anomaly_action' => 'event', // none | event | revoke
        'revoke_on_logout' => true,
    ],

    'tables' => [
        'metadata' => 'session_metadata',
        'driver' => 'sessions',
        'device_trusts' => 'session_device_trusts',
    ],

    'geo' => [
        'driver' => 'null', // null | maxmind
        'resolve_on_track' => true,
        'maxmind' => [
            'database_path' => storage_path('app/geoip/GeoLite2-City.mmdb'),
        ],
    ],

    'fingerprint' => [
        'enabled' => true,
    ],

    'current_session_resolver' => null,

    'trusted_ttl_days' => 90,

    'trust' => [
        'scope' => 'device', // device | session
    ],

    'inactivity' => [
        'enabled' => false,
        'max_idle_minutes' => 60,
        'max_session_hours' => null,
        'action' => 'revoke', // revoke | event | none
    ],

    'prune' => [
        'days' => 90,
        'revoke' => false,
        'orphans' => false,
    ],
];
