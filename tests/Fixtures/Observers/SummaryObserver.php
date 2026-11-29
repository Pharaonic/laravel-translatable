<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Fixtures\Observers;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\ColumnsPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\TablePage;

/**
 * Stages a summary from the title in every locale, as a derived field would.
 */
final class SummaryObserver
{
    /**
     * @var list<string>
     */
    public static array $events = [];

    public function savingTranslations(Model $model): void
    {
        self::$events[] = 'savingTranslations';

        if (! $model instanceof JsonPage && ! $model instanceof TablePage && ! $model instanceof ColumnsPage) {
            return;
        }

        foreach ($model->getTranslations('title') as $locale => $title) {
            if (is_string($title)) {
                $model->setTranslation('summary', (string) $locale, 'About '.$title);
            }
        }
    }

    public function saving(Model $model): void
    {
        self::$events[] = 'saving';
    }
}
