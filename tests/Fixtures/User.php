<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use UntangleDev\LaravelSessions\Concerns\HasSessions;

class User extends Authenticatable
{
    use HasSessions;

    protected $guarded = [];
    public $timestamps = false;
}
