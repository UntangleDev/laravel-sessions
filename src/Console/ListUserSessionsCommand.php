<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use UntangleDev\LaravelSessions\Models\Session;

class ListUserSessionsCommand extends Command
{
    protected $signature = 'sessions:list {user_id : The user id to list sessions for} {--current : Show only current session} {--trusted : Show only trusted sessions}';
    protected $description = 'List sessions for a user.';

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

        $query = Session::query()->where('user_id', $user->getAuthIdentifier());

        if ((bool) $this->option('trusted')) {
            $query->whereNotNull('trusted_until')->where('trusted_until', '>', now());
        }

        $sessions = $query->orderByDesc('last_active_at')->get();

        if ($sessions->isEmpty()) {
            $this->info('No sessions found.');
            return self::SUCCESS;
        }

        if ((bool) $this->option('current')) {
            $sessions = $sessions->filter(fn (Session $session) => $session->isCurrent());
        }

        if ($sessions->isEmpty()) {
            $this->info('No sessions match the filters.');
            return self::SUCCESS;
        }

        $this->table(
            ['session_id', 'device', 'location', 'last_active_at', 'trusted'],
            $sessions->map(fn (Session $session) => [
                $session->session_id,
                $session->device,
                $session->location,
                optional($session->last_active_at)->toDateTimeString(),
                $session->isTrusted() ? 'yes' : 'no',
            ])->all()
        );

        return self::SUCCESS;
    }
}
