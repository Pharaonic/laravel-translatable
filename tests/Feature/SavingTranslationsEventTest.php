<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\Observers\SummaryObserver;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;
use Pharaonic\Laravel\Translatable\Tests\TestCase;

final class SavingTranslationsEventTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SummaryObserver::$events = [];
    }

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function strategies(): array
    {
        return [
            'json' => [JsonPage::class],
            'table' => [TablePage::class],
            'columns' => [ColumnsPage::class],
        ];
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    public function test_translations_staged_by_an_observer_are_written_by_the_same_save(string $class): void
    {
        $class::observe(SummaryObserver::class);

        $page = new $class;
        $page->setTranslation('title', 'en', 'Cairo')->setTranslation('title', 'ar', 'القاهرة')->save();

        $page = $class::query()->findOrFail($page->getKey());
        $this->assertSame('About Cairo', $page->getTranslation('summary', 'en'));
        $this->assertSame('About القاهرة', $page->getTranslation('summary', 'ar'));

        $page->setTranslation('title', 'en', 'Giza')->save();

        $this->assertSame('About Giza', $class::query()->findOrFail($page->getKey())->getTranslation('summary', 'en'));
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    public function test_the_event_fires_once_per_save_before_saving(string $class): void
    {
        $class::observe(SummaryObserver::class);

        $page = new $class;
        $page->setTranslation('title', 'en', 'Cairo')->save();
        $page->save();

        $this->assertSame(['savingTranslations', 'saving', 'savingTranslations', 'saving'], SummaryObserver::$events);
    }

    public function test_the_event_is_dispatched_with_the_model_and_cannot_stop_the_save(): void
    {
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
    }

    public function test_the_event_is_observable(): void
    {
        $this->assertContains('savingTranslations', (new JsonPage)->getObservableEvents());
    }

    /**
     * @dataProvider strategies
     *
     * @param  class-string<Model>  $class
     */
    public function test_is_translatable_field(string $class): void
    {
        $page = new $class;

        $this->assertTrue($page->isTranslatableField('title'));
        $this->assertTrue($page->isTranslatableField('rank'));
        $this->assertFalse($page->isTranslatableField('slug'));
        $this->assertFalse($page->isTranslatableField('id'));
        $this->assertFalse($page->isTranslatableField(''));
    }
}
