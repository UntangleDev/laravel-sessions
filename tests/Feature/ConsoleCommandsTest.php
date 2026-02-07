<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Feature;

use Illuminate\Support\Carbon;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Tests\Fixtures\User;
use UntangleDev\LaravelSessions\Tests\TestCase;

class ConsoleCommandsTest extends TestCase
{
    public function test_revoke_command_removes_session(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'cmd1@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'cmd-1',
            'user_id' => $user->id,
        ]);

        $this->artisan('sessions:revoke', ['session_id' => 'cmd-1'])->assertSuccessful();

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'cmd-1']);
    }

    public function test_revoke_user_command_removes_all_sessions(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'cmd2@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'cmd-2a',
            'user_id' => $user->id,
        ]);
        Session::query()->create([
            'session_id' => 'cmd-2b',
            'user_id' => $user->id,
        ]);

        $this->artisan('sessions:revoke-user', ['user_id' => $user->id])->assertSuccessful();

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'cmd-2a']);
        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'cmd-2b']);
    }

    public function test_prune_command_removes_stale_sessions(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-02-01 00:00:00'));

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'cmd3@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'cmd-3-old',
            'user_id' => $user->id,
            'last_active_at' => Carbon::now()->subDays(40),
        ]);
        Session::query()->create([
            'session_id' => 'cmd-3-new',
            'user_id' => $user->id,
            'last_active_at' => Carbon::now()->subDays(5),
        ]);

        $this->artisan('sessions:prune', ['--days' => 30])->assertSuccessful();

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'cmd-3-old']);
        $this->assertDatabaseHas('session_metadata', ['session_id' => 'cmd-3-new']);

        Carbon::setTestNow();
    }

    public function test_list_command_outputs_sessions(): void
    {
        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'cmd4@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'cmd-4',
            'user_id' => $user->id,
        ]);

        $this->artisan('sessions:list', ['user_id' => $user->id])
            ->expectsOutputToContain('cmd-4')
            ->assertSuccessful();
    }

    public function test_prune_command_removes_orphans(): void
    {
        config()->set('session.driver', 'database');
        config()->set('session.connection', 'testing');
        config()->set('session.table', 'sessions');

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'cmd5@example.com',
            'password' => 'secret',
        ]);

        Session::query()->create([
            'session_id' => 'orphan',
            'user_id' => $user->id,
        ]);

        $this->artisan('sessions:prune', ['--days' => 0, '--orphans' => true])->assertSuccessful();

        $this->assertDatabaseMissing('session_metadata', ['session_id' => 'orphan']);
    }
}
