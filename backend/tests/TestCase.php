<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Runs before any testing trait (e.g. RefreshDatabase), so the guard
     * fires before a single table can be dropped.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $this->guardAgainstRealDatabase($app);

        return $app;
    }

    /**
     * Tests wipe the database, so they must never run against the development one
     * (e.g. when DB_* variables come from the docker environment).
     */
    private function guardAgainstRealDatabase(Application $app): void
    {
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException("Tests must use the in-memory sqlite database, got [{$connection}:{$database}].");
        }
    }
}
