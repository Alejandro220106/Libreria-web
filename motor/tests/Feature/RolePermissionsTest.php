<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

function userWithRole(Role $role): User
{
    return User::factory()->create(['role' => $role]);
}

it('lets both roles read, decide proposals and open the panel', function (Role $role) {
    $gate = Gate::forUser(userWithRole($role));

    expect($gate->allows('view-api'))->toBeTrue()
        ->and($gate->allows('decide-proposal'))->toBeTrue()
        ->and($gate->allows('view-dashboard'))->toBeTrue();
})->with([Role::Operator, Role::Administrator]);

it('lets only the administrator run the reconciliation', function () {
    expect(Gate::forUser(userWithRole(Role::Administrator))->allows('run-reconciliation'))->toBeTrue()
        ->and(Gate::forUser(userWithRole(Role::Operator))->allows('run-reconciliation'))->toBeFalse();
});

it('lets an operator revert only their own decisions', function () {
    $operator = userWithRole(Role::Operator);
    $gate = Gate::forUser($operator);

    expect($gate->allows('revert-decision', $operator->id))->toBeTrue()
        ->and($gate->allows('revert-decision', $operator->id + 1))->toBeFalse();
});

it('lets an administrator revert any decision', function () {
    expect(Gate::forUser(userWithRole(Role::Administrator))->allows('revert-decision', 12345))->toBeTrue();
});

// Brief 4.6 (e): an operator gets 403 when running the reconciliation. The real route
// arrives with the reconciliation issue; this stand-in uses the same Gate the same way.
it('answers 403 in the error format when an operator runs the reconciliation', function () {
    Route::middleware(['api', 'auth:sanctum'])
        ->post('/api/v1/test-reconciliation', fn () => response()->json(['ok' => true]))
        ->can('run-reconciliation');

    actingAsRole(Role::Operator);

    $this->postJson('/api/v1/test-reconciliation')
        ->assertForbidden()
        ->assertJsonPath('error.codigo', 'prohibido');
});

it('lets the administrator through the same route', function () {
    Route::middleware(['api', 'auth:sanctum'])
        ->post('/api/v1/test-reconciliation', fn () => response()->json(['ok' => true]))
        ->can('run-reconciliation');

    actingAsRole(Role::Administrator);

    $this->postJson('/api/v1/test-reconciliation')->assertOk();
});
