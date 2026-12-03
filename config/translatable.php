<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default translation strategy
    |--------------------------------------------------------------------------
    |
    | "table", "json" or "columns", for every translatable model that does not
    | implement TableTranslatable, JsonTranslatable or ColumnsTranslatable.
    | Changing it never moves stored data: use translatable:migrate.
    |
    | Locales come from Laravel: app.locale is the current locale and
    | app.fallback_locale the fallback of displayed values.
    |
    */

    'strategy' => env('TRANSLATABLE_STRATEGY', 'table'),

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | Dispatch TranslationSet, TranslationRemoved and TranslationsMigrated.
    | They wait for the outermost transaction to commit and are dropped when
    | it rolls back. Turn this off to dispatch none;
    | Model::withoutTranslationEvents() suppresses them for one callback.
    |
    */

    'events' => true,

];
