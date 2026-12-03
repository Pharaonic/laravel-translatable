<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

final class InvalidTranslationValueException extends InvalidArgumentException implements TranslatableException
{
    public static function forType(string $model, string $field, string $type, mixed $value): self
    {
        return new self(MessageFormatter::format('exceptions.invalid_value_type', ['field' => $field, 'model' => $model, 'type' => $type, 'given' => get_debug_type($value)]));
    }
}
