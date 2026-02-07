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
    ],

    'tables' => [
        'metadata' => 'session_metadata',
        'driver' => 'sessions',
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

    'prune' => [
        'days' => 90,
        'revoke' => false,
        'orphans' => false,
    ],
];
