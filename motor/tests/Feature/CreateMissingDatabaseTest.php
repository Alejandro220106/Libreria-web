<?php

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Src\Shared\Infrastructure\Database\PostgresDatabaseCreator;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/*
| Audit finding #165: `php artisan migrate --seed` failed on a fresh install when the
| database did not exist. These tests use the real PostgreSQL server, like the rest of
| the suite, and drop every database they create.
*/

// The checks connect to the "postgres" database, never to the one being created.
function databaseExists(array $server, string $name): bool
{
    return DB::build($server)
        ->selectOne('select 1 as found from pg_database where datname = ?', [$name]) !== null;
}

beforeEach(function () {
    $this->database = 'libreria_motor_tmp_'.Str::lower(Str::random(8));
    $this->server = [...config('database.connections.pgsql_admin'), 'database' => 'postgres'];
});

afterEach(function () {
    DB::build($this->server)->statement('drop database if exists "'.$this->database.'"');
});

it('creates a database that does not exist', function () {
    $connection = [...config('database.connections.pgsql_admin'), 'database' => $this->database];

    expect(app(PostgresDatabaseCreator::class)->createIfMissing($connection))->toBeTrue()
        ->and(databaseExists($this->server, $this->database))->toBeTrue();
});

it('leaves an existing database alone', function () {
    expect(app(PostgresDatabaseCreator::class)->createIfMissing(config('database.connections.pgsql_admin')))
        ->toBeFalse();
});

it('creates the database before a migrate command runs', function () {
    config(['database.connections.pgsql_admin.database' => $this->database]);
    $output = new BufferedOutput;

    event(new CommandStarting('migrate', new ArrayInput([]), $output));

    expect(databaseExists($this->server, $this->database))->toBeTrue()
        ->and($output->fetch())->toContain("Created the database '{$this->database}'");
});

it('does not create a database for other commands', function () {
    config(['database.connections.pgsql_admin.database' => $this->database]);

    event(new CommandStarting('about', new ArrayInput([]), new BufferedOutput));

    expect(databaseExists($this->server, $this->database))->toBeFalse();
});
