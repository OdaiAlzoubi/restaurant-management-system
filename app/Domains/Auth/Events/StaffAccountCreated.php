<?php

namespace App\Domains\Auth\Events;

use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class StaffAccountCreated
{
    use Dispatchable;

    public function __construct(
        public User $user,
        public ?User $actor = null,
    ) {}
}
