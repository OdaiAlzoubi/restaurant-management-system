<?php

namespace App\Domains\Auth\Events;

use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class UserStatusChanged
{
    use Dispatchable;

    public function __construct(
        public User $user,
        public bool $isActive,
        public ?User $actor = null,
    ) {}
}
