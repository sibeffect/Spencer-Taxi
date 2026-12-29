<?php

namespace Sibeffect\SpencerTaxi\Tests\Fixtures;

use Filament\Models\Contracts\FilamentUser;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Sibeffect\SpencerAdmin\Concerns\HasAdminAccess;

class User extends Authenticatable implements FilamentUser
{
    use HasAdminAccess;

    protected $table = 'users';
}
