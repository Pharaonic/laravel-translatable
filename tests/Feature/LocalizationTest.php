<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use Pharaonic\Laravel\Translatable\Exceptions\UnknownTranslatableFieldException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;
use Pharaonic\Laravel\Translatable\Tests\Fixtures\JsonPage;
use Pharaonic\Laravel\Translatable\Tests\TestCase;

/**
 * Package messages follow the application locale, in English and Arabic.
 */
final class LocalizationTest extends TestCase
{
    private const LANG = __DIR__.'/../../resources/lang';

    public function test_exception_messages_follow_the_current_locale(): void
    {
        $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', $this->unknownFieldMessage());

        App::setLocale('ar');
        $this->assertSame('[body] ليس حقلًا قابلًا للترجمة في ['.JsonPage::class.'].', $this->unknownFieldMessage());

        App::setLocale('en');
        $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', $this->unknownFieldMessage(), 'Nothing is kept from the previous locale.');
    }

    public function test_an_unknown_locale_falls_back_to_english(): void
    {
        App::setLocale('fr');

        $this->assertSame('[body] is not a translatable field of ['.JsonPage::class.'].', $this->unknownFieldMessage());
    }

    public function test_the_application_can_override_a_message(): void
    {
        $this->app->make('translator')->addLines(['exceptions.unknown_field' => 'No :field on :model.'], 'en', 'translatable');

        $this->assertSame('No body on '.JsonPage::class.'.', $this->unknownFieldMessage());
    }

    public function test_artisan_output_is_translated(): void
    {
        App::setLocale('ar');

        $this->artisan('translatable:rollback', ['model' => JsonPage::class])
            ->expectsOutput('الخيار --migration-id مطلوب.')
            ->assertExitCode(1);
    }

    public function test_without_a_translator_the_english_line_is_used(): void
    {
        $previous = Container::getInstance();
        Container::setInstance(new Container);

        try {
            $this->assertSame('The stub [x] does not exist.', MessageFormatter::format('exceptions.missing_stub', ['name' => 'x']));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_english_and_arabic_define_the_same_keys_with_the_same_placeholders(): void
    {
        foreach (['exceptions', 'console'] as $group) {
            $english = require self::LANG."/en/{$group}.php";
            $arabic = require self::LANG."/ar/{$group}.php";

            $this->assertSame(array_keys($english), array_keys($arabic), "{$group}: the same keys in the same order.");

            foreach ($english as $key => $line) {
                $this->assertSame(self::placeholders($line), self::placeholders($arabic[$key]), "{$group}.{$key}: the same placeholders.");
            }
        }
    }

    public function test_every_message_the_code_uses_exists(): void
    {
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
            $this->assertArrayHasKey($item, require self::LANG."/en/{$group}.php", "{$key} is missing.");
        }
    }

    private function unknownFieldMessage(): string
    {
        try {
            (new JsonPage)->setTranslation('body', 'en', 'x');
        } catch (UnknownTranslatableFieldException $exception) {
            return $exception->getMessage();
        }

        $this->fail('Expected an UnknownTranslatableFieldException.');
    }

    /**
     * @return list<string>
     */
    private static function placeholders(string $line): array
    {
        preg_match_all('/:([a-z_]+)/', $line, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }
}
