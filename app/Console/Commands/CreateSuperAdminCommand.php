<?php

namespace App\Console\Commands;

use App\Shared\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'rms:create-super-admin';

    protected $description = 'Create the initial super admin user';

    public function handle(): int
    {
        $role = Role::findOrCreate('super_admin', 'web');

        if ($role->users()->exists()) {
            $this->error('A user with the super_admin role already exists. Refusing to create another one.');

            return self::FAILURE;
        }

        $name = text(
            label: 'Name',
            required: true,
            validate: fn (string $value) => $this->validationError('name', $value, ['required', 'string', 'max:255']),
        );

        $email = text(
            label: 'Email',
            required: true,
            validate: fn (string $value) => $this->validationError('email', $value, ['required', 'string', Rule::email()])
                ?? ($this->emailTaken($value) ? 'A user with that email already exists.' : null),
        );

        $password = password(
            label: 'Password',
            required: true,
            validate: fn (string $value) => $this->validationError('password', $value, ['required', 'string', Password::defaults()]),
        );

        $user = new User;
        $user->name = $name;
        $user->email = strtolower($email);
        $user->password = Hash::make($password);
        $user->is_active = true;
        $user->locale = 'en';
        $user->save();

        $user->assignRole($role);

        $this->info("Super admin user '{$user->email}' created successfully.");

        return self::SUCCESS;
    }

    private function validationError(string $field, mixed $value, array $rules): ?string
    {
        $validator = validator([$field => $value], [$field => $rules]);

        return $validator->fails() ? $validator->errors()->first($field) : null;
    }

    private function emailTaken(string $email): bool
    {
        return User::withTrashed()->where('email', $email)->exists();
    }
}
