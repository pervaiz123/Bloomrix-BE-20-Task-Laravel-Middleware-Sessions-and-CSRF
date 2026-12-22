<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreatePortalUser extends Command
{
    protected $signature = 'app:create-portal-user {email} {role : admin or employee}';

    protected $description = 'Create or update an administrator or employee portal account';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $role = Str::lower(trim((string) $this->argument('role')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email address is required.');

            return self::FAILURE;
        }

        if (! in_array($role, ['admin', 'employee'], true)) {
            $this->error('Role must be either admin or employee.');

            return self::FAILURE;
        }

        $employee = null;

        if ($role === 'employee') {
            $employee = Employee::query()->where('email', $email)->first();

            if (! $employee) {
                $this->error('No employee record exists for this email address.');

                return self::FAILURE;
            }

            if ($employee->status !== 'active') {
                $this->error('An employee portal account can only be created for an active employee.');

                return self::FAILURE;
            }
        }

        $password = $this->secret('Password (minimum 8 characters)');

        if (! is_string($password) || strlen($password) < 8) {
            $this->error('The password must contain at least 8 characters.');

            return self::FAILURE;
        }

        $name = $employee
            ? trim($employee->first_name.' '.$employee->last_name)
            : Str::before($email, '@');

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
        ])->save();

        $this->info(ucfirst($role).' portal account saved successfully.');

        return self::SUCCESS;
    }
}
