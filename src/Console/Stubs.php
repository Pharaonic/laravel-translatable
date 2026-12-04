<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Console;

use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

/**
 * Renders the package stubs. A stub published to the application's
 * stubs/translatable directory (vendor:publish --tag=translatable-stubs) wins.
 *
 * @internal
 */
final class Stubs
{
    public const DIRECTORY = __DIR__.'/../../stubs';

    public function __construct(private Application $app)
    {
    }

    /**
     * @param  array<string, string>  $replacements  placeholder => value, for {{ placeholder }}
     */
    public function render(string $name, array $replacements): string
    {
        if (preg_match('/^[a-z.]+$/', $name) !== 1) {
            throw new InvalidArgumentException(MessageFormatter::format('exceptions.invalid_stub_name', ['name' => $name]));
        }

        $published = $this->app->basePath('stubs'.DIRECTORY_SEPARATOR.'translatable'.DIRECTORY_SEPARATOR.$name.'.stub');
        $path = is_file($published) ? $published : self::DIRECTORY.DIRECTORY_SEPARATOR.$name.'.stub';
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new InvalidArgumentException(MessageFormatter::format('exceptions.missing_stub', ['name' => $name]));
        }

        $search = [];
        $replace = [];

        foreach ($replacements as $placeholder => $value) {
            $search[] = '{{ '.$placeholder.' }}';
            $replace[] = $value;
        }

        return str_replace($search, $replace, $contents);
    }

    /**
     * Schema builder lines, indented for a Schema::create/table closure.
     *
     * @param  list<string>  $lines
     */
    public static function lines(array $lines): string
    {
        return implode("\n", array_map(fn (string $line): string => '            '.$line, $lines));
    }
}
