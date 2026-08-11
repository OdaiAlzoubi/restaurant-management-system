<?php

namespace App\Domains\Auth\Events;

use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class UserRoleChanged
{
    use Dispatchable;

    public function __construct(
        public User $user,
        public ?string $oldRole,
        public ?string $newRole,
        public ?User $actor = null,
    ) {}
}
