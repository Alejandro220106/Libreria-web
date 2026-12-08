<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Src\Shared\Infrastructure\Database\PostgresDatabaseCreator;

abstract class TestCase extends BaseTestCase
{
    private static bool $testDatabaseReady = false;

    /**
     * Runs after the application boots and before RefreshDatabase migrates.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits()
    {
        if (! self::$testDatabaseReady) {
            $this->createTestDatabaseIfMissing();
            self::$testDatabaseReady = true;
        }

        return parent::setUpTraits();
    }

    /**
     * A fresh clone only has the server: create the test database (phpunit.xml) once,
     * so `php artisan test` needs no manual step (brief 6.2.2 and 6.2.4).
     */
    private function createTestDatabaseIfMissing(): void
    {
        // Same rule as `php artisan migrate` uses on a fresh install (#165).
        $this->app->make(PostgresDatabaseCreator::class)
            ->createIfMissing(config('database.connections.pgsql_admin'));
    }
}
