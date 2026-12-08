<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The container's real environment sets MAIL_MAILER=smtp, and Laravel reads $_SERVER before phpunit.xml's values,
     * so without this the sign-up tests emailed the real inbox. Tests always use the in-memory mailer.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
    }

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
