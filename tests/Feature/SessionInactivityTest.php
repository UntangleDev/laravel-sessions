<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Events\SessionInactivityDetected;
use UntangleDev\LaravelSessions\Http\Middleware\TrackSessions;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class SessionInactivityTest extends TestCase
{
    public function test_idle_inactivity_revokes_session(): void
    {
        config()->set('laravel-sessions.inactivity.enabled', true);
        config()->set('laravel-sessions.inactivity.max_idle_minutes', 30);
        config()->set('laravel-sessions.inactivity.action', 'revoke');

        Carbon::setTestNow(Carbon::parse('2024-01-01 12:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'idle@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('idle-1');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'last_active_at' => Carbon::now()->subMinutes(31),
            'started_at' => Carbon::now()->subHours(1),
        ]);

        $request = Request::create('/', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseMissing('session_metadata', ['session_id' => $sessionId]);

        Carbon::setTestNow();
    }

    public function test_inactivity_event_does_not_revoke_when_action_event(): void
    {
        config()->set('laravel-sessions.inactivity.enabled', true);
        config()->set('laravel-sessions.inactivity.max_idle_minutes', 10);
        config()->set('laravel-sessions.inactivity.action', 'event');

        Event::fake([SessionInactivityDetected::class]);

        Carbon::setTestNow(Carbon::parse('2024-01-01 12:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'idle2@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('idle-2');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'last_active_at' => Carbon::now()->subMinutes(11),
            'started_at' => Carbon::now()->subHours(1),
        ]);

        $request = Request::create('/', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseHas('session_metadata', ['session_id' => $sessionId]);
        Event::assertDispatched(SessionInactivityDetected::class);

        Carbon::setTestNow();
    }

    public function test_max_session_age_revokes_session(): void
    {
        config()->set('laravel-sessions.inactivity.enabled', true);
        config()->set('laravel-sessions.inactivity.max_session_hours', 2);
        config()->set('laravel-sessions.inactivity.action', 'revoke');

        Carbon::setTestNow(Carbon::parse('2024-01-01 12:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'age@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('age-1');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'last_active_at' => Carbon::now()->subMinutes(5),
            'started_at' => Carbon::now()->subHours(3),
        ]);

        $request = Request::create('/', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseMissing('session_metadata', ['session_id' => $sessionId]);

        Carbon::setTestNow();
    }
}
