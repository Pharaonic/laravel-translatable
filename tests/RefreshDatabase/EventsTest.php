<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Events\TranslationRemoved;
use Pharaonic\Laravel\Translatable\Events\TranslationSet;
use Pharaonic\Laravel\Translatable\Support\Translator;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;

// An application's tests that use RefreshDatabase run inside a transaction
// that is opened without Laravel's transaction events and never commits; the
// translation events still dispatch as if it were not there.

test('the test runs inside the refresh database transaction', function () {
    $this->assertSame(1, DB::transactionLevel());
});

test('events dispatch without a transaction of the test', function (string $class) {
    Event::fake([TranslationSet::class, TranslationRemoved::class]);

    $page = new $class(['slug' => 'home']);
    $page->setTranslation('title', 'en', 'Hello')->save();
    $page->forgetTranslation('title', 'en')->setTranslation('title', 'ar', 'Marhaba')->save();

    Event::assertDispatchedTimes(TranslationSet::class, 2);
    Event::assertDispatchedTimes(TranslationRemoved::class, 1);
})->with([
    'table' => [TablePage::class],
    'json' => [JsonPage::class],
    'columns' => [ColumnsPage::class],
]);

test('events wait for the outermost commit of the test', function () {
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
});

test('a rolled back transaction of the test dispatches nothing', function () {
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
});

test('a callback registered before any transaction event runs now', function () {
    $ran = false;

    Translator::transactions()->afterCommit(DB::connection(), function () use (&$ran): void {
        $ran = true;
    });

    $this->assertTrue($ran);
    $this->assertSame(0, Translator::transactions()->pending());
});
