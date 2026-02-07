<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceTrust extends Model
{
    protected $guarded = [];

    protected $casts = [
        'trusted_until' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('laravel-sessions.tables.device_trusts', 'session_device_trusts');
    }
}
