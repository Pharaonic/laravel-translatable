<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Exceptions;

use Pharaonic\Laravel\Translatable\Support\MessageFormatter;
use RuntimeException;

/**
 * The database schema cannot hold the translations a model writes.
 */
final class TranslationSchemaException extends RuntimeException implements TranslatableException
{
    /**
     * @param  list<string>  $columns
     */
    public static function missingColumns(string $model, string $table, array $columns): self
    {
        return new self(MessageFormatter::format('exceptions.missing_columns', ['model' => $model, 'columns' => implode(', ', $columns), 'table' => $table]));
    }
}
