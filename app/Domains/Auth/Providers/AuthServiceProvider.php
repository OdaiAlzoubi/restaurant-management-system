<?php

namespace App\Domains\Auth\Providers;

use App\Domains\Auth\Actions\AssignRoleAction;
use App\Domains\Auth\Events\StaffAccountCreated;
use App\Domains\Auth\Events\UserRoleChanged;
use App\Domains\Auth\Events\UserStatusChanged;
use App\Domains\Auth\Http\Responses\RoleAwareLoginResponse;
use App\Domains\Auth\Http\Responses\RoleAwarePasswordConfirmedResponse;
use App\Domains\Auth\Http\Responses\RoleAwarePasswordResetResponse;
use App\Domains\Auth\Http\Responses\RoleAwareTwoFactorLoginResponse;
use App\Domains\Auth\Listeners\LogStaffAuditListener;
use App\Domains\Auth\Listeners\LogUserRoleAuditListener;
use App\Domains\Auth\Listeners\LogUserStatusAuditListener;
use App\Domains\Auth\Listeners\SetLastLoginAtListener;
use App\Domains\Auth\Policies\UserPolicy;
use App\Domains\Auth\Repositories\EloquentUserRepository;
use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Shared\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AssignRoleAction::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers()->uncompromised());

        Event::listen(Login::class, SetLastLoginAtListener::class);
        Event::listen(StaffAccountCreated::class, LogStaffAuditListener::class);
        Event::listen(UserRoleChanged::class, LogUserRoleAuditListener::class);
        Event::listen(UserStatusChanged::class, LogUserStatusAuditListener::class);

        Gate::policy(User::class, UserPolicy::class);

        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        $this->app->singleton(LoginResponseContract::class, RoleAwareLoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, RoleAwareTwoFactorLoginResponse::class);
        $this->app->singleton(PasswordConfirmedResponseContract::class, RoleAwarePasswordConfirmedResponse::class);
        $this->app->singleton(PasswordResetResponseContract::class, RoleAwarePasswordResetResponse::class);
    }
}
