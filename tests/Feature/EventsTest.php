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
use RuntimeException;

// When the translation events are dispatched, and when they are not.

$eventsStrategies = [
    'table' => [TablePage::class],
    'json' => [JsonPage::class],
    'columns' => [ColumnsPage::class],
];

beforeEach(function () {
    $this->dispatched = [];

    Event::listen(TranslationSet::class, function (TranslationSet $event): void {
        $this->dispatched[] = "set:{$event->field}:{$event->locale}:".json_encode($event->value);
    });

    Event::listen(TranslationRemoved::class, function (TranslationRemoved $event): void {
        $this->dispatched[] = "removed:{$event->field}:{$event->locale}";
    });
});

/**
 * @param  class-string<Model>  $class
 */
function eventsSave(string $class, string $title): Model
{
    $page = new $class(['slug' => 'home']);
    $page->setTranslation('title', 'en', $title);
    $page->save();

    return $page;
}

function eventsRollBack(callable $callback): void
{
    try {
        DB::transaction(function () use ($callback): void {
            $callback();

            throw new RuntimeException('Roll back');
        });
    } catch (RuntimeException $exception) {
        test()->assertSame('Roll back', $exception->getMessage());
    }
}

test('a save outside a transaction dispatches after its own commit', function (string $class) {
    $page = eventsSave($class, 'Hello');
    $page->forgetTranslation('title', 'en')->setTranslation('title', 'ar', 'Marhaba')->save();

    $this->assertSame(['set:title:en:"Hello"', 'set:title:ar:"Marhaba"', 'removed:title:en'], $this->dispatched);
})->with($eventsStrategies);

test('events wait for the outermost commit', function (string $class) {
    DB::transaction(function () use ($class): void {
        DB::transaction(function () use ($class): void {
            eventsSave($class, 'Nested');
        });

        $this->assertSame([], $this->dispatched, 'An inner commit is not enough.');
    });

    $this->assertSame(['set:title:en:"Nested"'], $this->dispatched);
    $this->assertSame(0, $this->app->make(Transactions::class)->pending());
})->with($eventsStrategies);

test('an outer rollback drops the events', function (string $class) {
    eventsRollBack(function () use ($class): void {
        eventsSave($class, 'Rolled back');
    });

    $this->assertSame([], $this->dispatched);
    $this->assertSame(0, $class::query()->count());
    $this->assertSame(0, $this->app->make(Transactions::class)->pending());

    // Nothing left over reaches the next, unrelated commit.
    DB::transaction(fn () => DB::table('json_pages')->count());
    $this->assertSame([], $this->dispatched);
})->with($eventsStrategies);

test('an inner commit followed by an outer rollback dispatches nothing', function () {
    eventsRollBack(function (): void {
        DB::transaction(function (): void {
            eventsSave(JsonPage::class, 'Inner');
        });
    });

    $this->assertSame([], $this->dispatched);
});

test('a rolled back savepoint drops only its own events', function () {
    DB::transaction(function (): void {
        eventsSave(JsonPage::class, 'Kept');

        eventsRollBack(function (): void {
            eventsSave(JsonPage::class, 'Dropped');
        });
    });

    $this->assertSame(['set:title:en:"Kept"'], $this->dispatched);
    $this->assertSame(1, JsonPage::query()->count());
});

test('the events option turns them off', function () {
    Config::set('translatable.events', false);

    eventsSave(JsonPage::class, 'Silent');

    $this->assertSame([], $this->dispatched);
    $this->assertSame(1, JsonPage::query()->count());
});

test('without translation events suppresses them and keeps model events', function () {
    $saved = 0;
    JsonPage::saved(function () use (&$saved): void {
        $saved++;
    });

    $result = JsonPage::withoutTranslationEvents(function (): string {
        eventsSave(JsonPage::class, 'Quiet');

        return 'done';
    });

    $this->assertSame('done', $result);
    $this->assertSame([], $this->dispatched);
    $this->assertSame(1, $saved, 'Eloquent model events still fire.');

    eventsSave(JsonPage::class, 'Loud');
    $this->assertSame(['set:title:en:"Loud"'], $this->dispatched, 'The scope ended.');
});

test('scopes nest and restore after an exception', function () {
    try {
        JsonPage::withoutTranslationEvents(function (): void {
            JsonPage::withoutTranslationEvents(function (): void {
                eventsSave(JsonPage::class, 'Inner');
            });

            eventsSave(JsonPage::class, 'Outer');

            throw new RuntimeException('Boom');
        });
    } catch (RuntimeException) {
    }

    $this->assertSame([], $this->dispatched);

    eventsSave(JsonPage::class, 'After');
    $this->assertSame(['set:title:en:"After"'], $this->dispatched);
});

test('a save suppressed in a scope stays silent when the outer transaction commits later', function () {
    DB::transaction(function (): void {
        JsonPage::withoutTranslationEvents(function (): void {
            eventsSave(JsonPage::class, 'Scoped');
        });

        eventsSave(JsonPage::class, 'Unscoped');
    });

    $this->assertSame(['set:title:en:"Unscoped"'], $this->dispatched);
});

test('model without events dispatches no translation events', function (string $class) {
    $page = new $class(['slug' => 'home']);
    $page->setTranslation('title', 'en', 'Quiet');

    $class::withoutEvents(fn () => $page->save());

    $this->assertSame([], $this->dispatched);
    $this->assertSame('Quiet', $class::query()->findOrFail($page->getKey())->getTranslation('title', 'en'));
})->with($eventsStrategies);

test('consecutive operations do not share suppression or pending events', function () {
    eventsRollBack(fn () => JsonPage::withoutTranslationEvents(fn () => eventsSave(JsonPage::class, 'One')));
    eventsSave(JsonPage::class, 'Two');
    eventsSave(JsonPage::class, 'Three');

    $this->assertSame(['set:title:en:"Two"', 'set:title:en:"Three"'], $this->dispatched);
    $this->assertSame(0, $this->app->make(Transactions::class)->pending());
});
