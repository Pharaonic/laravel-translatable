<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Console\Concerns\InteractsWithTranslatableModels;
use Pharaonic\Laravel\Translatable\Console\Concerns\ReadsLocales;
use Pharaonic\Laravel\Translatable\Exceptions\TranslatableException;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

class MakeTranslationSchemaCommand extends Command
{
    use InteractsWithTranslatableModels;
    use ReadsLocales;

    /**
     * @var string
     */
    protected $signature = 'translatable:make-schema
        {model : The translatable model class}
        {--to= : The layout to create: table, json or columns}
        {--locales= : Comma-separated locales of the columns layout (default: app.locale and app.fallback_locale)}';

    /**
     * @var string
     */
    protected $description = 'Write a migration that adds the storage of a translation strategy, for review';

    public function handle(SchemaGenerator $generator): int
    {
        try {
            $model = $this->translatableModel();
            $strategy = $this->layout('to');
            $locales = $strategy === 'columns' ? $this->localesOption() : [];
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return 1;
        }

        $stamp = date('Y_m_d_His');
        $class = $generator->className($model, $strategy, str_replace('_', '', $stamp));
        $directory = $this->laravel->databasePath('migrations');
        $path = $directory.DIRECTORY_SEPARATOR.$stamp.'_'.strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $class)).'.php';

        File::ensureDirectoryExists($directory);

        if (File::exists($path)) {
            $this->error(MessageFormatter::format('console.file_exists', ['path' => $path]));

            return 1;
        }

        try {
            $migration = $generator->migration($model, $strategy, $class, $locales);
        } catch (TranslatableException $exception) {
            $this->error($exception->getMessage());

            if ($strategy === 'table') {
                $this->line(MessageFormatter::format('console.create_translation_model_first'));
            }

            return 1;
        }

        File::put($path, $migration);

        if ($strategy === 'table' && $generator->parentKeyColumn($model, $model->getForeignKey()) === null) {
            $this->warn(MessageFormatter::format('console.key_type_unknown', ['column' => $model->getTable().'.'.$model->getKeyName()]));
        }

        $this->info(MessageFormatter::format('console.schema_created', ['path' => $path]));

        return 0;
    }
}
