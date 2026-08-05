<?php

namespace App\Domains\Auth\Listeners;

use App\Domains\Auth\Repositories\UserRepositoryInterface;
use Illuminate\Auth\Events\Login;

class SetLastLoginAtListener
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function handle(Login $event): void
    {
        $this->users->update($event->user, ['last_login_at' => now()]);

        // Carry the user's saved language preference into the session as the
        // default, so the post-login redirect lands on their preferred locale
        // unless they explicitly chose another one (e.g. ?lang=ar on login).
        $locale = $event->user->locale;

        if (
            is_string($locale)
            && ! session()->has('locale')
            && app('laravellocalization')->checkLocaleInSupportedLocales($locale)
        ) {
            session(['locale' => $locale]);
        }
    }
}