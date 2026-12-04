<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * A test that runs like an application's test with RefreshDatabase: inside a
 * transaction that is opened without Laravel's transaction events and never
 * committed.
 */
abstract class RefreshDatabaseTestCase extends TestCase
{
    use RefreshDatabase {
        beginDatabaseTransaction as openTestTransaction;
    }

    /**
     * The fixture tables are created before RefreshDatabase opens its
     * transaction, as an application's migrations are.
     */
    public function beginDatabaseTransaction(): void
    {
        $this->app->make(Kernel::class)->call('migrate', [
            '--path' => (string) realpath(__DIR__.'/database/migrations'),
            '--realpath' => true,
        ]);

        $this->openTestTransaction();
    }

    protected function defineDatabaseMigrations(): void
    {
        // Run by beginDatabaseTransaction(), before the test transaction.
    }
}
