<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use LogicException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

final class ConflictingTranslationStrategiesException extends LogicException implements TranslatableException
{
    /**
     * @param  list<string>  $markers
     */
    public static function forModel(string $model, array $markers): self
    {
        return new self(MessageFormatter::format('exceptions.conflicting_strategies', ['model' => $model, 'markers' => implode(', ', $markers)]));
    }
}
