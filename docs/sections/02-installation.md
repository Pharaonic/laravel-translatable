## Installation

Install the package with Composer. Laravel discovers the service provider automatically.

### Requirements

- PHP 8.3, 8.4, 8.5 or 8.6
- Laravel 13.0 or newer within 13.x
- A database supported by Laravel: SQLite, MySQL, MariaDB or PostgreSQL

### Composer Installation

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-translatable
```

### Publish Configuration

Publishing the config is optional. Without it, every model uses the table strategy unless it says otherwise.

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=translatable-config
```

This creates `config/translatable.php`.

### Publish Stubs

Publish the stubs only if you want to change the files `make:translatable` generates.

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=translatable-stubs
```

The stubs are copied to `stubs/translatable`, and the published copies are used instead of the package's.

### Publish Translations

Publish the message files only if you want to change the package's English or Arabic messages, or add a language.

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=translatable-translations
```

They are copied to `lang/vendor/translatable`.

:::info Publish Tags
Each resource has its own tags: `translatable-config` or `pharaonic-config`, `translatable-stubs` or `pharaonic-stubs`, and `translatable-translations` or `pharaonic-translations`. `--tag=laravel-translatable` (or `--tag=pharaonic`) publishes all three.
:::

:::success Installation Complete
You're all set! Run `php artisan make:translatable Post -m` to create a translatable model with its migrations.
:::
