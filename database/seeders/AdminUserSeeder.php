<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Provision an initial Super Administrator or update an existing administrator's details
     * via environment variables without hardcoding credentials in source code.
     */
    public function run(): void
    {
        $configuredEmail = env('SIBHN_ADMIN_EMAIL');
        $currentEmail = env('SIBHN_ADMIN_CURRENT_EMAIL');
        $configuredPassword = env('SIBHN_ADMIN_PASSWORD');
        $configuredName = env('SIBHN_ADMIN_NAME');
        $configuredRole = env('SIBHN_ADMIN_ROLE');
        $updateFlag = env('SIBHN_ADMIN_UPDATE');

        if (app()->isProduction() && empty($configuredEmail) && empty($currentEmail)) {
            $this->command?->warn('Skipping AdminUserSeeder in production: set SIBHN_ADMIN_EMAIL and SIBHN_ADMIN_PASSWORD or run `php artisan sibhn:create-admin`.');

            return;
        }

        // Default generator mode (no target email configured): create a single local Super Admin if none exists.
        if (empty($configuredEmail) && empty($currentEmail)) {
            if (User::activeSuperAdminCount() > 0) {
                $this->command?->info('Active Super Administrator already exists; skipping AdminUserSeeder.');

                return;
            }

            $email = 'admin@sibhn.local';
            $password = Str::password(16, letters: true, numbers: true, symbols: false);

            User::query()->create([
                'name' => $configuredName ?: 'SIBHN Super Administrator',
                'email' => $email,
                'password' => $password,
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $this->command?->info("Seeded local Super Administrator: {$email} | Temporary password: {$password}");

            return;
        }

        $targetEmail = strtolower(trim((string) ($configuredEmail ?: $currentEmail)));
        $lookupEmail = strtolower(trim((string) ($currentEmail ?: $configuredEmail)));

        $existingUser = User::query()->where('email', $lookupEmail)->first();

        if ($existingUser !== null) {
            $shouldUpdate = filter_var($updateFlag, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $hasExplicitChanges = ! empty($configuredName)
                || ! empty($configuredPassword)
                || ! empty($configuredRole)
                || (! empty($configuredEmail) && $targetEmail !== $lookupEmail);

            if ($shouldUpdate === false || ($shouldUpdate === null && ! $hasExplicitChanges)) {
                $this->command?->info("Administrator account ({$lookupEmail}) already exists; leaving details unchanged.");

                return;
            }

            $updates = [];

            if (! empty($configuredEmail) && $targetEmail !== $lookupEmail) {
                if (User::query()->where('email', $targetEmail)->where('id', '!=', $existingUser->id)->exists()) {
                    $this->command?->error("Cannot change email to {$targetEmail}: another account already uses that email.");

                    return;
                }
                $updates['email'] = $targetEmail;
            }

            if (! empty($configuredName)) {
                $updates['name'] = trim((string) $configuredName);
            }

            if (! empty($configuredRole) && in_array($configuredRole, [User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR], true)) {
                if ($existingUser->role === User::ROLE_SUPER_ADMIN
                    && $existingUser->is_active
                    && $configuredRole !== User::ROLE_SUPER_ADMIN
                    && User::activeSuperAdminCount($existingUser->id) < 1
                ) {
                    $this->command?->warn('Preserved Super Administrator role because at least one active Super Administrator is required.');
                } else {
                    $updates['role'] = $configuredRole;
                }
            }

            if (! empty($configuredPassword)) {
                $passwordString = (string) $configuredPassword;
                if (strlen($passwordString) < 10) {
                    $this->command?->error('SIBHN_ADMIN_PASSWORD must be at least 10 characters when updating an administrator.');

                    return;
                }
                $updates['password'] = $passwordString;
            }

            $updates['is_active'] = true;

            $existingUser->update($updates);

            $this->command?->info("Updated administrator account ({$existingUser->fresh()->email}).");

            return;
        }

        // Create new configured administrator
        $role = in_array($configuredRole, [User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR], true)
            ? (string) $configuredRole
            : User::ROLE_SUPER_ADMIN;

        $generatedPassword = false;
        $password = (string) $configuredPassword;

        if ($password === '' || strlen($password) < 10) {
            if (app()->isProduction()) {
                $this->command?->error('SIBHN_ADMIN_PASSWORD (minimum 10 characters) is required in production.');

                return;
            }

            $password = Str::password(16, letters: true, numbers: true, symbols: false);
            $generatedPassword = true;
        }

        User::query()->create([
            'name' => $configuredName ?: 'SIBHN Super Administrator',
            'email' => $targetEmail,
            'password' => $password,
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        if ($generatedPassword) {
            $this->command?->info("Seeded local {$role}: {$targetEmail} | Temporary password: {$password}");
        } else {
            $this->command?->info("Seeded {$role}: {$targetEmail}");
        }
    }
}
