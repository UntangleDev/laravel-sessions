# Troubleshooting

## No Sessions Show Up
- Ensure the tracking middleware is registered (auto by default).
- Ensure you are using the `web` middleware group or you added the middleware manually.

## Sessions Missing Device or Location
- If `tracking.capture_user_agent` is false, device parsing will be limited.
- If `tracking.ip_mode` is `none` or `anonymized`, location resolution is disabled.
- Check `geo.resolve_on_track`.

## Revocation Does Not Remove Session
- Some session drivers may not support direct destroy calls.
- For database sessions, ensure `session.table` and `laravel-sessions.tables.driver` match.

## Scheduler Setup
```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('sessions:prune --days=90')->daily();
}
```
