<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'sibhn:create-admin
        {--name= : Full name of the administrator}
        {--email= : Unique email address}
        {--password= : Password (minimum 10 characters; prompted securely if omitted)}
        {--role=super_admin : Role (super_admin or editor)}';

    protected $description = 'Provision a SIBHN CMS administrator account securely without hardcoded credentials.';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator full name');
        $email = $this->option('email') ?: $this->ask('Administrator email address');
        $role = $this->option('role') ?: $this->choice(
            'Administrator role',
            [User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR],
            User::ROLE_SUPER_ADMIN
        );
        $password = $this->option('password') ?: $this->secret('Password (minimum 10 characters)');

        if (! $this->option('password')) {
            $confirm = $this->secret('Confirm password');
            if ($password !== $confirm) {
                $this->error('Password confirmation does not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10'],
            'role' => ['required', 'in:super_admin,editor'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => strtolower(trim((string) $email)),
            'password' => $password,
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Created {$user->roleLabel()} account for {$user->name} ({$user->email}).");

        return self::SUCCESS;
    }
}
