<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

final class InvalidLocaleException extends InvalidArgumentException implements TranslatableException
{
    public static function malformed(string $locale): self
    {
        return new self(MessageFormatter::format('exceptions.locale_malformed', ['locale' => $locale]));
    }

    public static function notAllowed(string $locale, string $model): self
    {
        return new self(MessageFormatter::format('exceptions.locale_not_allowed', ['locale' => $locale, 'model' => $model]));
    }
}
