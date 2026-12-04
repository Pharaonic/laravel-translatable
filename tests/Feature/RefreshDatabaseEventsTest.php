<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Events\TranslationRemoved;
use Pharaonic\Laravel\Translatable\Events\TranslationSet;
use Pharaonic\Laravel\Translatable\Support\Translator;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;
use Pharaonic\Laravel\Translatable\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * An application's tests that use RefreshDatabase run inside a transaction
 * that is opened without Laravel's transaction events and never commits; the
 * translation events still dispatch as if it were not there.
 */
final class RefreshDatabaseEventsTest extends TestCase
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
            '--path' => (string) realpath(__DIR__.'/../database/migrations'),
            '--realpath' => true,
        ]);

        $this->openTestTransaction();
    }

    protected function defineDatabaseMigrations(): void
    {
        // Run by beginDatabaseTransaction(), before the test transaction.
    }

    /**
     * Laravel 6 opens no transaction around a test on an in-memory database,
     * so the tests take the path of a conventional one, which it opens.
     */
    protected function usingInMemoryDatabase(): bool
    {
        return false;
    }

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function strategies(): array
    {
        return [
            'table' => [TablePage::class],
            'json' => [JsonPage::class],
            'columns' => [ColumnsPage::class],
        ];
    }

    public function test_the_test_runs_inside_the_refresh_database_transaction(): void
    {
        $this->assertSame(1, DB::transactionLevel());
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    #[DataProvider('strategies')]
    public function test_events_dispatch_without_a_transaction_of_the_test(string $class): void
    {
        Event::fake([TranslationSet::class, TranslationRemoved::class]);

        $page = new $class(['slug' => 'home']);
        $page->setTranslation('title', 'en', 'Hello')->save();
        $page->forgetTranslation('title', 'en')->setTranslation('title', 'ar', 'Marhaba')->save();

        Event::assertDispatchedTimes(TranslationSet::class, 2);
        Event::assertDispatchedTimes(TranslationRemoved::class, 1);
    }

    public function test_events_wait_for_the_outermost_commit_of_the_test(): void
    {
        $levels = [];
        Event::listen(TranslationSet::class, function () use (&$levels): void {
            $levels[] = DB::transactionLevel();
        });

        DB::transaction(function () use (&$levels): void {
            DB::transaction(function (): void {
                (new JsonPage(['slug' => 'home']))->setTranslation('title', 'en', 'Hello')->save();
            });

            $this->assertSame([], $levels, 'An inner commit must not dispatch.');
        });

        $this->assertSame([1], $levels);
    }

    public function test_a_rolled_back_transaction_of_the_test_dispatches_nothing(): void
    {
        Event::fake([TranslationSet::class, TranslationRemoved::class]);

        try {
            DB::transaction(function (): void {
                (new JsonPage(['slug' => 'home']))->setTranslation('title', 'en', 'Hello')->save();

                throw new RuntimeException('roll back');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('roll back', $exception->getMessage());
        }

        DB::beginTransaction();
        DB::transaction(function (): void {
            (new JsonPage(['slug' => 'away']))->setTranslation('title', 'en', 'Hello')->save();
        });
        DB::rollBack();

        $this->assertSame(0, JsonPage::query()->count());
        Event::assertNotDispatched(TranslationSet::class);
    }

    public function test_a_callback_registered_before_any_transaction_event_runs_now(): void
    {
        $ran = false;

        Translator::transactions()->afterCommit(DB::connection(), function () use (&$ran): void {
            $ran = true;
        });

        $this->assertTrue($ran);
        $this->assertSame(0, Translator::transactions()->pending());
    }
}
