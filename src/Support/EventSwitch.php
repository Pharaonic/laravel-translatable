<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository;

/**
 * Decides whether a change dispatches the package's events: the
 * translatable.events option, and the scopes opened by
 * Translatable::withoutTranslationEvents().
 *
 * The decision is taken when the change is made, so a change made inside a
 * scope stays silent when its transaction commits after the scope ended. The
 * counter always returns to zero when a scope ends, even when it throws, so
 * nothing leaks into the next request or job.
 *
 * @internal
 */
final class EventSwitch
{
    private static int $suppressed = 0;

    /**
     * Run the callback with the package's events suppressed. Scopes nest.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function suppress(callable $callback): mixed
    {
        self::$suppressed++;

        try {
            return $callback();
        } finally {
            self::$suppressed--;
        }
    }

    public static function enabled(): bool
    {
        if (self::$suppressed > 0) {
            return false;
        }

        $container = Container::getInstance();
        $config = $container->bound('config') ? $container->make('config') : null;

        return ! $config instanceof Repository || (bool) $config->get('translatable.events', true);
    }
}
