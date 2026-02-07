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
$session->isCurrent();
$session->isTrusted();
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

## Concurrency Limits
```php
'sessions' => [
    'max_active' => 5,
    'eviction' => 'oldest',
],
```
