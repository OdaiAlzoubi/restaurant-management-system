<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Actions\CreateBranchAction;
use App\Domains\Restaurant\Actions\UpdateBranchAction;
use App\Domains\Restaurant\Actions\UpdateBranchStatusAction;
use App\Domains\Restaurant\Http\Requests\StoreBranchRequest;
use App\Domains\Restaurant\Http\Requests\UpdateBranchRequest;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Repositories\BranchRepositoryInterface;
use App\Http\Controllers\Controller;

class BranchController extends Controller
{
    public function __construct(
        private BranchRepositoryInterface $branches,
        private CreateBranchAction $createBranch,
        private UpdateBranchAction $updateBranch,
        private UpdateBranchStatusAction $updateBranchStatus,
    ) {}

    public function index()
    {
        $this->authorize('viewAny', Branch::class);

        return view('admin.branches.index', [
            'restaurant' => $this->operativeRestaurant(),
            'branches' => $this->branches->paginatedForRestaurant($this->operativeRestaurant()?->id ?? 0, 20),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Branch::class);

        return view('admin.branches.create');
    }

    public function store(StoreBranchRequest $request)
    {
        $this->authorize('create', Branch::class);

        $branch = $this->createBranch->create($request->validated(), $this->operativeRestaurant());

        return redirect()
            ->route('admin.branches.index')
            ->with('status', __('Branch :name created successfully.', ['name' => $branch->name]));
    }

    public function edit(Branch $branch)
    {
        $this->authorize('update', $branch);

        return view('admin.branches.edit', ['branch' => $branch]);
    }

    public function update(UpdateBranchRequest $request, Branch $branch)
    {
        $this->authorize('update', $branch);

        $this->updateBranch->update($request->validated(), $branch);

        return redirect()
            ->route('admin.branches.index')
            ->with('status', __('Branch :name updated successfully.', ['name' => $branch->fresh()->name]));
    }

    public function activate(Branch $branch)
    {
        $this->authorize('updateStatus', $branch);

        $this->updateBranchStatus->run($branch, true);

        return redirect()
            ->back()
            ->with('status', __('Branch :name activated.', ['name' => $branch->name]));
    }

    public function deactivate(Branch $branch)
    {
        $this->authorize('updateStatus', $branch);

        $this->updateBranchStatus->run($branch, false);

        return redirect()
            ->back()
            ->with('status', __('Branch :name deactivated.', ['name' => $branch->name]));
    }

    private function operativeRestaurant(): ?Restaurant
    {
        return Restaurant::query()->orderBy('id')->first();
    }
}
