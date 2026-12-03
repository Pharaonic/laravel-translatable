<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Events\TranslationRemoved;
use Pharaonic\Laravel\Translatable\Events\TranslationSet;
use Pharaonic\Laravel\Translatable\Support\Transactions;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;
use Pharaonic\Laravel\Translatable\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * When the translation events are dispatched, and when they are not.
 */
final class EventsTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $dispatched = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->dispatched = [];

        Event::listen(TranslationSet::class, function (TranslationSet $event): void {
            $this->dispatched[] = "set:{$event->field}:{$event->locale}:".json_encode($event->value);
        });

        Event::listen(TranslationRemoved::class, function (TranslationRemoved $event): void {
            $this->dispatched[] = "removed:{$event->field}:{$event->locale}";
        });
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

    /**
     * @param  class-string<Model>  $class
     */
    private function save(string $class, string $title): Model
    {
        $page = new $class(['slug' => 'home']);
        $page->setTranslation('title', 'en', $title);
        $page->save();

        return $page;
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    #[DataProvider('strategies')]
    public function test_a_save_outside_a_transaction_dispatches_after_its_own_commit(string $class): void
    {
        $page = $this->save($class, 'Hello');
        $page->forgetTranslation('title', 'en')->setTranslation('title', 'ar', 'Marhaba')->save();

        $this->assertSame(['set:title:en:"Hello"', 'set:title:ar:"Marhaba"', 'removed:title:en'], $this->dispatched);
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    #[DataProvider('strategies')]
    public function test_events_wait_for_the_outermost_commit(string $class): void
    {
        DB::transaction(function () use ($class): void {
            DB::transaction(function () use ($class): void {
                $this->save($class, 'Nested');
            });

            $this->assertSame([], $this->dispatched, 'An inner commit is not enough.');
        });

        $this->assertSame(['set:title:en:"Nested"'], $this->dispatched);
        $this->assertSame(0, $this->app->make(Transactions::class)->pending());
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    #[DataProvider('strategies')]
    public function test_an_outer_rollback_drops_the_events(string $class): void
    {
        $this->rollBack(function () use ($class): void {
            $this->save($class, 'Rolled back');
        });

        $this->assertSame([], $this->dispatched);
        $this->assertSame(0, $class::query()->count());
        $this->assertSame(0, $this->app->make(Transactions::class)->pending());

        // Nothing left over reaches the next, unrelated commit.
        DB::transaction(fn () => DB::table('json_pages')->count());
        $this->assertSame([], $this->dispatched);
    }

    public function test_an_inner_commit_followed_by_an_outer_rollback_dispatches_nothing(): void
    {
        $this->rollBack(function (): void {
            DB::transaction(function (): void {
                $this->save(JsonPage::class, 'Inner');
            });
        });

        $this->assertSame([], $this->dispatched);
    }

    public function test_a_rolled_back_savepoint_drops_only_its_own_events(): void
    {
        DB::transaction(function (): void {
            $this->save(JsonPage::class, 'Kept');

            $this->rollBack(function (): void {
                $this->save(JsonPage::class, 'Dropped');
            });
        });

        $this->assertSame(['set:title:en:"Kept"'], $this->dispatched);
        $this->assertSame(1, JsonPage::query()->count());
    }

    public function test_the_events_option_turns_them_off(): void
    {
        Config::set('translatable.events', false);

        $this->save(JsonPage::class, 'Silent');

        $this->assertSame([], $this->dispatched);
        $this->assertSame(1, JsonPage::query()->count());
    }

    public function test_without_translation_events_suppresses_them_and_keeps_model_events(): void
    {
        $saved = 0;
        JsonPage::saved(function () use (&$saved): void {
            $saved++;
        });

        $result = JsonPage::withoutTranslationEvents(function (): string {
            $this->save(JsonPage::class, 'Quiet');

            return 'done';
        });

        $this->assertSame('done', $result);
        $this->assertSame([], $this->dispatched);
        $this->assertSame(1, $saved, 'Eloquent model events still fire.');

        $this->save(JsonPage::class, 'Loud');
        $this->assertSame(['set:title:en:"Loud"'], $this->dispatched, 'The scope ended.');
    }

    public function test_scopes_nest_and_restore_after_an_exception(): void
    {
        try {
            JsonPage::withoutTranslationEvents(function (): void {
                JsonPage::withoutTranslationEvents(function (): void {
                    $this->save(JsonPage::class, 'Inner');
                });

                $this->save(JsonPage::class, 'Outer');

                throw new RuntimeException('Boom');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], $this->dispatched);

        $this->save(JsonPage::class, 'After');
        $this->assertSame(['set:title:en:"After"'], $this->dispatched);
    }

    public function test_a_save_suppressed_in_a_scope_stays_silent_when_the_outer_transaction_commits_later(): void
    {
        DB::transaction(function (): void {
            JsonPage::withoutTranslationEvents(function (): void {
                $this->save(JsonPage::class, 'Scoped');
            });

            $this->save(JsonPage::class, 'Unscoped');
        });

        $this->assertSame(['set:title:en:"Unscoped"'], $this->dispatched);
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    #[DataProvider('strategies')]
    public function test_model_without_events_dispatches_no_translation_events(string $class): void
    {
        $page = new $class(['slug' => 'home']);
        $page->setTranslation('title', 'en', 'Quiet');

        $class::withoutEvents(fn () => $page->save());

        $this->assertSame([], $this->dispatched);
        $this->assertSame('Quiet', $class::query()->findOrFail($page->getKey())->getTranslation('title', 'en'));
    }

    public function test_consecutive_operations_do_not_share_suppression_or_pending_events(): void
    {
        $this->rollBack(fn () => JsonPage::withoutTranslationEvents(fn () => $this->save(JsonPage::class, 'One')));
        $this->save(JsonPage::class, 'Two');
        $this->save(JsonPage::class, 'Three');

        $this->assertSame(['set:title:en:"Two"', 'set:title:en:"Three"'], $this->dispatched);
        $this->assertSame(0, $this->app->make(Transactions::class)->pending());
    }

    private function rollBack(callable $callback): void
    {
        try {
            DB::transaction(function () use ($callback): void {
                $callback();

                throw new RuntimeException('Roll back');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Roll back', $exception->getMessage());
        }
    }
}
