<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Translatable\TranslatableServiceProvider;

/**
 * @return array<string, array{string}>
 */
function serviceProviderTags(string $kind): array
{
    $tags = ['pharaonic', 'laravel-translatable', "pharaonic-{$kind}", "translatable-{$kind}"];

    return array_combine($tags, array_map(fn (string $tag): array => [$tag], $tags));
}

/**
 * The published paths with one separator, so Windows compares like Linux.
 *
 * @return list<string>
 */
function serviceProviderPublished(string $tag): array
{
    return array_values(array_map(
        fn (string $path): string => serviceProviderPath($path),
        ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, $tag),
    ));
}

function serviceProviderPath(string $path): string
{
    return str_replace('\\', '/', $path);
}

it('registers the service provider', function () {
    $this->assertNotEmpty($this->app->getProviders(TranslatableServiceProvider::class));
});

it('registers the make translatable command in the console', function () {
    $this->assertArrayHasKey('make:translatable', Artisan::all());
});

it('publishes the configuration under the package tags', function (string $tag) {
    $this->assertContains(serviceProviderPath($this->app->configPath('translatable.php')), serviceProviderPublished($tag));
})->with(serviceProviderTags('config'));

it('publishes the stubs under the package tags', function (string $tag) {
    $this->assertContains(serviceProviderPath($this->app->basePath('stubs/translatable')), serviceProviderPublished($tag));
})->with(serviceProviderTags('stubs'));

it('publishes the translations under the package tags', function (string $tag) {
    $this->assertContains(serviceProviderPath($this->app->resourcePath('lang/vendor/translatable')), serviceProviderPublished($tag));
})->with(serviceProviderTags('translations'));

test('the kind tags publish only their resource', function () {
    $this->assertCount(1, serviceProviderPublished('translatable-config'));
    $this->assertCount(1, serviceProviderPublished('translatable-stubs'));
    $this->assertCount(1, serviceProviderPublished('translatable-translations'));
    $this->assertCount(3, serviceProviderPublished('pharaonic'));
});
