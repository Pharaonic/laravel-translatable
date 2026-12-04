<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Query;

use Pharaonic\Laravel\Translatable\Exceptions\UnsupportedTranslationQueryException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

/**
 * The comparison operators translation scopes accept.
 *
 * @internal
 */
final class Operators
{
    public const ALLOWED = ['=', '!=', '<>', '<', '>', '<=', '>=', 'like', 'not like'];

    public static function normalize(string $operator): string
    {
        $normalized = strtolower(trim($operator));

        if (! in_array($normalized, self::ALLOWED, true)) {
            throw new UnsupportedTranslationQueryException(MessageFormatter::format('exceptions.unsupported_operator', ['operator' => $operator, 'supported' => implode(', ', self::ALLOWED)]));
        }

        return $normalized === '<>' ? '!=' : $normalized;
    }

    public static function direction(string $direction): string
    {
        $normalized = strtolower(trim($direction));

        if ($normalized !== 'asc' && $normalized !== 'desc') {
            throw new UnsupportedTranslationQueryException(MessageFormatter::format('exceptions.order_direction'));
        }

        return $normalized;
    }
}
