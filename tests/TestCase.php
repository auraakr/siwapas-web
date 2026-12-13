<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuses to run against anything but SQLite (or a database whose name contains "test"), so a stray
     * DB_URL in the environment can never send the tests to the shared Supabase database.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $connection = (string) config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $database = strtolower((string) config("database.connections.{$connection}.database"));
        $hasUrl = filled(config("database.connections.{$connection}.url"));

        if ($hasUrl || ($driver !== 'sqlite' && ! str_contains($database, 'test'))) {
            throw new RuntimeException("Tests must run on SQLite, but the [{$connection}] connection is configured for a real database (driver [{$driver}]). Unset DB_URL and DB_CONNECTION, or see phpunit.xml.");
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
