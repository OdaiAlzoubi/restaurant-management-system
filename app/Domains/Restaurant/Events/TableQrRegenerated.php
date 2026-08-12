<?php

namespace App\Domains\Restaurant\Events;

use App\Domains\Restaurant\Models\DiningTable;
use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class TableQrRegenerated
{
    use Dispatchable;

    public function __construct(
        public readonly DiningTable $table,
        public readonly ?User $actor = null,
        public readonly ?string $previousTokenHash = null,
    ) {}
}
