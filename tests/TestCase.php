<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase wipes the database. Refuse to run on anything but the test database,
     * so the suite can never erase development data.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== 'academy_test') {
            throw new \RuntimeException("Refusing to run tests on database [{$database}]. Expected [academy_test].");
        }

        return parent::setUpTraits();
    }
}
