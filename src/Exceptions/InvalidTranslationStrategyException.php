<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use LogicException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

final class InvalidTranslationStrategyException extends LogicException implements TranslatableException
{
    /**
     * @param  list<string>  $valid
     */
    public static function forValue(string $model, mixed $value, array $valid): self
    {
        $given = is_string($value) ? "\"{$value}\"" : get_debug_type($value);

        return new self(MessageFormatter::format('exceptions.invalid_strategy', ['given' => $given, 'model' => $model, 'valid' => implode(', ', $valid)]));
    }
}
