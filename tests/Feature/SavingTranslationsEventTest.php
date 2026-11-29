<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\Observers\SummaryObserver;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;

beforeEach(function () {
    SummaryObserver::$events = [];
});

dataset('saving translations strategies', [
    'json' => [JsonPage::class],
    'table' => [TablePage::class],
    'columns' => [ColumnsPage::class],
]);

it('writes translations staged by an observer in the same save', function (string $class) {
    $class::observe(SummaryObserver::class);

    $page = new $class;
    $page->setTranslation('title', 'en', 'Cairo')->setTranslation('title', 'ar', 'القاهرة')->save();

    $page = $class::query()->findOrFail($page->getKey());
    $this->assertSame('About Cairo', $page->getTranslation('summary', 'en'));
    $this->assertSame('About القاهرة', $page->getTranslation('summary', 'ar'));

    $page->setTranslation('title', 'en', 'Giza')->save();

    $this->assertSame('About Giza', $class::query()->findOrFail($page->getKey())->getTranslation('summary', 'en'));
})->with('saving translations strategies');

it('fires the event once per save before saving', function (string $class) {
    $class::observe(SummaryObserver::class);

    $page = new $class;
    $page->setTranslation('title', 'en', 'Cairo')->save();
    $page->save();

    $this->assertSame(['savingTranslations', 'saving', 'savingTranslations', 'saving'], SummaryObserver::$events);
})->with('saving translations strategies');

it('dispatches the event with the model and cannot stop the save', function () {
    $received = [];
    Event::listen('eloquent.savingTranslations: '.JsonPage::class, function (JsonPage $page) use (&$received) {
        $received[] = $page;

        return false;
    });

    $page = new JsonPage;
    $page->setTranslation('title', 'en', 'Cairo')->save();

    $this->assertCount(1, $received);
    $this->assertSame($page, $received[0]);
    $this->assertTrue($page->exists);
});

it('makes the event observable', function () {
    $this->assertContains('savingTranslations', (new JsonPage)->getObservableEvents());
});

it('tells whether a field is translatable', function (string $class) {
    $page = new $class;

    $this->assertTrue($page->isTranslatableField('title'));
    $this->assertTrue($page->isTranslatableField('rank'));
    $this->assertFalse($page->isTranslatableField('slug'));
    $this->assertFalse($page->isTranslatableField('id'));
    $this->assertFalse($page->isTranslatableField(''));
})->with('saving translations strategies');
