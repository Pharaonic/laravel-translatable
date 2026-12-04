<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Console\Concerns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Pharaonic\Laravel\Translatable\Data\MigrationReport;
use Pharaonic\Laravel\Translatable\Migration\Journal;
use Pharaonic\Laravel\Translatable\Resolution\StrategyResolver;
use Pharaonic\Laravel\Translatable\Support\MessageFormatter;

/**
 * @internal
 */
trait InteractsWithTranslatableModels
{
    protected function translatableModel(): Model
    {
        $class = $this->argument('model');

        if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            throw new InvalidArgumentException(MessageFormatter::format('exceptions.not_a_model_class'));
        }

        $model = new $class;

        if (! method_exists($model, 'translationPatch')) {
            throw new InvalidArgumentException(MessageFormatter::format('exceptions.trait_missing', ['model' => $class]));
        }

        return $model;
    }

    protected function layout(string $option): string
    {
        $value = $this->option($option);

        if (! is_string($value) || ! in_array($value, StrategyResolver::STRATEGIES, true)) {
            throw new InvalidArgumentException(MessageFormatter::format('exceptions.invalid_strategy_option', ['option' => $option, 'strategies' => implode(', ', StrategyResolver::STRATEGIES)]));
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    protected function listOption(string $option): array
    {
        $value = $this->option($option);

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''));
    }

    protected function journal(): Journal
    {
        return new Journal($this->laravel->storagePath().DIRECTORY_SEPARATOR.'translatable'.DIRECTORY_SEPARATOR.'migrations');
    }

    protected function printReport(MigrationReport $report): int
    {
        if ($this->option('json') === true) {
            $this->line((string) json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['', ''], [
                [MessageFormatter::format('console.model'), $report->model],
                [MessageFormatter::format('console.from_to'), $report->from.' → '.$report->to],
                [MessageFormatter::format('console.status'), $report->status],
                [MessageFormatter::format('console.migration_id'), $report->migrationId ?? '-'],
                [MessageFormatter::format('console.records'), (string) $report->records],
                [MessageFormatter::format('console.values'), (string) $report->values],
                [MessageFormatter::format('console.changed'), (string) $report->changed],
                [MessageFormatter::format('console.mismatches'), (string) $report->mismatches],
            ]);

            foreach ($report->issues as $issue) {
                $this->error($issue);
            }

            foreach ($report->samples as $sample) {
                $this->line((string) json_encode($sample, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        return $report->successful() ? 0 : 1;
    }
}
