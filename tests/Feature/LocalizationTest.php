<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use Pharaonic\Laravel\Translatable\Exceptions\UnknownTranslatableFieldException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;

// Package messages follow the application locale, in English and Arabic.

function localizationLang(): string
{
    return __DIR__.'/../../resources/lang';
}

function localizationUnknownFieldMessage(): string
{
    try {
        (new JsonPage)->setTranslation('body', 'en', 'x');
    } catch (UnknownTranslatableFieldException $exception) {
        return $exception->getMessage();
    }

    test()->fail('Expected an UnknownTranslatableFieldException.');
}

/**
 * @return list<string>
 */
function localizationPlaceholders(string $line): array
{
    preg_match_all('/:([a-z_]+)/', $line, $matches);
    $names = array_values(array_unique($matches[1]));
    sort($names);

    return $names;
}

test('exception messages follow the current locale', function () {
    $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', localizationUnknownFieldMessage());

    App::setLocale('ar');
    $this->assertSame('[body] ليس حقلًا قابلًا للترجمة في ['.JsonPage::class.'].', localizationUnknownFieldMessage());

    App::setLocale('en');
    $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', localizationUnknownFieldMessage(), 'Nothing is kept from the previous locale.');
});

test('an unknown locale falls back to english', function () {
    App::setLocale('fr');

    $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', localizationUnknownFieldMessage());
});

test('the application can override a message', function () {
    $this->app->make('translator')->addLines(['exceptions.unknown_field' => 'No :field on :model.'], 'en', 'translatable');

    $this->assertSame('No body on '.JsonPage::class.'.', localizationUnknownFieldMessage());
});

test('artisan output is translated', function () {
    App::setLocale('ar');

    $this->artisan('translatable:rollback', ['model' => JsonPage::class])
        ->expectsOutput('الخيار --migration-id مطلوب.')
        ->assertExitCode(1);
});

test('without a translator the english line is used', function () {
    $previous = Container::getInstance();
    Container::setInstance(new Container);

    try {
        $this->assertSame('The stub [x] does not exist.', MessageFormatter::format('exceptions.missing_stub', ['name' => 'x']));
    } finally {
        Container::setInstance($previous);
    }
});

test('english and arabic define the same keys with the same placeholders', function () {
    foreach (['exceptions', 'console'] as $group) {
        $english = require localizationLang()."/en/{$group}.php";
        $arabic = require localizationLang()."/ar/{$group}.php";

        $this->assertSame(array_keys($english), array_keys($arabic), "{$group}: the same keys in the same order.");

        foreach ($english as $key => $line) {
            $this->assertSame(localizationPlaceholders($line), localizationPlaceholders($arabic[$key]), "{$group}.{$key}: the same placeholders.");
        }
    }
});

test('every message the code uses exists', function () {
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../src'));
    $used = [];

    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            preg_match_all("/MessageFormatter::format\\(\\s*'([a-z]+)\\.([a-z_]+)'/", (string) file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $used["{$match[1]}.{$match[2]}"] = [$match[1], $match[2]];
            }
        }
    }

    $this->assertGreaterThan(50, count($used));

    foreach ($used as $key => [$group, $item]) {
        $this->assertArrayHasKey($item, require localizationLang()."/en/{$group}.php", "{$key} is missing.");
    }
});
