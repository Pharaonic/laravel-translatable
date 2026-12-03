<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Contracts;

/**
 * Marker: the model always uses the "columns" translation strategy, whatever
 * config("translatable.strategy") says. Implement at most one marker.
 */
interface ColumnsTranslatable
{
}
