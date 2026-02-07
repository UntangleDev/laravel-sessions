<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\DatabaseSessionHandler;
use Symfony\Component\HttpFoundation\Response;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Events\SessionAnomalyDetected;
use UntangleDev\LaravelSessions\Events\SessionInactivityDetected;
use UntangleDev\LaravelSessions\Events\SessionStarted;
use UntangleDev\LaravelSessions\Events\SessionTrackingSkipped;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Support\Fingerprint;
use UntangleDev\LaravelSessions\Support\IpSubnet;

class TrackSessions
{
    public function __construct(private SessionManager $manager, private GeoLocator $locator)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (!$request->hasSession()) {
            $this->maybeEmitSkipped($request, 'no_session');
            return;
        }

        $sessionId = $request->session()->getId();
        if (!$sessionId) {
            $this->maybeEmitSkipped($request, 'no_session_id');
            return;
        }

        if ($this->requiresPersistedSession($request) && !$this->sessionExistsInStore($sessionId)) {
            $this->maybeEmitSkipped($request, 'store_missing');
            return;
        }

        $user = $request->user();
        if (!$user) {
            $this->maybeEmitSkipped($request, 'no_user');
            return;
        }

        $meta = Session::query()->where('session_id', $sessionId)->first();
        $isNew = $meta === null;

        if (!$meta) {
            $meta = new Session();
            $meta->session_id = $sessionId;
            $meta->user_id = $user->getAuthIdentifier();
            $meta->started_at = now();
        }

        $ipMode = strtolower((string) config('laravel-sessions.tracking.ip_mode', 'full'));
        $ip = config('laravel-sessions.tracking.capture_ip', true) ? $request->ip() : null;
        if ($ipMode === 'none') {
            $ip = null;
        } elseif ($ipMode === 'anonymized' && $ip) {
            $ip = IpSubnet::normalize($ip);
        }

        $userAgent = config('laravel-sessions.tracking.capture_user_agent', true) ? $request->userAgent() : null;

        $previousFingerprint = $meta->fingerprint;
        $previousIp = $meta->ip_address;
        $previousUserAgent = $meta->user_agent;
        $previousLastActive = $meta->last_active_at;
        $previousStartedAt = $meta->started_at;

        $meta->ip_address = $ip;
        $meta->user_agent = $userAgent;

        $currentFingerprint = null;
        if (config('laravel-sessions.fingerprint.enabled', true) && $ip && $userAgent) {
            $currentFingerprint = Fingerprint::make($ip, $userAgent);
            $meta->fingerprint = $currentFingerprint;
        }
        $meta->last_active_at = now();

        $scope = strtolower((string) config('laravel-sessions.trust.scope', 'device'));
        if ($scope === 'device' && $meta->fingerprint && $meta->user_id) {
            $trustedUntil = $this->manager->resolveDeviceTrust($meta);
            if ($trustedUntil) {
                $meta->trusted_until = $trustedUntil;
            }
        }

        if ($this->shouldResolveLocation($ipMode, $meta->ip_address) && !$meta->location) {
            $meta->location = $this->locator->locate($meta->ip_address);
        }

        if (!$isNew && $this->shouldDetectInactivity($previousLastActive, $previousStartedAt)) {
            $action = $this->inactivityAction();
            event(new SessionInactivityDetected($meta, $this->idleExceeded($previousLastActive), $this->maxAgeExceeded($previousStartedAt)));

            if ($action === 'revoke') {
                $meta->save();
                $this->manager->revoke($sessionId);
                return;
            }
        }

        if (!$isNew && $this->shouldDetectAnomaly($previousFingerprint, $currentFingerprint, $previousIp, $ip, $previousUserAgent, $userAgent)) {
            $meta->anomaly_detected_at = now();
            $meta->anomaly_count = (int) ($meta->anomaly_count ?? 0) + 1;

            event(new SessionAnomalyDetected($meta, $previousFingerprint, $currentFingerprint));

            if ($this->anomalyAction() === 'revoke') {
                $meta->save();
                $this->manager->revoke($sessionId);
                return;
            }
        }

