<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * RefreshDatabase migrates (and seeds) once per run, then wraps each test
     * in a transaction. Seeding here guarantees every test sees the reference
     * data and demo accounts, whichever test class happens to run first.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests drop and recreate tables. Refuse to run against
        // anything that is not clearly a disposable test database.
        $database = (string) config('database.connections.' . config('database.default') . '.database');
        if (! app()->environment('testing') || ! (str_ends_with($database, '_test') || $database === ':memory:')) {
            $this->fail("Refusing to run tests against database '{$database}' (APP_ENV=" . app()->environment() . ').');
        }
    }
}
