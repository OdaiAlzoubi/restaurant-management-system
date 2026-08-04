<?php

namespace App\Domains\Auth\Providers;

use App\Domains\Auth\Actions\AssignRoleAction;
use App\Domains\Auth\Actions\RegisterStaffAction;
use App\Domains\Auth\Actions\ResetPasswordAction;
use App\Domains\Auth\Events\StaffAccountCreated;
use App\Domains\Auth\Events\UserRoleChanged;
use App\Domains\Auth\Http\Responses\RoleAwareLoginResponse;
use App\Domains\Auth\Http\Responses\RoleAwarePasswordConfirmedResponse;
use App\Domains\Auth\Http\Responses\RoleAwarePasswordResetResponse;
use App\Domains\Auth\Http\Responses\RoleAwareTwoFactorLoginResponse;
use App\Domains\Auth\Listeners\LogStaffAuditListener;
use App\Domains\Auth\Listeners\LogUserRoleAuditListener;
use App\Domains\Auth\Listeners\SetLastLoginAtListener;
use App\Domains\Auth\Policies\UserPolicy;
use App\Domains\Auth\Repositories\EloquentUserRepository;
use App\Domains\Auth\Repositories\UserRepositoryInterface;
use App\Shared\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AssignRoleAction::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(RegisterStaffAction::class);
        Fortify::resetUserPasswordsUsing(ResetPasswordAction::class);
        Fortify::updateUserPasswordsUsing(ResetPasswordAction::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::authenticateUsing(function (Request $request) {
            $user = $this->app->make(UserRepositoryInterface::class)->findByEmail($request->email);

            if (! $user || ! $user->is_active || ! Hash::check($request->password, $user->password)) {
                return null;
            }

            return $user;
        });

        Fortify::loginView('auth.login');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');
        Fortify::confirmPasswordView('auth.confirm-password');

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->input('email').'|'.$request->ip());
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        \Illuminate\Validation\Rules\Password::defaults(fn () => \Illuminate\Validation\Rules\Password::min(10)->mixedCase()->numbers()->uncompromised());

        Event::listen(Login::class, SetLastLoginAtListener::class);
        Event::listen(StaffAccountCreated::class, LogStaffAuditListener::class);
        Event::listen(UserRoleChanged::class, LogUserRoleAuditListener::class);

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