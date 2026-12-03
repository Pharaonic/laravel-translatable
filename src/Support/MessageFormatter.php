<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;

/**
 * Formats the package's own messages (exceptions and Artisan output) through
 * Laravel's translator, in the current locale, from the translatable::
 * namespace (resources/lang, overridable in lang/vendor/translatable).
 *
 * A message is formatted when it is raised, never cached, so a worker that
 * switches locales never reuses another request's language. Without a
 * translator (Eloquent outside a Laravel application) the bundled English
 * line is used.
 *
 * @internal
 */
final class MessageFormatter
{
    /**
     * @param  string  $key  "group.key", e.g. "exceptions.unknown_field"
     * @param  array<string, string|int>  $replace
     */
    public static function format(string $key, array $replace = []): string
    {
        $container = Container::getInstance();
        $translator = $container->bound('translator') ? $container->make('translator') : null;

        if ($translator instanceof Translator) {
            $line = $translator->get('translatable::'.$key, $replace);

            if (is_string($line) && $line !== 'translatable::'.$key) {
                return $line;
            }
        }

        return self::replace(self::english($key), $replace);
    }

    private static function english(string $key): string
    {
        [$group, $item] = explode('.', $key, 2) + [1 => ''];
        $path = __DIR__.'/../../resources/lang/en/'.basename($group).'.php';
        $lines = is_file($path) ? require $path : [];
        $line = is_array($lines) ? ($lines[$item] ?? null) : null;

        return is_string($line) ? $line : $key;
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private static function replace(string $line, array $replace): string
    {
        // Longest keys first, as Laravel does, so ":model" never eats ":model_key".
        uksort($replace, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($replace as $name => $value) {
            $line = str_replace(':'.$name, (string) $value, $line);
        }

        return $line;
    }
}
