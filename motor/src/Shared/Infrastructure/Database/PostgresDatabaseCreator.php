<?php

namespace Src\Shared\Infrastructure\Database;

use Illuminate\Database\DatabaseManager;

/**
 * Creates the PostgreSQL database of a connection when it does not exist yet (#165).
 *
 * Laravel's migrate command offers this too, but it recognizes the "database does not exist"
 * error by its English text, with the name in double quotes. A server that answers in Spanish
 * writes «libreria_motor», so Laravel never offered it and the documented install failed.
 * Asking the pg_database catalog works whatever language the server speaks.
 */
final class PostgresDatabaseCreator
{
    public function __construct(private readonly DatabaseManager $db) {}

    /**
     * @param  array<string, mixed>  $connection  A connection from config/database.php.
     * @return bool True when the database was created, false when it already existed.
     */
    public function createIfMissing(array $connection): bool
    {
        // The target database may not exist, so connect to "postgres", which always does.
        $server = $this->db->build([...$connection, 'database' => 'postgres']);

        try {
            $name = (string) $connection['database'];

            if ($server->selectOne('select 1 as found from pg_database where datname = ?', [$name]) !== null) {
                return false;
            }

            // A name cannot be a bound parameter, so the grammar quotes it safely instead.
            $server->statement('create database '.$server->getQueryGrammar()->wrap($name));

            return true;
        } finally {
            $this->db->purge($server->getName());
        }
    }
}
