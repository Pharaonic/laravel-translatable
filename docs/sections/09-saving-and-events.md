## Saving & Events

### Transactions

`save()` writes the model and its translations in one transaction on the model's connection. If anything fails, nothing is stored and the changes stay pending on the model, so you can save again.

- **Table**: changed rows are updated, new locales inserted, forgotten locales deleted. When another request inserts the same locale at the same moment, the row it created is updated instead of failing on the unique index.
- **JSON**: the row is locked and read again, and only the changed locales are written, so concurrent writers of other locales or fields are kept.
- **Columns**: only the changed columns are written.

Deadlocks, serialization failures and MariaDB's "Record has changed since last read" (11.6 and later) are retried when the save opened the transaction: it runs up to five times, with a short random pause between runs, then throws `TranslationConflictException`. Inside your own `DB::transaction()` they are thrown to you, because your transaction can no longer succeed: retry the whole transaction. Deleting a model (not a soft delete) deletes its translation rows. A `save()` with no changes writes nothing and doesn't touch `updated_at`.

:::warning One Connection
The transaction is on the model's connection. Keep a table strategy's translation model on the same connection (it inherits the model's when it has none), or its rows are written outside that transaction. The `translatable:migrate` journal in `storage/translatable/migrations` is a file, so a rolled-back chunk can still leave its journal entry; `--resume` handles that.
:::

### Events

| Event | Properties | Dispatched |
| --- | --- | --- |
| `Events\TranslationSet` | `model`, `field`, `locale`, `value`, `previous` | Once per stored field and locale |
| `Events\TranslationRemoved` | `model`, `field`, `locale`, `previous` | Once per removed field and locale |
| `Events\TranslationsMigrated` | `model`, `from`, `to`, `migrationId`, `records` | When `translatable:migrate --apply` finishes |

The translation events wait for the outermost transaction on the model's connection to commit, including your own `DB::transaction()`, and are dropped when it rolls back. A rolled-back savepoint drops only the events of the saves made inside it.

Saving inside `Model::withoutEvents()` (or with a model's event dispatcher unset) dispatches no translation events either.

```php title="app/Providers/EventServiceProvider.php"
use Pharaonic\Laravel\Translatable\Events\TranslationSet;

protected $listen = [
    TranslationSet::class => [
        \App\Listeners\ClearPageCache::class,
    ],
];
```

### Tests with RefreshDatabase

`RefreshDatabase` runs each test inside a transaction that it opens without Laravel's transaction events and never commits. The package does not count it: in a test, the events are dispatched right after a save made outside the test's own transactions, and when the test's outermost `DB::transaction()` commits otherwise, so `Event::assertDispatched()` sees them.

```php title="tests/Feature/PageTest.php"
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Translatable\Events\TranslationSet;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_title_dispatches_its_event(): void
    {
        Event::fake([TranslationSet::class]);

        $page = new Page;
        $page->slug = 'home';
        $page->setTranslation('title', 'en', 'Hello')->save();

        Event::assertDispatched(TranslationSet::class);
    }
}
```

### Turning Events Off

Set `translatable.events` to `false` to dispatch none of the three events. To silence only some changes, wrap them in `withoutTranslationEvents()`, on any translatable model:

```php title="app/Console/Commands/ImportPages.php"
use App\Models\Page;

Page::withoutTranslationEvents(function () use ($rows) {
    foreach ($rows as $row) {
        $page = new Page;
        $page->slug = $row['slug'];
        $page->setTranslations('title', $row['titles'])->save(); // ['en' => '…', 'ar' => '…']
    }
});
```

It returns the callback's result. Scopes nest, the previous state comes back when the callback throws, and a save made inside the scope stays silent even when its transaction commits after the scope ended. Eloquent's own model events and other packages' events are not affected.

### Before Translations Are Saved

`save()` fires the `savingTranslations` model event first, before `saving` and before it collects the staged translations. Translations staged there are written by the same save, so a field derived from another one stays in step. It can't stop the save; use `saving` for that.

```php title="app/Observers/PageObserver.php"
use App\Models\Page;

class PageObserver
{
    public function savingTranslations(Page $page): void
    {
        foreach ($page->getTranslations('title') as $locale => $title) {
            if ($page->getTranslation('summary', $locale) === null) {
                $page->setTranslation('summary', $locale, $title);
            }
        }
    }
}
```

Register it with `Page::observe(PageObserver::class)`, or listen to `eloquent.savingTranslations: App\Models\Page`. Like every model event, it doesn't fire inside `Model::withoutEvents()`.

### Custom Fallbacks

Bind your own `FallbackPolicy` to decide which locales a displayed value may fall back to. `chain()` returns the requested locale first, then its fallbacks in order.

```php title="app/Providers/AppServiceProvider.php"
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Translatable\Contracts\FallbackPolicy;

public function register()
{
    $this->app->singleton(FallbackPolicy::class, function () {
        return new class implements FallbackPolicy {
            public function chain(Model $model, string $field, string $locale): array
            {
                return $locale === 'ar-EG' ? ['ar-EG', 'ar', 'en'] : [$locale, 'en'];
            }
        };
    });
}
```
