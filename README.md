# laravel-sessions

[![CI](https://img.shields.io/github/actions/workflow/status/untangledev/laravel-sessions/ci.yml?branch=main)](https://github.com/untangledev/laravel-sessions/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/untangledev/laravel-sessions)](https://packagist.org/packages/untangledev/laravel-sessions)
[![Total Downloads](https://img.shields.io/packagist/dt/untangledev/laravel-sessions)](https://packagist.org/packages/untangledev/laravel-sessions)

Active session management, device tracking, and selective revocation for Laravel.

Full documentation is in `docs/index.md`.

## Why
Laravel gives you a `sessions` table if you use the database driver, but no tooling on top of it. This package adds session models, device parsing, and APIs for revocation and trust.

## Install
```
composer require untangledev/laravel-sessions
```

Publish config and migrations:
```
php artisan vendor:publish --tag=laravel-sessions
```

Note: this package ships migrations for `session_metadata` and `session_device_trusts` (plus add-on columns) and never touches Laravel’s `sessions` or `users` tables.

## Quick Start
1. Run the migration (creates the `session_metadata` table).
```
php artisan migrate
```
2. Add the `HasSessions` trait to your User model.
3. Ensure the tracking middleware is registered (auto by default).
4. Start reading sessions from `$user->sessions`.

By default, the tracking middleware is auto-registered onto the `web` group. You can disable this via config if you want to wire it manually.

```php
// config/laravel-sessions.php
'middleware' => [
    'auto_register' => true,
    'group' => 'web',
],
```

Optional privacy and tracking settings:

```php
// config/laravel-sessions.php
'fingerprint' => [
    'enabled' => true,
],
'tracking' => [
    'emit_skipped' => false, // dispatch SessionTrackingSkipped events
    'capture_ip' => true,
    'capture_user_agent' => true,
    'ip_mode' => 'full', // full | anonymized | none
    'require_persisted' => false, // database driver only
    'detect_anomalies' => true,
    'anomaly_action' => 'event', // none | event | revoke
    'revoke_on_logout' => true,
],
'geo' => [
    'resolve_on_track' => true, // disable to only resolve manually
],
```

Current session resolution (for non-web or custom auth contexts):

```php
// config/laravel-sessions.php
'current_session_resolver' => App\Support\MySessionResolver::class,
```

Your resolver should implement `UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver`.

To wire manually, add the tracking middleware (required to populate metadata):

```php
// app/Http/Kernel.php
protected $middlewareGroups = [
    'web' => [
        // ...
        \UntangleDev\LaravelSessions\Http\Middleware\TrackSessions::class,
    ],
];
```

## Usage
Add the `HasSessions` trait to your User model:

```php
use UntangleDev\LaravelSessions\Concerns\HasSessions;

class User extends Authenticatable
{
    use HasSessions;
}
```

List sessions:

```php
$user->sessions; // Collection of Session models
$user->sessions->current();

$session->ip_address;
$session->user_agent;
$session->device;
$session->location;
$session->last_active_at;
$session->started_at;
$session->anomaly_detected_at;
$session->anomaly_count;
$session->isCurrent();
$session->isTrusted();
$session->isAnomalous();
```

Example controller usage:

```php
use UntangleDev\LaravelSessions\Models\Session;

public function sessions()
{
    $user = auth()->user();
    return $user->sessions->map(fn (Session $session) => [
        'id' => $session->session_id,
        'device' => $session->device,
        'location' => $session->location,
        'last_active_at' => $session->last_active_at,
        'is_current' => $session->isCurrent(),
        'is_trusted' => $session->isTrusted(),
        'is_anomalous' => $session->isAnomalous(),
    ]);
}
```

Revocation:

```php
use UntangleDev\LaravelSessions\Models\Session;

Session::revoke($sessionId);
Session::revokeAllExcept($user, current: true);
Session::revokeAllExceptCurrent($user);
Session::revokeAll($user);
```

Device trust:

```php
Session::trust($session, ttl: 90); // days
Session::untrust($session);
$session->isTrusted();
```

By default, trust is device-scoped (based on fingerprint) and will apply to new sessions from the same device. You can switch to session-scoped trust in config.

Example “log out everywhere else”:

```php
Session::revokeAllExcept(auth()->user(), current: true);
```

Resolve and persist geolocation on demand:

```php
$session->resolveLocation(); // caches to DB
```

Concurrency limits:

```php
// config/laravel-sessions.php
'sessions' => [
    'max_active' => 5,
    'eviction' => 'oldest', // or 'prevent' (also accepts \UntangleDev\LaravelSessions\Enums\EvictionStrategy)
],

'trust' => [
    'scope' => 'device', // device | session
],

'inactivity' => [
    'enabled' => false,
    'max_idle_minutes' => 60,
    'max_session_hours' => null,
    'action' => 'revoke', // revoke | event | none
],
```

## Commands
- `php artisan sessions:revoke {session_id}`
- `php artisan sessions:revoke-user {user_id}`
- `php artisan sessions:list {user_id} {--current} {--trusted}`
- `php artisan sessions:prune {--days=90} {--revoke} {--orphans}`

## Scheduler
To keep metadata tidy, schedule pruning in your app:

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('sessions:prune --days=90')->daily();
}
```

Orphan cleanup (database session driver only):

```php
$schedule->command('sessions:prune --orphans --days=0')->daily();
```

## Events
- `SessionStarted`
- `SessionRevoked`
- `SessionLimitReached`
- `DeviceTrusted`
- `SessionTrackingSkipped` (opt-in via config)
- `SessionAnomalyDetected`
- `SessionInactivityDetected`

## License
MIT
