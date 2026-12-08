<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates one API user per role (brief 4.3). Emails and passwords come from .env,
 * so no credential lives in the repository.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('api.seed_users') as $role => $credentials) {
            if (blank($credentials['email']) || blank($credentials['password'])) {
                $this->command?->warn("Skipping the {$role} user: set its email and password in .env.");

                continue;
            }

            // updateOrCreate keeps the seeder safe to run twice.
            User::updateOrCreate(
                ['email' => $credentials['email']],
                [
                    'name' => ucfirst($role),
                    'password' => $credentials['password'], // hashed by the model cast
                    'role' => Role::from($role),
                ],
            );
        }
    }
}
