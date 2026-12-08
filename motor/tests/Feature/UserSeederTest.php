<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Tests\Support\RefreshDatabaseAsOwner;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabaseAsOwner::class);

it('creates one user per role from the configuration', function () {
    config()->set('api.seed_users', [
        'administrador' => ['email' => 'admin@example.test', 'password' => 'admin-secret'],
        'operador' => ['email' => 'operator@example.test', 'password' => 'operator-secret'],
    ]);

    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class); // running it twice does not duplicate users

    expect(User::count())->toBe(2);

    $admin = User::where('email', 'admin@example.test')->first();
    expect($admin->role)->toBe(Role::Administrator)
        ->and(Hash::check('admin-secret', $admin->password))->toBeTrue();

    expect(User::where('email', 'operator@example.test')->first()->role)->toBe(Role::Operator);
});

it('skips a role whose credentials are missing', function () {
    config()->set('api.seed_users', [
        'administrador' => ['email' => null, 'password' => null],
        'operador' => ['email' => 'operator@example.test', 'password' => 'operator-secret'],
    ]);

    $this->seed(UserSeeder::class);

    expect(User::count())->toBe(1);
});
