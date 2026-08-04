<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;

class DeactivateTableAction
{
    public function __construct(private TableRepositoryInterface $tables)
    {
    }

    public function deactivate(DiningTable $table): void
    {
        $this->tables->update($table, ['status' => 'inactive']);
    }
}