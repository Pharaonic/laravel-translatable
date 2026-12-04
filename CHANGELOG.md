# Changelog

All notable changes to this project are documented here.

## 13.3.0 - 2026-12-04

### Added

- Supports PHP 8.6.

### Changed

- A save that keeps hitting a deadlock, a serialization failure, a locked SQLite database or MariaDB's "Record has changed since last read" (error 1020) now runs its transaction up to five times instead of three, with a short, growing, random pause between runs so racing writers stop colliding. It then throws `TranslationConflictException`, as before.

### Fixed

- In an application's tests that use `RefreshDatabase`, the translation events waited for the transaction it opens around each test, which never commits, so `Event::fake()` never saw them. That transaction no longer counts: the events are dispatched as if it were not there.

## 13.2.0 - 2026-12-04

### Added

- The `translatable.events` option (default `true`) turns off `TranslationSet`, `TranslationRemoved` and `TranslationsMigrated`.
- `Model::withoutTranslationEvents(callable $callback)` suppresses them for the changes made in the callback, even when their transaction commits after it returned. Scopes nest and restore the previous state when the callback throws.
- English and Arabic translations of every exception message and Artisan output line, under the `translatable` namespace, published with the `translatable-translations` and `pharaonic-translations` tags.
- The `pharaonic-config` tag for the configuration, and the `pharaonic`, `laravel-translatable` and `pharaonic-stubs` tags for the stubs.

### Fixed

- Saving inside `Model::withoutEvents()` dispatched the translation events, although the documentation said it dispatched none.
- MariaDB 11.6+ "Record has changed since last read" (error 1020) is retried like a deadlock when the save opened the transaction, and thrown to the caller inside a caller's transaction.
- Save conflicts are recognized from the driver's SQLSTATE and error code instead of the exception message, which contains the bindings: a saved value quoting a conflict message no longer makes an unrelated failure retried.

### Changed

- Translation events still wait for the outermost commit and are dropped on rollback, now through the package's own transaction tracking instead of Laravel's transaction manager, so every line behaves alike.
- Every PHP file declares `strict_types`, including the generated model and migration stubs.
- `illuminate/container` and `illuminate/events` are required directly, because the code uses them.
- The upgrade guide is the last docs section (`#upgrade-guide`) and links this changelog.

### Behavior Changes from 13.1.x

- `Model::withoutEvents()` suppression as listed under Fixed.
- Exception messages and command output follow the application locale; English stays the default and the fallback.

## 13.1.0 - 2026-11-29

### Added

- The `savingTranslations` model event, fired at the start of `save()`, before `saving` and before the staged translations are collected. Translations a listener or observer stages are written by that same save, on every strategy. It cannot stop the save. Observers handle it with a `savingTranslations()` method.
- `isTranslatableField(string $field)`: whether a field is one of the model's translated fields.

## 13.0.3 - 2026-11-20

### Changed

- The AI Ready badge in the docs and on the pharaonic.dev package page uses the violet of the docs' tip alert.

## 13.0.2 - 2026-11-19

### Changed

- The package page on pharaonic.dev is titled "Laravel Translatable" instead of "Laravel Laravel Translatable".
- The test suite runs on Pest.

## 13.0.1 - 2026-11-19

### Changed

- The Composer description names the three storage strategies instead of the 2.x wording.

## 13.0.0 - 2026-11-19

The 10.0.0 release for Laravel 13: the same code, API and changes as 6.0.0 and 10.0.0 below, including the Laravel Boost resources.

### Compatibility

- Laravel 13 on PHP 8.3, 8.4 and 8.5. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 12.0.0 - 2026-11-19

The 10.0.0 release for Laravel 12: the same code, API and changes as 6.0.0 and 10.0.0 below, including the Laravel Boost resources.

### Compatibility

- Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 11.0.0 - 2026-11-19

The 10.0.0 release for Laravel 11: the same code, API and changes as 6.0.0 and 10.0.0 below, including the Laravel Boost resources.

### Compatibility

- Laravel 11 on PHP 8.2, 8.3 and 8.4. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 10.0.0 - 2026-11-19

The 6.0.0 redesign for Laravel 10: the same code, API and changes as 6.0.0 below.

### Added

- Laravel Boost resources: a `resources/boost/guidelines/core.blade.php` guideline and a `translatable-development` skill, installed into your coding agent by `php artisan boost:install`.

### Compatibility

- Laravel 10 on PHP 8.1, 8.2 and 8.3. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 9.0.0 - 2026-11-19

The 6.0.0 redesign for Laravel 9: the same code, API and changes as 6.0.0 below.

### Compatibility

- Laravel 9.33+ on PHP 8.0, 8.1 and 8.2. The package requires the `illuminate/*` components it uses instead of `laravel/framework`. 9.33 is the first Laravel 9 release whose Carbon works on PHP 8.2.

