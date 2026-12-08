<?php

use App\Enums\Role;
use App\Models\User;
use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

it('sends a visitor without session to the login', function () {
    $this->get('/panel')->assertRedirect('/panel/login');
});

it('logs in with a session and shows the three tables', function (Role $role) {
    User::factory()->create(['email' => 'persona@panel.test', 'password' => 'secreto-de-prueba', 'role' => $role]);
    IntegrationLog::factory()->create(['status' => 'failure', 'operation' => 'op_fallida', 'logged_at' => now()]);

    $this->post('/panel/login', ['email' => 'persona@panel.test', 'password' => 'secreto-de-prueba'])->assertRedirect('/panel');

    $this->get('/panel')->assertOk()
        ->assertSee('Últimas 24 horas por sistema')
        ->assertSee('Últimos 50 fallos')
        ->assertSee('op_fallida')
        ->assertSee('Propuestas pendientes de revisión');
})->with([Role::Operator, Role::Administrator]);

it('rejects a wrong password', function () {
    User::factory()->create(['email' => 'persona@panel.test']);

    $this->post('/panel/login', ['email' => 'persona@panel.test', 'password' => 'mala'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
