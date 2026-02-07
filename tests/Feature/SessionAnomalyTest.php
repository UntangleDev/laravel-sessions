<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use UntangleDev\LaravelSessions\Contracts\GeoLocator;
use UntangleDev\LaravelSessions\Events\SessionAnomalyDetected;
use UntangleDev\LaravelSessions\Http\Middleware\TrackSessions;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Support\Fingerprint;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class SessionAnomalyTest extends TestCase
{
    public function test_it_flags_anomaly_and_emits_event(): void
    {
        Event::fake([SessionAnomalyDetected::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'anomaly@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('anomaly-1');
        $session->start();
        $sessionId = $session->getId();

        $originalFingerprint = Fingerprint::make('10.0.0.5', 'Agent A');

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Agent A',
            'fingerprint' => $originalFingerprint,
        ]);

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.6',
            'HTTP_USER_AGENT' => 'Agent B',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNotNull($sessionModel->anomaly_detected_at);
        $this->assertSame(1, $sessionModel->anomaly_count);
        $this->assertTrue($sessionModel->isAnomalous());

        Event::assertDispatched(SessionAnomalyDetected::class);
    }

    public function test_it_can_disable_anomaly_detection(): void
    {
        config()->set('laravel-sessions.tracking.detect_anomalies', false);

        Event::fake([SessionAnomalyDetected::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'anomaly2@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('anomaly-2');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Agent A',
            'fingerprint' => Fingerprint::make('10.0.0.5', 'Agent A'),
        ]);

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.6',
            'HTTP_USER_AGENT' => 'Agent B',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $sessionModel = Session::query()->where('session_id', $sessionId)->first();
        $this->assertNull($sessionModel->anomaly_detected_at);
        $this->assertSame(0, (int) $sessionModel->anomaly_count);
        $this->assertFalse($sessionModel->isAnomalous());

        Event::assertNotDispatched(SessionAnomalyDetected::class);
    }

    public function test_it_can_revoke_on_anomaly(): void
    {
        config()->set('laravel-sessions.tracking.anomaly_action', 'revoke');

        Event::fake([SessionAnomalyDetected::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'anomaly3@example.com',
            'password' => 'secret',
        ]);

        $session = $this->app['session']->driver();
        $session->setId('anomaly-3');
        $session->start();
        $sessionId = $session->getId();

        Session::query()->create([
            'session_id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Agent A',
            'fingerprint' => Fingerprint::make('10.0.0.5', 'Agent A'),
        ]);

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.6',
            'HTTP_USER_AGENT' => 'Agent B',
        ]);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $middleware = new TrackSessions($this->app->make(SessionManager::class), $this->app->make(GeoLocator::class));
        $middleware->handle($request, fn () => response('ok'));
        $middleware->terminate($request, response('ok'));

        $this->assertDatabaseMissing('session_metadata', ['session_id' => $sessionId]);

        Event::assertDispatched(SessionAnomalyDetected::class);
    }
}
