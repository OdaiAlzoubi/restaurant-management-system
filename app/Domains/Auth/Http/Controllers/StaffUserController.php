<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\AssignRoleAction;
use App\Domains\Auth\Actions\DeactivateUserAction;
use App\Domains\Auth\Actions\RegisterStaffAction;
use App\Domains\Auth\Http\Requests\DeactivateUserRequest;
use App\Domains\Auth\Http\Requests\StoreStaffRequest;
use App\Domains\Auth\Http\Requests\UpdateStaffRoleRequest;
use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Domains\Auth\Support\RoleHierarchy;
use App\Shared\Models\User;
use App\Http\Controllers\Controller;

class StaffUserController extends Controller
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RegisterStaffAction $registerStaff,
        private AssignRoleAction $assignRole,
        private DeactivateUserAction $deactivateUser,
    ) {
    }

    public function index()
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => $this->users->paginatedActive(20),
        ]);
    }

    public function create()
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => RoleHierarchy::labels(),
        ]);
    }

    public function store(StoreStaffRequest $request)
    {
        $user = $this->registerStaff->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('User :name created successfully.', ['name' => $user->name]));
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => RoleHierarchy::labels(),
        ]);
    }

    public function updateRole(UpdateStaffRoleRequest $request, User $user)
    {
        $this->assignRole->assign($user, $request->input('role'), $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('Role updated for :name.', ['name' => $user->name]));
    }

    public function deactivate(DeactivateUserRequest $request, User $user)
    {
        $this->deactivateUser->deactivate($user, $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('User :name deactivated.', ['name' => $user->name]));
    }
}