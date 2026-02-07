# Usage

## Add the Trait
```php
use UntangleDev\LaravelSessions\Concerns\HasSessions;

class User extends Authenticatable
{
    use HasSessions;
}
```

## List Sessions
```php
$user->sessions; // Collection of Session models
$user->sessions->current();
```

## Session Fields
```php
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

## Resolve Location On Demand
```php
$session->resolveLocation();
```

## Revocation
```php
use UntangleDev\LaravelSessions\Models\Session;

Session::revoke($sessionId);
Session::revokeAllExcept($user, current: true);
Session::revokeAllExceptCurrent($user);
Session::revokeAll($user);
```

## Trust
```php
Session::trust($session, ttl: 90); // days
Session::untrust($session);
```

Trust is device-scoped by default (based on fingerprint). Set `trust.scope` to `session` if you prefer session-only trust.

## Inactivity Timers
Enable inactivity timers to revoke or notify on idle sessions or max session age.

```php
'inactivity' => [
    'enabled' => true,
    'max_idle_minutes' => 30,
    'max_session_hours' => 12,
    'action' => 'revoke', // revoke | event | none
],
```

## Concurrency Limits
```php
'sessions' => [
    'max_active' => 5,
    'eviction' => 'oldest',
],
```
