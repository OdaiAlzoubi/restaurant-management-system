<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Actions\CreateTableAction;
use App\Domains\Restaurant\Actions\UpdateTableAction;
use App\Domains\Restaurant\Actions\UpdateTableStatusAction;
use App\Domains\Restaurant\Http\Requests\StoreTableRequest;
use App\Domains\Restaurant\Http\Requests\UpdateTableRequest;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;
use App\Http\Controllers\Controller;

class TableController extends Controller
{
    public function __construct(
        private TableRepositoryInterface $tables,
        private CreateTableAction $createTable,
        private UpdateTableAction $updateTable,
        private UpdateTableStatusAction $updateTableStatus,
    ) {}

    public function index(Branch $branch)
    {
        $this->authorize('viewAny', DiningTable::class);

        return view('admin.tables.index', [
            'branch' => $branch,
            'tables' => $this->tables->paginatedForBranch($branch->id, 20),
        ]);
    }

    public function create(Branch $branch)
    {
        $this->authorize('create', [DiningTable::class, $branch]);

        return view('admin.tables.create', ['branch' => $branch]);
    }

    public function store(StoreTableRequest $request, Branch $branch)
    {
        $this->authorize('create', [DiningTable::class, $branch]);

        $table = $this->createTable->create($request->validated(), $branch);

        return redirect()
            ->route('admin.tables.index', $branch)
            ->with('status', __('Table :number created successfully.', ['number' => $table->table_number]));
    }

    public function edit(DiningTable $table)
    {
        $this->authorize('update', $table);

        return view('admin.tables.edit', [
            'table' => $table,
            'branch' => $table->branch,
        ]);
    }

    public function update(UpdateTableRequest $request, DiningTable $table)
    {
        $this->authorize('update', $table);

        $this->updateTable->update($request->validated(), $table);

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('Table :number updated successfully.', ['number' => $table->table_number]));
    }

    public function activate(DiningTable $table)
    {
        $this->authorize('updateStatus', $table);

        $this->updateTableStatus->run($table, 'available');

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('Table :number activated.', ['number' => $table->table_number]));
    }

    public function deactivate(DiningTable $table)
    {
        $this->authorize('updateStatus', $table);

        $this->updateTableStatus->run($table, 'inactive');

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('Table :number deactivated.', ['number' => $table->table_number]));
    }
}
