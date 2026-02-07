<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Models;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use UntangleDev\LaravelSessions\Collections\SessionCollection;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Models\DeviceTrust;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Support\UserAgentParser;

class Session extends Model
{
    protected $guarded = [];

    protected $casts = [
        'last_active_at' => 'datetime',
        'started_at' => 'datetime',
        'trusted_until' => 'datetime',
        'anomaly_detected_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('laravel-sessions.tables.metadata', 'session_metadata');
    }

    public function newCollection(array $models = []): EloquentCollection
    {
        return new SessionCollection($models);
    }

    public function user(): BelongsTo
    {
        $userModel = config('auth.providers.users.model', '\\\\App\\\\Models\\\\User');

        return $this->belongsTo($userModel, 'user_id');
    }

    public function getDeviceAttribute(): string
    {
        return app(UserAgentParser::class)->parse($this->user_agent);
    }

    public function getLocationAttribute(?string $value): ?string
    {
        return $value;
    }

    public function resolveLocation(): ?string
    {
        if ($this->location) {
            return $this->location;
        }

        $ip = $this->ip_address;
        if (!$ip) {
            return null;
        }

        $locator = app(GeoLocator::class);
        $location = $locator->locate($ip);

        if ($location) {
            $this->location = $location;
            $this->save();
        }

        return $location;
    }

    public function isCurrent(): bool
    {
        $sessionId = app(CurrentSessionIdResolver::class)->resolve();
        if (!$sessionId) {
            return false;
        }

        return $this->session_id === $sessionId;
    }

    public function isTrusted(): bool
    {
        $scope = strtolower((string) config('laravel-sessions.trust.scope', 'device'));

        if ($scope === 'device' && $this->fingerprint && $this->user_id) {
            $record = DeviceTrust::query()
                ->where('user_id', $this->user_id)
                ->where('fingerprint', $this->fingerprint)
                ->first();

            if ($record?->trusted_until) {
                return $record->trusted_until->isFuture();
            }
        }

        if (!$this->trusted_until) {
            return false;
        }

        return $this->trusted_until->isFuture();
    }

    public function isAnomalous(): bool
    {
        if ($this->anomaly_detected_at) {
            return true;
        }

        return (int) ($this->anomaly_count ?? 0) > 0;
    }

    public static function revoke(string $sessionId): void
    {
        app(SessionManager::class)->revoke($sessionId);
    }

    public static function revokeAllExcept($user, bool $current = true): void
    {
        app(SessionManager::class)->revokeAllExcept($user, $current);
    }

    public static function revokeAllExceptCurrent($user): void
    {
        app(SessionManager::class)->revokeAllExcept($user, true);
    }

    public static function revokeAll($user): void
    {
        app(SessionManager::class)->revokeAll($user);
    }

    public static function trust(Session $session, CarbonInterface|DateTimeInterface|\DateInterval|int|null $ttl = null): Session
    {
        return app(SessionManager::class)->trust($session, $ttl);
    }

    public static function untrust(Session $session): Session
    {
        return app(SessionManager::class)->untrust($session);
    }
}
