<?php

use App\Shared\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
});

it('creates the initial super admin user with a hashed password', function () {
    $this->artisan('rms:create-super-admin')
        ->expectsQuestion('Name', 'Root Admin')
        ->expectsQuestion('Email', 'Root@Rms.Test')
        ->expectsQuestion('Password', 'StrongPass123!')
        ->assertExitCode(0)
        ->expectsOutputToContain('Super admin user');

    $user = User::where('email', 'root@rms.test')->first();

    expect($user)->not->toBeNull()
        ->and(Hash::check('StrongPass123!', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and($user->locale)->toBe('en')
        ->and($user->hasRole('super_admin'))->toBeTrue();

    expect(Role::where('name', 'super_admin')->exists())->toBeTrue();
});

it('refuses to run twice and does not ask for credentials again', function () {
    $this->artisan('rms:create-super-admin')
        ->expectsQuestion('Name', 'Root Admin')
        ->expectsQuestion('Email', 'root@rms.test')
        ->expectsQuestion('Password', 'StrongPass123!')
        ->assertExitCode(0);

    $this->artisan('rms:create-super-admin')
        ->assertExitCode(1)
        ->expectsOutputToContain('already exists');

    expect(User::where('email', 'root@rms.test')->count())->toBe(1);
});

it('rejects a weak password', function () {
    $this->artisan('rms:create-super-admin')
        ->expectsQuestion('Name', 'Root Admin')
        ->expectsQuestion('Email', 'root@rms.test')
        ->expectsQuestion('Password', 'weak')
        ->assertExitCode(1);

    expect(User::where('email', 'root@rms.test')->count())->toBe(0);
});

it('rejects an invalid email', function () {
    $this->artisan('rms:create-super-admin')
        ->expectsQuestion('Name', 'Root Admin')
        ->expectsQuestion('Email', 'not-an-email')
        ->assertExitCode(1);

    expect(User::where('name', 'Root Admin')->count())->toBe(0);
});

it('refuses a duplicate email for a soft-deleted user', function () {
    User::factory()->create(['email' => 'ghost@rms.test'])->delete();

    $this->artisan('rms:create-super-admin')
        ->expectsQuestion('Name', 'Root Admin')
        ->expectsQuestion('Email', 'ghost@rms.test')
        ->assertExitCode(1);
});
