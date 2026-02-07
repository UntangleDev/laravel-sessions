# Commands

## Revoke a Session
```
php artisan sessions:revoke {session_id}
```

## Revoke a User's Sessions
```
php artisan sessions:revoke-user {user_id}
```

## List a User's Sessions
```
php artisan sessions:list {user_id} {--current} {--trusted}
```

## Prune Old Sessions
```
php artisan sessions:prune {--days=90} {--revoke} {--orphans}
```

Notes:
- `--revoke` also removes entries from the session driver (when possible).
- `--orphans` removes metadata without a matching database session row.
