# Documentation

## Docs Path
All documentation lives in the `docs/` folder. Start here:
- `docs/index.md` (this file)
- `docs/configuration.md`
- `docs/usage.md`
- `docs/commands.md`
- `docs/events.md`
- `docs/security.md`
- `docs/release.md`
- `docs/troubleshooting.md`
 - `dev-app/` (local integration app; gitignored)

## Overview
`laravel-sessions` adds first-class session metadata to Laravel so you can list devices, revoke sessions, and manage trust and concurrency limits.

Key ideas:
- **Metadata** is stored in `session_metadata` and is independent from Laravel's session store.
- **Tracking** is handled by middleware and can be auto-registered.
- **Revocation** removes metadata and attempts to remove the session from the session store.

## Quick Start
1. Install the package.
2. Publish config and migrations.
3. Run migrations.
4. Add the `HasSessions` trait to your User model.
5. Ensure the tracking middleware is registered (auto by default).

```bash
composer require untangledev/laravel-sessions
php artisan vendor:publish --tag=laravel-sessions
php artisan migrate
```

## Minimal Usage
```php
$user->sessions; // Collection of Session models
$user->sessions->current();

$session->device;
$session->location;
$session->last_active_at;
$session->isCurrent();
$session->isTrusted();
```

## Read Next
- Configuration details: `docs/configuration.md`
- Usage examples: `docs/usage.md`
- CLI commands: `docs/commands.md`
- Events: `docs/events.md`
- Security and privacy: `docs/security.md`
- Troubleshooting: `docs/troubleshooting.md`
