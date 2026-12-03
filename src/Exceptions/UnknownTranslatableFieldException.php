<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

final class UnknownTranslatableFieldException extends InvalidArgumentException implements TranslatableException
{
    public static function forField(string $field, string $model): self
    {
        return new self(MessageFormatter::format('exceptions.unknown_field', ['field' => $field, 'model' => $model]));
    }
}