## 8.0.0 - 2026-11-19

The 6.0.0 redesign for Laravel 8: the same code, API and changes as 6.0.0 below.

### Compatibility

- Laravel 8.75+ on PHP 8.0 and 8.1. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 7.0.0 - 2026-11-19

The 6.0.0 redesign for Laravel 7: the same code, API and changes as 6.0.0 below.

### Compatibility

- Laravel 7.30+ on PHP 8.0. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.

## 6.0.0 - 2026-11-19

A redesign with three storage strategies behind one API. The table strategy is the default and keeps the 2.x storage. 2.x applications follow `UPGRADING.md`.

### Added

- Three strategies, one per model: `table` (a translation model and a real `HasMany` relation), `json` (one JSON column per field) and `columns` (one column per field and locale). A model chooses one with the `TableTranslatable`, `JsonTranslatable` or `ColumnsTranslatable` marker interface, or inherits `config('translatable.strategy')`, `table` by default. Invalid or conflicting choices throw `InvalidTranslationStrategyException` or `ConflictingTranslationStrategiesException`.
- `config/translatable.php` with one key, `strategy`. Locales come from `app.locale` and `app.fallback_locale`. The json strategy stores a field in the JSON column of the same name; the columns strategy stores it in `{field}_{locale}` columns and takes its locales from the table.
- Field definitions as a `$translatables` list, or with types and required fields through `translatable(): array`: `string`, `int`, `float`, `bool`, `array`, `object`, `date`, `datetime`, and custom casts on Laravel 7+. Typed fields reject lossy values.
- Reading: `getTranslation()`, `getTranslations()`, `getTranslationsForLocale()`, `getTranslatedLocales()`, `resolveTranslation()` (a `ResolvedTranslation` with the resolved locale and whether it fell back) and `getTranslationOrFail()`.
- Writing: `setTranslation()`, `setTranslations()`, `fillTranslations()`, `forgetTranslation()`, `forgetTranslations()`, and translated fields as attributes for the current locale.
- Completeness: `hasCompleteTranslation()`, `missingTranslations()` and `translationProgress()`.
- Dirty tracking: `getDirtyTranslations()`, `isTranslationDirty()`, `getTranslationChanges()` and `wasTranslationChanged()`.
- Scopes: `whereHasTranslation()`, `whereMissingTranslation()`, `whereTranslationIn()`, `whereTranslationNotIn()`, `whereTranslationProgress()`, `orderByTranslation()` (missing values last, optional fallback order) and `withTranslations()`, with the same results under every strategy on SQLite, MySQL, MariaDB and PostgreSQL.
- A `LocaleTranslation` proxy returned by `translate()` for the json and columns strategies.
- `TranslationSet`, `TranslationRemoved` and `TranslationsMigrated` events, dispatched after the save's transaction commits.
- A `FallbackPolicy` contract for custom fallback chains.
- `translatable:inspect`, `translatable:make-schema`, `translatable:migrate`, `translatable:verify` and `translatable:rollback`: dry-run by default, resumable, journaled copies between any two strategies that never change the source.

### Changed

- `save()` stores the model and its translations in one transaction, retries deadlocks, and keeps the changes pending when it fails.
- JSON translations are patched after a row lock and a fresh read, and the columns strategy writes only changed columns, so concurrent writers of other locales or fields are kept. The table strategy updates the row a concurrent writer created instead of failing on the unique index.
- `$model->title` reads the current locale on every access and is no longer copied into the raw attributes. Setting it stores the translation.
- The translations payload only accepts translated fields and follows mass-assignment rules; `$fillable` is no longer changed.
- `translated($locale)` needs at least one present field, and `translated()` without a locale filters by the current locale instead of only eager loading; `whereTranslation()` no longer applies its operator to the locale and only accepts known operators.
- `translateOrDefault()` falls back to `app.fallback_locale`; the legacy `Pharaonic.translatable.default` is no longer read.
- `make:translatable` renders publishable stubs (`translatable-stubs`), takes `--table`, `--json` or `--columns` (the configured default without one) and `-m` for `--migrations`, never overwrites files and exits `0` on success.
- Commands are registered only in the console.

### Fixed

- A `save()` after loading the translations no longer deletes the stored translations missing from the payload (introduced on `main` after 2.0.0, never released).
- Setting a translated attribute is no longer discarded on save.
- A failed translation write no longer leaves the model row saved.

### Deprecated

- `$translatableAttributes`, renamed to `$translatables`. It is still read when a model has no `$translatables`.

### Removed

- The `Traits\Actions` and `Traits\Scopes` traits, merged into `Translatable`.
- The protected `getTranslation(?string $locale)` method.
- Publishing `config/Pharaonic/translatable.php`.

### Compatibility

- Laravel 6.20+ on PHP 8.0. The package requires the `illuminate/*` components it uses instead of `laravel/framework`.
