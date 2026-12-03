<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Translatable\Tests\TestCase;
use Pharaonic\Laravel\Translatable\TranslatableServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;

final class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_service_provider(): void
    {
        $this->assertNotEmpty($this->app->getProviders(TranslatableServiceProvider::class));
    }

    public function test_it_registers_the_make_translatable_command_in_the_console(): void
    {
        $this->assertArrayHasKey('make:translatable', Artisan::all());
    }

    /**
     * @dataProvider configTags
     */
    #[DataProvider('configTags')]
    public function test_it_publishes_the_configuration_under_the_package_tags(string $tag): void
    {
        $this->assertContains($this->app->configPath('translatable.php'), ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, $tag));
    }

    /**
     * @dataProvider stubTags
     */
    #[DataProvider('stubTags')]
    public function test_it_publishes_the_stubs_under_the_package_tags(string $tag): void
    {
        $this->assertContains($this->app->basePath('stubs'.DIRECTORY_SEPARATOR.'translatable'), ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, $tag));
    }

    /**
     * @dataProvider translationTags
     */
    #[DataProvider('translationTags')]
    public function test_it_publishes_the_translations_under_the_package_tags(string $tag): void
    {
        $this->assertContains($this->app->resourcePath('lang'.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'translatable'), ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, $tag));
    }

    public function test_the_kind_tags_publish_only_their_resource(): void
    {
        $this->assertCount(1, ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, 'translatable-config'));
        $this->assertCount(1, ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, 'translatable-stubs'));
        $this->assertCount(1, ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, 'translatable-translations'));
        $this->assertCount(3, ServiceProvider::pathsToPublish(TranslatableServiceProvider::class, 'pharaonic'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function configTags(): array
    {
        return self::tags('config');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stubTags(): array
    {
        return self::tags('stubs');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function translationTags(): array
    {
        return self::tags('translations');
    }

    /**
     * @return array<string, array{string}>
     */
    private static function tags(string $kind): array
    {
        $tags = ['pharaonic', 'laravel-translatable', "pharaonic-{$kind}", "translatable-{$kind}"];

        return array_combine($tags, array_map(fn (string $tag): array => [$tag], $tags));
    }
}
