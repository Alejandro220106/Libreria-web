<?php

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
| Feature tests boot the Laravel application. Every test runs offline:
| any HTTP call that is not faked with Http::fake() throws an error.
*/
pest()->extend(TestCase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/*
| The API routes need a Sanctum token (brief 4.3). Tests that call them act as a user
| of the given role; Sanctum::actingAs skips creating a real token.
*/
function actingAsRole(\App\Enums\Role $role = \App\Enums\Role::Operator): \App\Models\User
{
    $user = \App\Models\User::factory()->create(['role' => $role]);

    \Laravel\Sanctum\Sanctum::actingAs($user);

    return $user;
}
