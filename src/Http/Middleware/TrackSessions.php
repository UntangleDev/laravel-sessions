<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\DatabaseSessionHandler;
use Symfony\Component\HttpFoundation\Response;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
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

        $meta->ip_address = $ip;
        $meta->user_agent = $userAgent;

        if (config('laravel-sessions.fingerprint.enabled', true) && $ip && $userAgent) {
            $meta->fingerprint = Fingerprint::make($ip, $userAgent);
        }
        $meta->last_active_at = now();

        if ($this->shouldResolveLocation($ipMode, $meta->ip_address) && !$meta->location) {
            $meta->location = $this->locator->locate($meta->ip_address);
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
}
