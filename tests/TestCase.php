<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Saloon\Config as SaloonConfig;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuses anything but SQLite in memory. Inside a running dev container its
     * environment points at the real database, and RefreshDatabase would wipe it.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = Config::string('database.default');
        $database = Config::string("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException("Tests run only against SQLite in memory, not {$connection} ({$database}); run them with phpunit.xml (docker compose run --rm app php artisan test).");
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // A test never reaches a real service, not even inside the dev container.
        Http::preventStrayRequests();
        SaloonConfig::preventStrayRequests();
    }
}
