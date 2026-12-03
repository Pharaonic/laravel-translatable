<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use Pharaonic\Laravel\Translatable\Support\MessageFormatter;
use RuntimeException;
use Throwable;

/**
 * Concurrent writes kept failing after the configured number of retries.
 */
final class TranslationConflictException extends RuntimeException implements TranslatableException
{
    public static function afterRetries(string $model, int $attempts, Throwable $previous): self
    {
        return new self(MessageFormatter::format('exceptions.conflict_after_retries', ['model' => $model, 'attempts' => $attempts]), 0, $previous);
    }
}
