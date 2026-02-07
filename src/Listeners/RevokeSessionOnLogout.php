<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Listeners;

use Illuminate\Auth\Events\Logout;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Services\SessionManager;

class RevokeSessionOnLogout
{
    public function handle(Logout $event): void
    {
        if (!config('laravel-sessions.tracking.revoke_on_logout', true)) {
            return;
        }

        try {
            $sessionId = app(CurrentSessionIdResolver::class)->resolve();
            if (!$sessionId) {
                return;
            }

            app(SessionManager::class)->revoke($sessionId);
        } catch (\Throwable $e) {
            // no-op
        }
    }
}
