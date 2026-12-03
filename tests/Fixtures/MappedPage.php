<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Translatable\Contracts\TableTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * A model whose name matches none of its translation storage: the 2.x
 * mapping methods point it at table_page_translations.table_page_id.
 */
class MappedPage extends Model implements TableTranslatable
{
    use Translatable;

    /**
     * @var string
     */
    protected $table = 'table_pages';

    /**
     * @var array<int, string>
     */
    protected $fillable = ['slug'];

    /**
     * @var array<int, string>
     */
    protected $translatables = ['title', 'summary'];

    /**
     * @return string
     */
    public function getTranslatableModel()
    {
        return TablePageTranslation::class;
    }

    /**
     * @return string
     */
    public function getTranslatableTable()
    {
        return 'table_page_translations';
    }

    /**
     * @return string
     */
    public function getTranslatableField()
    {
        return 'table_page_id';
    }
}
