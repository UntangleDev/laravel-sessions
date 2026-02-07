<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use UntangleDev\LaravelSessions\Contracts\CurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Enums\EvictionStrategy;
use UntangleDev\LaravelSessions\Events\SessionLimitReached;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;
use UntangleDev\LaravelSessions\Tests\Fixtures\FakeCurrentSessionIdResolver;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class SessionManagerTest extends TestCase
{
    public function test_revoke_removes_metadata_and_driver_record(): void
    {
        config()->set('session.driver', 'database');

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'abc',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
        ]);

        
        app('db')->table('sessions')->insert([
            'id' => 'abc',
            'payload' => '',
            'last_activity' => time(),
        ]);

        app(SessionManager::class)->revoke('abc');

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'abc']);
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
    }

    public function test_trust_and_untrust_updates_fields(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-01-01 00:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'trust@example.com',
            'password' => 'secret',
        ]);

        $session = Session::query()->create([
            'session_id' => 'trust-1',
            'user_id' => $user->id,
        ]);

        app(SessionManager::class)->trust($session, 30);

        $session->refresh();
        $this->assertTrue($session->isTrusted());
        $this->assertSame('2024-01-31 00:00:00', $session->trusted_until->toDateTimeString());

        app(SessionManager::class)->untrust($session);

        $session->refresh();
        $this->assertFalse($session->isTrusted());
        $this->assertNull($session->trusted_until);

        Carbon::setTestNow();
    }

    public function test_enforce_limit_evictions_oldest_sessions(): void
    {
        config()->set('laravel-sessions.sessions.max_active', 2);
        config()->set('laravel-sessions.sessions.eviction', 'oldest');

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'limit@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'old',
            'user_id' => $user->id,
            'last_active_at' => Carbon::parse('2024-01-01 10:00:00'),
        ]);
        Session::query()->create([
            'session_id' => 'mid',
            'user_id' => $user->id,
            'last_active_at' => Carbon::parse('2024-01-01 11:00:00'),
        ]);
        Session::query()->create([
            'session_id' => 'new',
            'user_id' => $user->id,
            'last_active_at' => Carbon::parse('2024-01-01 12:00:00'),
        ]);

        app(SessionManager::class)->enforceLimit($user, 'new');

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'old']);
        $this->assertDatabaseHas('session_metadata', ['session_id' => 'mid']);
        $this->assertDatabaseHas('session_metadata', ['session_id' => 'new']);
    }

    public function test_enforce_limit_prevent_revokes_current(): void
    {
        config()->set('laravel-sessions.sessions.max_active', 1);
        config()->set('laravel-sessions.sessions.eviction', 'prevent');

        Event::fake([SessionLimitReached::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'prevent@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'existing',
            'user_id' => $user->id,
            'last_active_at' => Carbon::parse('2024-01-01 10:00:00'),
        ]);
        Session::query()->create([
            'session_id' => 'current',
            'user_id' => $user->id,
            'last_active_at' => Carbon::parse('2024-01-01 11:00:00'),
        ]);

        app(SessionManager::class)->enforceLimit($user, 'current');

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'current']);
        $this->assertDatabaseHas('session_metadata', ['session_id' => 'existing']);

        Event::assertDispatched(SessionLimitReached::class);
    }

    public function test_revoke_all_except_current_helper(): void
    {
        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = 'keep';

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'revoke@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'keep',
            'user_id' => $user->id,
        ]);
        Session::query()->create([
            'session_id' => 'remove',
            'user_id' => $user->id,
        ]);

        Session::revokeAllExceptCurrent($user);

        $this->assertDatabaseHas('session_metadata', ['session_id' => 'keep']);
        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'remove']);
    }

    public function test_revoke_all_except_with_current_false_removes_all(): void
    {
        $this->app->singleton(CurrentSessionIdResolver::class, fn () => new FakeCurrentSessionIdResolver());
        FakeCurrentSessionIdResolver::$id = 'keep';

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'revoke2@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'keep',
            'user_id' => $user->id,
        ]);
        Session::query()->create([
            'session_id' => 'remove',
            'user_id' => $user->id,
        ]);

        Session::revokeAllExcept($user, current: false);

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'keep']);
        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'remove']);
    }

    public function test_eviction_accepts_enum_instance(): void
    {
        config()->set('laravel-sessions.sessions.max_active', 1);
        config()->set('laravel-sessions.sessions.eviction', EvictionStrategy::Prevent);

        Event::fake([SessionLimitReached::class]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'enum@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'existing',
            'user_id' => $user->id,
        ]);
        Session::query()->create([
            'session_id' => 'current',
            'user_id' => $user->id,
        ]);

        app(SessionManager::class)->enforceLimit($user, 'current');

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'current']);
        $this->assertDatabaseHas('session_metadata', ['session_id' => 'existing']);
    }
}
