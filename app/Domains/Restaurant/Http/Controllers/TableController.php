<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Actions\CreateTableAction;
use App\Domains\Restaurant\Actions\DeactivateTableAction;
use App\Domains\Restaurant\Actions\RegenerateTableQrAction;
use App\Domains\Restaurant\Http\Requests\StoreTableRequest;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class TableController extends Controller
{
    public function __construct(
        private TableRepositoryInterface $tables,
        private CreateTableAction $createTable,
        private RegenerateTableQrAction $regenerateQr,
        private DeactivateTableAction $deactivateTable,
    ) {
    }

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
        $this->authorize('create', DiningTable::class);

        return view('admin.tables.create', ['branch' => $branch]);
    }

    public function store(StoreTableRequest $request, Branch $branch)
    {
        $table = $this->createTable->create($request->validated(), $branch);

        return redirect()
            ->route('admin.tables.index', $branch)
            ->with('status', __('Table :number created successfully.', ['number' => $table->table_number]));
    }

    public function regenerateQr(DiningTable $table)
    {
        $this->authorize('regenerate', $table);

        $this->regenerateQr->regenerate($table);

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('QR code regenerated for table :number.', ['number' => $table->table_number]));
    }

    public function deactivate(DiningTable $table)
    {
        $this->authorize('delete', $table);

        $this->deactivateTable->deactivate($table);

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('Table :number deactivated.', ['number' => $table->table_number]));
    }

    public function qr(DiningTable $table)
    {
        $this->authorize('view', $table);

        abort_unless($table->qr_image_path, 404);

        return Storage::disk('public')->response($table->qr_image_path, 'qr.png', [
            'Content-Type' => 'image/png',
        ]);
    }
}