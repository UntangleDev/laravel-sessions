<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Console;

use Illuminate\Console\Command;
use UntangleDev\LaravelSessions\Models\Session;

class RevokeSessionCommand extends Command
{
    protected $signature = 'sessions:revoke {session_id : The session id to revoke}';
    protected $description = 'Revoke a single session by id.';

    public function handle(): int
    {
        $sessionId = (string) $this->argument('session_id');

        Session::revoke($sessionId);

        $this->info("Session {$sessionId} revoked.");

        return self::SUCCESS;
    }
}
