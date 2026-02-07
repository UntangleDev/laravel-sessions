<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Services;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Carbon;
use SessionHandlerInterface;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Enums\EvictionStrategy;
use UntangleDev\LaravelSessions\Events\DeviceTrusted;
use UntangleDev\LaravelSessions\Events\SessionLimitReached;
use UntangleDev\LaravelSessions\Events\SessionRevoked;
use UntangleDev\LaravelSessions\Models\DeviceTrust;
use UntangleDev\LaravelSessions\Models\Session;

class SessionManager
{
    public function __construct(private ConnectionResolverInterface $db)
    {
    }

    public function revoke(string $sessionId): void
    {
        $session = Session::query()->where('session_id', $sessionId)->first();
        $userId = $session?->user_id;

        Session::query()->where('session_id', $sessionId)->delete();

        try {
            $handler = app('session')->getHandler();
            if ($handler instanceof SessionHandlerInterface || method_exists($handler, 'destroy')) {
                $handler->destroy($sessionId);
            }
        } catch (\Throwable $e) {
            // no-op
        }

        if ($this->isDatabaseDriver()) {
            $this->db->table($this->driverTable())->where('id', $sessionId)->delete();
        }

        if ($this->isCurrentSession($sessionId)) {
            try {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            } catch (\Throwable $e) {
                // no-op
            }
        }

        event(new SessionRevoked($sessionId, $userId));
    }

    public function revokeAllExcept(Authenticatable $user, bool $current = true): void
    {
        $sessionId = $current ? $this->currentSessionId() : null;

        $query = Session::query()->where('user_id', $user->getAuthIdentifier());

        if ($sessionId) {
            $query->where('session_id', '!=', $sessionId);
        }

        $sessions = $query->get();

        foreach ($sessions as $session) {
            $this->revoke($session->session_id);
        }
    }

    public function revokeAll(Authenticatable $user): void
    {
        $sessions = Session::query()->where('user_id', $user->getAuthIdentifier())->get();

        foreach ($sessions as $session) {
            $this->revoke($session->session_id);
        }
    }

    public function trust(Session $session, CarbonInterface|DateTimeInterface|\DateInterval|int|null $ttl = null): Session
    {
        $trustedUntil = $this->resolveTrustedUntil($ttl);
        $scope = $this->trustScope();

        if ($scope === 'device' && $session->fingerprint && $session->user_id) {
            DeviceTrust::query()->updateOrCreate(
                ['user_id' => $session->user_id, 'fingerprint' => $session->fingerprint],
                ['trusted_until' => $trustedUntil]
            );

            Session::query()
                ->where('user_id', $session->user_id)
                ->where('fingerprint', $session->fingerprint)
                ->update(['trusted_until' => $trustedUntil]);
        } else {
            $session->trusted_until = $trustedUntil;
            $session->save();
        }

        event(new DeviceTrusted($session, $trustedUntil));

        return $session->refresh();
    }

    public function untrust(Session $session): Session
    {
        $scope = $this->trustScope();

        if ($scope === 'device' && $session->fingerprint && $session->user_id) {
            DeviceTrust::query()
                ->where('user_id', $session->user_id)
                ->where('fingerprint', $session->fingerprint)
                ->delete();

            Session::query()
                ->where('user_id', $session->user_id)
                ->where('fingerprint', $session->fingerprint)
                ->update(['trusted_until' => null]);
        } else {
            $session->trusted_until = null;
            $session->save();
        }

        return $session->refresh();
    }

    public function resolveDeviceTrust(Session $session): ?CarbonInterface
    {
        if (!$session->fingerprint || !$session->user_id) {
            return null;
        }

        $record = DeviceTrust::query()
            ->where('user_id', $session->user_id)
            ->where('fingerprint', $session->fingerprint)
            ->first();

        if (!$record || !$record->trusted_until) {
            return null;
        }

        return $record->trusted_until;
    }

    public function enforceLimit(Authenticatable $user, ?string $currentSessionId = null): void
    {
        $max = config('laravel-sessions.sessions.max_active');
        if ($max === null) {
            return;
        }

        $this->db->connection()->transaction(function () use ($user, $max, $currentSessionId): void {
            $sessions = Session::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->orderBy('last_active_at')
                ->lockForUpdate()
                ->get();

            $count = $sessions->count();
            if ($count <= $max) {
                return;
            }

            $eviction = EvictionStrategy::fromConfig(config('laravel-sessions.sessions.eviction', 'oldest'));
            event(new SessionLimitReached($user, $max, $eviction->value));

            if ($eviction === EvictionStrategy::Prevent) {
                if ($currentSessionId) {
                    $this->revoke($currentSessionId);
                }
                return;
            }

            $limit = max(1, $count - $max);

            $evicted = 0;
            foreach ($sessions as $session) {
                if ($currentSessionId && $session->session_id === $currentSessionId) {
                    continue;
                }

                $this->revoke($session->session_id);
                $evicted++;

                if ($evicted >= $limit) {
                    break;
                }
            }
        });
    }

    private function resolveTrustedUntil(CarbonInterface|DateTimeInterface|\DateInterval|int|null $ttl): CarbonInterface
    {
        if ($ttl instanceof CarbonInterface) {
            return $ttl;
        }

        if ($ttl instanceof \DateTimeInterface) {
            return Carbon::instance($ttl);
        }

        if ($ttl instanceof \DateInterval) {
            return Carbon::now()->add($ttl);
        }

        $days = $ttl ?? (int) config('laravel-sessions.trusted_ttl_days', 90);

        return Carbon::now()->addDays((int) $days);
    }

    private function isCurrentSession(string $sessionId): bool
    {
        return $this->currentSessionId() === $sessionId;
    }

    private function currentSessionId(): ?string
    {
        return app(CurrentSessionIdResolver::class)->resolve();
    }

    private function driverTable(): string
    {
        return config('laravel-sessions.tables.driver', 'sessions');
    }

    private function isDatabaseDriver(): bool
    {
        return config('session.driver') === 'database';
    }

    private function trustScope(): string
    {
        return strtolower((string) config('laravel-sessions.trust.scope', 'device'));
    }
}
