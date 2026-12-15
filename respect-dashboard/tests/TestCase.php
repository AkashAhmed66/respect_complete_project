<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pages render without a front-end build.
        $this->withoutVite();
    }

    /**
     * Runs before RefreshDatabase: tests wipe their database, so never let
     * them touch a real one.
     */
    protected function setUpTraits()
    {
        $database = $this->app['db']->connection()->getDatabaseName();
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against database [{$database}].");
        }

        return parent::setUpTraits();
    }
}
