<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use UntangleDev\LaravelSessions\Models\Session;

trait HasSessions
{
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class, 'user_id');
    }

    public function currentSession(): ?Session
    {
        try {
            $sessionId = app('session')->getId();
        } catch (\Throwable $e) {
            return null;
        }

        return $this->sessions()->where('session_id', $sessionId)->first();
    }
}
