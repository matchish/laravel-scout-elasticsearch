# Upgrade guide

## From 7.x to 8.0

**For most projects this is a drop-in upgrade.** Update the package and you are done:

```bash
composer require matchish/laravel-scout-elasticsearch:^8.0
```

Nothing was dropped from the requirements. Version 8.0 *adds* support for PHP 8.2 and Laravel Scout 11, so every project that runs 7.x can run 8.0.

You only need to act in the four cases below. The first three are advanced features, and each fix is one line of code. The fourth is an index that you replace with two commands.

### 1. You wrote your own `HitsIteratorAggregate`

Only relevant if you bound a custom class to read extra data from results (aggregations, highlights), as described in the "Custom results" section of the README.

The interface now declares a return type on `getIterator()`. PHP requires your class to declare the same type.

```php
// Before
public function getIterator()
{
    return $this->hits;
}

// After
public function getIterator(): \Traversable
{
    return $this->hits;
}
```

Without this change PHP stops with a fatal error when the class is loaded. On PHP 8.1 and newer your class already produced a deprecation warning about this, so the new type only makes the requirement explicit.

### 2. You wrote your own `ImportSource` class

Only relevant if you have a class that implements `ImportSource` directly. If your `ImportSourceFactory` returns `new DefaultImportSource(...)`, as in the README's [custom import source](README.md#custom-import-source) example, you do not need to change anything.

The interface changed:

- `chunked()` now returns `?ImportSource` instead of a `Collection`.
- Three methods were added: `setChunkScope()`, `getTotalChunks()`, `getChunkSize()`.

The simplest fix is to extend `DefaultImportSource` and override only what you need. If you keep your own implementation, copy the method signatures from [`src/Searchable/ImportSource.php`](src/Searchable/ImportSource.php).

To use the new parallel import with a custom source, also implement [`Partitionable`](src/Searchable/Partitionable.php), which exposes the query so it can be split into ranges.

### 3. You set `elasticsearch.searchable_namespaces`

Only relevant if you use this config, added in 7.15.0, so that `scout:import` and `scout:flush` find models outside the application namespace.

In 8.0 each key must be the namespace of its directory, the same pair as in the `autoload.psr-4` section of `composer.json`, because the class names are built from the key and the file paths. In 7.x the key only filters the class names that are read from the files, so there a key that is not the namespace of its directory still works. In 8.0 such a key finds no models, and `scout:import` imports nothing, without an error.

```php
// config/elasticsearch.php
// Before: works in 7.x, but finds no models in 8.0
'searchable_namespaces' => ['App\\Models\\' => app_path()],

// After: works in both versions
'searchable_namespaces' => ['App\\Models\\' => app_path('Models')],
```

### 4. You never ran `scout:import`

Only relevant if you save models but never ran `scout:import` for them, or if `scout:import` fails with `invalid_alias_name_exception`.

In 7.x, Elasticsearch creates an index by itself when a model is saved before the first import. This index has the name that the package needs for its alias. In 8.0 the first save creates the right index, but it does not replace an index that you already have. So every save of the model fails, with an error that names the index, until you replace it:

```bash
php artisan scout:delete-index "App\Models\Product"
php artisan scout:import "App\Models\Product"
```

Searches fail or find nothing until the import ends.

### If you tested the 8.0 alpha releases

The alpha versions had a different parallel import. It was rebuilt before the stable release.

- The `tracked_jobs` table is no longer used. You may drop it with your own migration (`Schema::dropIfExists('tracked_jobs')`). **Do not drop it** if you also use the `mateusjunges/laravel-trackable-jobs` package — that package stores its own data in a table with the same name.
- Remove the `elasticsearch.tracked_jobs` section from `config/elasticsearch.php`.
- Remove the `scout.chunk.handlers` setting and stop running one worker per `elasticsearch-parallel-N` queue. The new import uses a single queue, so run several workers on that one queue instead.
- Remove the `elasticsearch.queue.name` setting and the `SCOUT_QUEUE_NAME` variable from your `.env` file. They named the prefix of those per-worker queues. Range jobs now run on the queue the model already uses for Scout, which you set with `scout.queue`.
- Parallel import now needs Laravel's standard `job_batches` table. Laravel 11 and newer ship it by default. On older versions run:

  ```bash
  php artisan queue:batches-table
  php artisan migrate
  ```

### New in 8.0

Nothing here is required, but these are worth knowing:

- `scout:import --parallel` imports with many workers at once. See [docs/parallel-import.md](docs/parallel-import.md).
- `scout:import --parallel --catch-up` re-imports rows that changed while the import was running, for applications that write to the database without Eloquent events.
- Models without an integer primary key can join the parallel import by adding a `searchablePartitionKey()` method that returns the name of a numeric, indexed column.
