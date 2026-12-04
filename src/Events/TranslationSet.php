<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Dispatched once per field and locale whose value a save() stored, after the
 * outermost transaction on the model's connection commits; none when it rolls
 * back, translatable.events is off, or inside withoutTranslationEvents().
 */
final class TranslationSet
{
    public function __construct(
        public Model $model,
        public string $field,
        public string $locale,
        public mixed $value,
        public mixed $previous,
    ) {
    }
}
