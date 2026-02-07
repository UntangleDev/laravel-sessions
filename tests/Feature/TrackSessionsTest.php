<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Events\SessionTrackingSkipped;
use UntangleDev\LaravelSessions\Http\Middleware\TrackSessions;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class TrackSessionsTest extends TestCase
{
    public function test_it_creates_metadata_on_terminate(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'track@example.com',
            'password' => 'secret',
        ]);

        $this->app->bind(GeoLocator::class, fn () => new class implements GeoLocator {
            public function locate(string $ip): ?string
            {
                return 'London, GB';
            }
        });

        $session = $this->app['session']->driver();
        $session->setId('track-1');
        $session->start();
        $sessionId = $session->getId();

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseHas('session_metadata', [
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'location' => 'London, GB',
        ]);
    }

    public function test_it_updates_last_active_on_existing_session(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'track2@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('track-2');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'last_active_at' => now()->subHour(),
        ]);

        $request = Request::create('/', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNotNull($sessionModel->last_active_at);
        $this->assertTrue($sessionModel->last_active_at->greaterThan(now()->subMinute()));
    }

    public function test_it_emits_skipped_event_when_no_session(): void
    {
        config()->set('laravel-sessions.tracking.emit_skipped', true);
        Event::fake([SessionTrackingSkipped::class]);

        $request = Request::create('/', 'GET');

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->terminate($request, response('ok'));

        Event::assertDispatched(SessionTrackingSkipped::class, function ($event) {
            return $event->reason === 'no_session';
        });
    }

    public function test_it_respects_fingerprint_toggle(): void
    {
        config()->set('laravel-sessions.fingerprint.enabled', false);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'track3@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('track-3');
        $session->start();
        $sessionId = $session->getId();

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNull($sessionModel->fingerprint);
    }

    public function test_require_persisted_skips_when_store_missing(): void
    {
        config()->set('laravel-sessions.tracking.require_persisted', true);
        config()->set('laravel-sessions.tracking.emit_skipped', true);
        config()->set('session.driver', 'database');
        config()->set('session.connection', 'testing');
        config()->set('session.table', 'sessions');

        Event::fake([SessionTrackingSkipped::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'persist@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('persist-1');
        $session->start();
        $sessionId = $session->getId();

        $request = Request::create('/', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseMissing('session_metadata', ['session_id' => $sessionId]);

        Event::assertDispatched(SessionTrackingSkipped::class, function ($event) {
            return $event->reason === 'store_missing';
        });
    }

    public function test_ip_mode_none_skips_ip_and_location(): void
    {
        config()->set('laravel-sessions.tracking.ip_mode', 'none');

        $this->app->bind(GeoLocator::class, fn () => new class implements GeoLocator {
            public function locate(string $ip): ?string
            {
                return 'Paris, FR';
            }
        });

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'ipnone@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('ip-none');
        $session->start();
        $sessionId = $session->getId();

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.9',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNull($sessionModel->ip_address);
        $this->assertNull($sessionModel->location);
    }

    public function test_capture_user_agent_can_be_disabled(): void
    {
        config()->set('laravel-sessions.tracking.capture_user_agent', false);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'uaoff@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('ua-off');
        $session->start();
        $sessionId = $session->getId();

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.10',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNull($sessionModel->user_agent);
    }
}
