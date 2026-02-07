<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;

class RevokeUserSessionsCommand extends Command
{
    protected $signature = 'sessions:revoke-user {user_id : The user id to revoke sessions for}';
    protected $description = 'Revoke all sessions for a user.';

    public function handle(): int
    {
        $userId = $this->argument('user_id');
        $modelClass = config('auth.providers.users.model', '\\App\\Models\\User');

        /** @var Model $model */
        $model = (new $modelClass());
        $user = $model->newQuery()->find($userId);

        if (!$user) {
            $this->error("User {$userId} not found.");
            return self::FAILURE;
        }

        $count = Session::query()->where('user_id', $user->getAuthIdentifier())->count();
        app(SessionManager::class)->revokeAll($user);

        $this->info("Revoked {$count} session(s) for user {$userId}.");

        return self::SUCCESS;
    }
}