        $meta->save();

        if ($isNew) {
            event(new SessionStarted($meta));
            $this->manager->enforceLimit($user, $sessionId);
        }
    }

    private function maybeEmitSkipped(Request $request, string $reason): void
    {
        if (!config('laravel-sessions.tracking.emit_skipped', false)) {
            return;
        }

        event(new SessionTrackingSkipped($request, $reason));
    }

    private function requiresPersistedSession(Request $request): bool
    {
        if (!config('laravel-sessions.tracking.require_persisted', false)) {
            return false;
        }

        $handler = $request->session()->getHandler();

        return $handler instanceof DatabaseSessionHandler;
    }

    private function sessionExistsInStore(string $sessionId): bool
    {
        try {
            $table = config('laravel-sessions.tables.driver', 'sessions');
            return app('db')->table($table)->where('id', $sessionId)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function shouldResolveLocation(string $ipMode, ?string $ip): bool
    {
        if (!config('laravel-sessions.geo.resolve_on_track', true)) {
            return false;
        }

        if ($ipMode !== 'full') {
            return false;
        }

        return (bool) $ip;
    }

    private function shouldDetectInactivity(?\Carbon\CarbonInterface $lastActiveAt, ?\Carbon\CarbonInterface $startedAt): bool
    {
        $config = config('laravel-sessions.inactivity', []);
        if (!($config['enabled'] ?? false)) {
            return false;
        }

        $action = $this->inactivityAction();
        if ($action === 'none') {
            return false;
        }

        return $this->idleExceeded($lastActiveAt) || $this->maxAgeExceeded($startedAt);
    }

    private function inactivityAction(): string
    {
        return strtolower((string) config('laravel-sessions.inactivity.action', 'revoke'));
    }

    private function idleExceeded(?\Carbon\CarbonInterface $lastActiveAt): bool
    {
        $maxIdle = config('laravel-sessions.inactivity.max_idle_minutes');
        if ($maxIdle === null) {
            return false;
        }

        if (!$lastActiveAt) {
            return false;
        }

        return $lastActiveAt->lt(now()->subMinutes((int) $maxIdle));
    }

    private function maxAgeExceeded(?\Carbon\CarbonInterface $startedAt): bool
    {
        $maxAge = config('laravel-sessions.inactivity.max_session_hours');
        if ($maxAge === null) {
            return false;
        }

        if (!$startedAt) {
            return false;
        }

        return $startedAt->lt(now()->subHours((int) $maxAge));
    }

    private function anomalyAction(): string
    {
        $action = config('laravel-sessions.tracking.anomaly_action');
        if ($action === null) {
            $action = config('laravel-sessions.tracking.inconsistency_action', 'event');
        }

        return strtolower((string) $action);
    }

    private function shouldDetectAnomaly(
        ?string $previousFingerprint,
        ?string $currentFingerprint,
        ?string $previousIp,
        ?string $currentIp,
        ?string $previousUserAgent,
        ?string $currentUserAgent
    ): bool {
        $detect = config('laravel-sessions.tracking.detect_anomalies');
        if ($detect === null) {
            $detect = config('laravel-sessions.tracking.detect_inconsistencies', true);
        }

        if (!$detect) {
            return false;
        }

        $action = $this->anomalyAction();
        if ($action === 'none') {
            return false;
        }

        if ($previousFingerprint && $currentFingerprint) {
            return $previousFingerprint !== $currentFingerprint;
        }

        if ($previousIp && $currentIp && $previousIp !== $currentIp) {
            return true;
        }

        if ($previousUserAgent && $currentUserAgent && $previousUserAgent !== $currentUserAgent) {
            return true;
        }

        return false;
    }
}
