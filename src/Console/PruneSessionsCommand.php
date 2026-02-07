<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use UntangleDev\LaravelSessions\Models\Session;
use UntangleDev\LaravelSessions\Services\SessionManager;

class PruneSessionsCommand extends Command
{
    protected $signature = 'sessions:prune {--days= : Prune sessions inactive for N days} {--revoke : Revoke driver sessions too} {--orphans : Remove metadata without driver session rows (database driver only)}';
    protected $description = 'Prune stale session metadata records.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('laravel-sessions.prune.days', 90));
        $revoke = (bool) ($this->option('revoke') ?? config('laravel-sessions.prune.revoke', false));
        $orphans = (bool) ($this->option('orphans') ?? config('laravel-sessions.prune.orphans', false));

        if ($days <= 0 && !$orphans) {
            $this->error('Days must be a positive integer.');
            return self::FAILURE;
        }

        $pruned = 0;

        if ($days > 0) {
            $cutoff = Carbon::now()->subDays($days);

            $query = Session::query()
                ->whereRaw('coalesce(last_active_at, started_at, created_at) < ?', [$cutoff]);

            $sessions = $query->get(['session_id']);
            $count = $sessions->count();

            if ($count > 0) {
                if ($revoke) {
                    $manager = app(SessionManager::class);
                    foreach ($sessions as $session) {
                        $manager->revoke($session->session_id);
                    }
                } else {
                    Session::query()
                        ->whereIn('session_id', $sessions->pluck('session_id'))
                        ->delete();
                }

                $pruned = $count;
            }
        }

        $orphansRemoved = 0;
        if ($orphans) {
            $orphansRemoved = $this->removeOrphans();
        }

        if ($pruned === 0 && $orphansRemoved === 0) {
            $this->info('No sessions to prune.');
            return self::SUCCESS;
        }

        if ($pruned > 0) {
            $this->info("Pruned {$pruned} session(s) inactive for {$days} days.");
        }

        if ($orphansRemoved > 0) {
            $this->info("Removed {$orphansRemoved} orphaned session(s).");
        }

        return self::SUCCESS;
    }

    private function removeOrphans(): int
    {
        if (config('session.driver') !== 'database') {
            $this->warn('Orphan cleanup only supported for the database session driver.');
            return 0;
        }

        $table = config('laravel-sessions.tables.driver', 'sessions');

        try {
            $query = Session::query()
                ->whereNotIn('session_id', function ($query) use ($table) {
                    $query->select('id')->from($table);
                });

            $count = $query->count();

            if ($count > 0) {
                $query->delete();
            }

            return $count;
        } catch (\Throwable $e) {
            $this->warn('Unable to check session driver table for orphans.');
            return 0;
        }
    }
}
