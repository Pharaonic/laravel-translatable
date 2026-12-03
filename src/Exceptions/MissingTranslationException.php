<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use Pharaonic\Laravel\Translatable\Support\MessageFormatter;
use RuntimeException;

final class MissingTranslationException extends RuntimeException implements TranslatableException
{
    public static function forField(string $model, string $field, string $locale): self
    {
        return new self(MessageFormatter::format('exceptions.missing_translation', ['model' => $model, 'locale' => $locale, 'field' => $field]));
    }
}
