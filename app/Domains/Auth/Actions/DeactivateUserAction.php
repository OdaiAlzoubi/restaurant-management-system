<?php

namespace App\Domains\Auth\Actions;

use App\Shared\Models\User;

class DeactivateUserAction
{
    public function __construct(private UpdateUserStatusAction $updateStatus) {}

    public function deactivate(User $target, User $actor): void
    {
        $this->updateStatus->update($target, false, $actor);
    }
}
