<p align="center">
    <h1>Stay with Ukraine</h1>
    <p><a href="https://u24.gov.ua/robots_fight">UNITED24</a> launches the first fundraiser towards terrestrial robotic platforms. Squads of robots will save the lives of our military and civilians. They will become logistics devices, tow trucks, minelayers and deminers, as well as self-destructive robots. They will fight alongside people and for people.

The first robots are already proving their effectiveness on the battlefield. There will be more of them soon. Many more.</p>
  <a href="https://u24.gov.ua/robots_fight">
    <img alt="Support Ukraine" src="https://files.u24.gov.ua/pages/robotsFight/_processed/robots-og-en.jpg" >
  </a>
<!--   <a href="https://github.com/matchish/laravel-scout-elasticsearch">
    <img alt="Scout ElasticSearch" src="https://raw.githubusercontent.com/matchish/laravel-scout-elasticsearch/master/docs/banner.svg?sanitize=true" >
  </a> -->
  
  <img alt="Import progress report" src="https://raw.githubusercontent.com/matchish/laravel-scout-elasticsearch/master/docs/demo.gif" >

  <p align="center">
    <a href="#"><img src="https://github.com/matchish/laravel-scout-elasticsearch/actions/workflows/test-application.yaml/badge.svg" alt="Build Status"></img></a>
    <a href="https://app.codecov.io/gh/matchish/laravel-scout-elasticsearch"><img src="https://codecov.io/gh/matchish/laravel-scout-elasticsearch/branch/coverage-badge/graph/badge.svg" alt="Coverage"></img></a>
    <a href="https://packagist.org/packages/matchish/laravel-scout-elasticsearch"><img src="https://poser.pugx.org/matchish/laravel-scout-elasticsearch/d/total.svg" alt="Total Downloads"></a>
    <a href="https://packagist.org/packages/matchish/laravel-scout-elasticsearch"><img src="https://poser.pugx.org/matchish/laravel-scout-elasticsearch/v/stable.svg" alt="Latest Version"></a>
    <a href="https://packagist.org/packages/matchish/laravel-scout-elasticsearch"><img src="https://poser.pugx.org/matchish/laravel-scout-elasticsearch/license.svg" alt="License"></a>
  </p>
</p>

#### For Laravel Framework < 6.0.0 use [3.x](https://github.com/matchish/laravel-scout-elasticsearch/tree/3.x) branch

The package provides the perfect starting point to integrate
ElasticSearch into your Laravel application. It is carefully crafted to simplify the usage
of ElasticSearch within the [Laravel Framework](https://laravel.com).

It’s built on top of the latest release of [Laravel Scout](https://laravel.com/docs/scout), the official Laravel search
package. Using this package, you are free to take advantage of all of Laravel Scout’s
great features, and at the same time leverage the complete set of ElasticSearch’s search experience.

## :two_hearts: Features  
Don't forget to :star: the package if you like it. :pray:

- Laravel Scout 10.x support
- Laravel Nova support
- [Search amongst multiple models](#search-amongst-multiple-models)
- [**Zero downtime** reimport](#zero-downtime-reimport) - it’s a breeze to import data in production.
- [Eager load relations](#eager-load) - speed up your import.
- Parallel import to make your import as fast as possible (in [alpha version](https://github.com/matchish/laravel-scout-elasticsearch/releases/tag/8.0.0-alpha.3) for now)
- Import all searchable models at once.
- A fully configurable mapping for each model.
- Full power of ElasticSearch in your queries.
## :warning: Requirements

- PHP version >= 8.2
- Laravel Framework version >= 12.0
- Laravel Scout version >= 11.0

| Elasticsearch version | ElasticsearchDSL version |
|-----------------------|--------------------------|
| >= 8.0                | >= 8.0.0                 |
| >= 7.0                | >= 3.0.0                 |
| >= 6.0, < 7.0         | < 3.0.0                  |

## :rocket: Installation

Use composer to install the package:

```
composer require matchish/laravel-scout-elasticsearch
```

Already using version 7? See the [upgrade guide](UPGRADE.md) — for most projects 8.0 is a drop-in upgrade.

Set env variables
```
SCOUT_DRIVER=Matchish\ScoutElasticSearch\Engines\ElasticSearchEngine
```

The package uses `\ElasticSearch\Client` from official package, but does not try to configure it 
beyond connection configuration, so feel free do it in your app service provider. 
But if you don't want to do it right now, 
you can use `Matchish\ElasticSearchServiceProvider` from the package.  
Register the provider, adding to `config/app.php`
```php
'providers' => [
    // Other Service Providers

    \Matchish\ScoutElasticSearch\ElasticSearchServiceProvider::class
],
```
Set `ELASTICSEARCH_HOST` env variable
```
ELASTICSEARCH_HOST=host:port
```
or use commas as separator for additional nodes
```
ELASTICSEARCH_HOST=host:port,host:port
```

You can disable SSL verification by setting the following in your env
```
ELASTICSEARCH_SSL_VERIFICATION=false
```

And publish config example for elasticsearch  
`php artisan vendor:publish --tag config`

## :bulb: Usage

> **Note:** This package adds functionalities to [Laravel Scout](https://github.com/laravel/scout), and for this reason, we encourage you to **read the Scout documentation first**. Documentation for Scout can be found on the [Laravel website](https://laravel.com/docs/scout).

### Index [settings](https://www.elastic.co/guide/en/elasticsearch/reference/current/indices-create-index.html#create-index-settings) and [mappings](https://www.elastic.co/guide/en/elasticsearch/reference/current/indices-create-index.html#mappings)
It is very important to define the mapping when we create an index — an inappropriate preliminary definition and mapping may result in the wrong search results.

To define mappings or settings for index, set config with right value. 

For example if method `searchableAs` returns 
`products` string

Config key for mappings should be  
`elasticsearch.indices.mappings.products`  
Or you you can specify default mappings with config key 
`elasticsearch.indices.mappings.default`

Same way you can define settings

For index `products` it will be  
`elasticsearch.indices.settings.products`  

And for default settings  
`elasticsearch.indices.settings.default`

### Searchable models outside the application namespace
Without a model argument, `scout:import`, `scout:flush` and `scout:import:status` search the application namespace (`App\`) for searchable models. If your models live elsewhere, list the namespaces and the directories with their classes in the `searchable_namespaces` config:

```php
// config/elasticsearch.php
'searchable_namespaces' => [
    'Domain\\' => base_path('src/Domain'),
    'App\\' => app_path(),
],
```

Each key must be the namespace of its directory, the same pair as in the `autoload.psr-4` section of `composer.json`. The class names are built from the key and the file paths: with the config above, `src/Domain/Billing/Invoice.php` must declare `Domain\Billing\Invoice`. A key that is not the namespace of its directory finds no models. For example, `'App\\Models\\' => app_path()` looks for `App\Models\Models\Post` in `app/Models/Post.php`. Write `'App\\Models\\' => app_path('Models')` instead.

When the list is empty, the application namespace and directory are used. A non-empty list replaces them, so keep `'App\\' => app_path()` in it if the application namespace has searchable models too.

Composer must already autoload the classes of each listed namespace. Classes that it cannot load are skipped with no error.

Each entry maps a namespace to one directory. If the same key is written twice, PHP keeps only the last entry, so only its directory is searched.

### Eager load
To speed up import you can eager load relations on import. Add the [`makeAllSearchableUsing`](https://laravel.com/docs/scout#modifying-the-import-query) method of Laravel Scout to your model. `scout:import` uses this method for its import query.

```php
// app/Models/Post.php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Post extends Model
{
    use Searchable;

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->with('comments');
    }
}
```

You can also customize your indexed data when you save models by leveraging the [`toSearchableArray`](https://laravel.com/docs/9.x/scout#configuring-searchable-data) method
provided by Laravel Scout through the `Searchable` trait

#### Example:
```php
class Product extends Model 
{
    use Searchable;

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        $with = [
            'categories',
        ];

        $this->loadMissing($with);

        return $this->toArray();
    }
}
```

This example will make sure the categories relationship gets always loaded on the model when 
saving it.

#### Custom import source
For more control over the import, bind your own `ImportSourceFactory` in a service provider. The factory gets the class name of each searchable model and returns its import source.

```php
// app/Providers/AppServiceProvider.php
namespace App\Providers;

use App\Search\MyImportSourceFactory;
use Illuminate\Support\ServiceProvider;
use Matchish\ScoutElasticSearch\Searchable\ImportSourceFactory;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ImportSourceFactory::class, MyImportSourceFactory::class);
    }
}
```

This factory adds a scope to the import of `Post` only, because other models may not have a `comments` relation:

```php
// app/Search/MyImportSourceFactory.php
namespace App\Search;

use App\Models\Post;
use Matchish\ScoutElasticSearch\Searchable\DefaultImportSource;
use Matchish\ScoutElasticSearch\Searchable\ImportSource;
use Matchish\ScoutElasticSearch\Searchable\ImportSourceFactory;

final class MyImportSourceFactory implements ImportSourceFactory
{
    public static function from(string $className): ImportSource
    {
        $scopes = $className === Post::class ? [new WithCommentsScope()] : [];

        return new DefaultImportSource($className, $scopes);
    }
}
```

```php
// app/Search/WithCommentsScope.php
namespace App\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class WithCommentsScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->with('comments');
    }
}
```

Put each class in its own file. The scopes that you give to `DefaultImportSource` are stored in the queued jobs of the import. This happens when `scout.queue` is on, and always with `--parallel`, because the parallel import runs on queue workers. The queue worker loads their classes with Composer, which finds a class by its file name. If a scope class shares a file with another class, or a worker runs an older release without it, the import fails with "The script tried to call a method on an incomplete object".

### Create the index before the first save
When you save a model and its index does not exist, Elasticsearch creates the index by itself. This index does not use your settings and mappings, and then every `scout:import` fails with `invalid_alias_name_exception`. To prevent this, create the index before the first save:

`php artisan scout:index "App\Models\Product"`

The command uses the settings and the mappings from your config. It fails if the index already exists. The next `scout:import` replaces the index as usual.

If the import already fails, delete the index, create it again and import the models:

```
php artisan scout:delete-index "App\Models\Product"
php artisan scout:index "App\Models\Product"
php artisan scout:import "App\Models\Product"
```

Searches find nothing until the import ends. Run `scout:index` right after `scout:delete-index`, because a save between the two commands creates the wrong index again. `scout:delete-index` deletes only an exact match: the index with this name, or all indices behind the alias with this name.

### Zero downtime reimport
While working in production, to keep your existing search experience available while reimporting your data, you also can use `scout:import` Artisan command:  

`php artisan scout:import`

The command creates new temporary index, imports all models to it, and then switches to the index and remove old index.

### Parallel import
When importing massive amounts of data, you can use the option `--parallel` to speed up the import process.

```bash
php artisan scout:import --parallel
```

How it works:

1. The import reads `MIN` and `MAX` of the partition key and splits the data into many small key ranges. It needs only one cheap query — no scan of the whole table.
2. Every range becomes one queued job in a [job batch](https://laravel.com/docs/queues#job-batching). The jobs run on your queue workers, so parallelism equals the number of workers you run.
3. When a range is done, its job records that in a small Elasticsearch index. The job that records the last range starts the final step: it refreshes the new index and switches the alias atomically — zero downtime, same as a normal import.

The batch shows progress and lets a newer import cancel this one, but it does not decide when the import is complete. Any queue can deliver a job twice — for example after a worker crash, or when the database queue fails to delete a finished job — and the batch counts every delivery. The records count each range once.

#### Requirements

- **The `job_batches` table.** Laravel 11+ ships this migration by default. On older versions run `php artisan queue:batches-table && php artisan migrate`.
- **Queue workers.** Start any amount of workers on your Scout queue; more workers means a faster import:

  ```bash
  php artisan queue:work --queue=scout
  ```
- **A numeric partition key.** Models with an integer primary key work with zero configuration. Any other model (for example with UUID keys) must declare a numeric, indexed, immutable column:

  ```php
  public function searchablePartitionKey(): string
  {
      return 'legacy_id';
  }
  ```

  Rows where the column is `NULL` are imported by a dedicated job, but a non-null column is faster. Do **not** use a mutable column such as `updated_at`: if the value changes during the import, rows can be imported twice or skipped.

#### Behaviour notes

- The command follows the range jobs and shows how many have finished, so you can watch the import progress. It exits after the alias switch, so when it reports success, searches already use the new index. If you would rather start the import and return to the shell immediately, set `scout.queue` — the whole import then runs on a worker.
- If range jobs fail, or the final step fails, the command stops with an error and the alias is **not** switched, so searches keep using the old index.
- Range jobs and the final job set `$tries = 3`, which overrides your worker's `--tries`. Running a job again is safe: it writes the same documents with the same versions, and the same records.
- While an import runs, its records live in an index named after the import's index, for example `products_1791455338-state-0`, with the alias `products_1791455338-state`. The final step deletes it. If an import dies, the next import of the same model deletes what it left behind. If your Elasticsearch user may only use some indices, a permission for `products_*` covers both.
- Starting a new `--parallel` import for an index cancels a still-running one. The superseded import stops with a message and never switches the alias, so only the newest import can publish its index.
- Live model changes during the import are indexed through Scout observers as usual. A change made while an import is running is not overwritten by the import's older copy of the row, and a deleted record does not come back. This relies on the model's `updated_at` column; a model without one keeps the old behaviour, where the last write to arrive wins.
- If your application also writes to the database without Eloquent events, add `--catch-up`. Right before the alias switch, it re-imports rows changed since the import started, and removes rows that stopped being searchable or were soft-deleted. A change counts only when it moved `updated_at` or `deleted_at`. A row deleted outright by raw SQL leaves nothing to read, so catch-up cannot remove it.
- `elasticsearch.parallel.chunks_per_range` (default `8`) controls how much work one job carries: at most `chunks_per_range × scout.chunk.searchable` rows. A range with more rows — for example many rows that share one partition value — is handed on to further jobs in the same batch, so no single job runs long enough to hit your queue's `retry_after` or `--timeout`.

#### Checking an import you are not watching

Whenever you cannot see the progress bar — the import runs on a worker, or you closed the terminal — ask for its status:

```bash
php artisan scout:import:status
```

```
+----------+---------+----------+--------+--------+---------------+
| Index    | Status  | Progress | Ranges | Failed | Started       |
+----------+---------+----------+--------+--------+---------------+
| products | running | 45%      | 9/20   | 0      | 2 minutes ago |
+----------+---------+----------+--------+--------+---------------+
```

The status is one of:

- `running`: some ranges are not imported yet. Progress counts imported ranges, not rows.
- `switching`: every range is imported, and the final step (catch-up, refresh, alias switch) has not finished yet.
- `finished`: searches use the new index.
- `failed`: a range job failed, or the final step failed. The reason is printed below the table, and searches still use the old index.
- `cancelled`: a newer import replaced this one.

The command reads the same records that the import uses to decide that it is complete, so a job that the queue delivers twice does not change what it shows.

Pass a model name to check one index, for example `php artisan scout:import:status "App\Models\Product"`.

Closing the terminal never stops an import. The range jobs are already on the queue, and the alias switch runs on a worker after the last range is imported.

If you use [Laravel Horizon](https://laravel.com/docs/horizon), the same import appears on its Batches screen, named `scout-import:{index}`.

### Search

To be fully compatible with original scout package, this package does not add new methods.  
So how we can build complex queries?
There is two ways.   
By default, when you pass a query to the `search` method, the engine builds a [query_string](https://www.elastic.co/guide/en/elasticsearch/reference/current/query-dsl-query-string-query.html) query, so you can build queries like this

```php
Product::search('(title:this OR description:this) AND (title:that OR description:that)')
```

If it's not enough in your case you can pass a callback to the query builder

```php
$results = Product::search('zonga', function(\Elastic\Elasticsearch\Client $client, $body) {

    $minPriceAggregation = new MinAggregation('min_price');
    $minPriceAggregation->setField('price');
    
    $maxPriceAggregation = new MaxAggregation('max_price');
    $maxPriceAggregation->setField('price');
    
    $brandTermAggregation = new TermsAggregation('brand');
    $brandTermAggregation->setField('brand');

    $body->addAggregation($minPriceAggregation);
    $body->addAggregation($brandTermAggregation);
    
    return $client->search(['index' => 'products', 'body' => $body->toArray()])->asArray();
})->raw();
```

> Note : The callback function will get 2 parameters. First one is `$client` and it is an object of `\Elastic\Elasticsearch\Client` 
> class from [elasticsearch/elasticsearch](https://packagist.org/packages/elasticsearch/elasticsearch) package. 
> And the second one is `$body` which is an object of `\ONGR\ElasticsearchDSL\Search` from 
> [ongr/elasticsearch-dsl](https://packagist.org/packages/handcraftedinthealps/elasticsearch-dsl) package. So, while
> as you can see the example above, `$client->search(....)` method will return an 
> `\Elastic\Elasticsearch\Response\Elasticsearch` object. And you need to use `asArray()` method to get array result. 
> Otherwise, the `HitsIteratorAggregate` class will throw an error. You can check the issue 
> [here](https://github.com/matchish/laravel-scout-elasticsearch/issues/215).

### Conditions ###

Scout supports only 3 conditions: `->where(column, value)` (strict equation), `->whereIn(column, array)` and `->whereNotIn(column, array)`: 

```php
Product::search('(title:this OR description:this) AND (title:that OR description:that)')
    ->where('price', 100)
    ->whereIn('type', ['used', 'like new'])
    ->whereNotIn('type', ['new', 'refurbished']);
```

Since Scout 11.1, `->where()` also accepts an operator: `->where(column, operator, value)`.
The supported operators are `=`, `!=`, `<>`, `>`, `>=`, `<` and `<=`. Any other operator, for example `like`, throws an `InvalidArgumentException`.

```php
Product::search()
    ->where('type', '!=', 'used')
    ->where('price', '>=', 100);
```

With a `null` value, `->where()` checks whether the field has a value. Elasticsearch does not index `null`, so a field with `null` and a missing field are the same.

```php
Product::search()->where('description', null);       // products without a description
Product::search()->where('description', '!=', null); // products with a description
```

For other conditions, you can pass ElasticSearch terms like `RangeQuery` as value to `->where()`:

```php

use ONGR\ElasticsearchDSL\Query\TermLevel\RangeQuery;

Product::search('(title:this OR description:this) AND (title:that OR description:that)')
    ->where('price', new RangeQuery('price', [
        RangeQuery::GTE => 100,
        RangeQuery::LTE => 1000,
    ]));
```

And if you just want to search using RangeQuery without any query_string, you can call the search() method directly and leave the param empty.

```php

use ONGR\ElasticsearchDSL\Query\TermLevel\RangeQuery;

Product::search()
    ->where('price', new RangeQuery('price', [
        RangeQuery::GTE => 100,
    ]));
```

Full list of ElasticSearch terms is in `vendor/handcraftedinthealps/elasticsearch-dsl/src/Query/TermLevel`.

### Limiting returned fields
The `source` option sets which fields Elasticsearch returns in `_source`, for example in `raw()` results.
With `get()`, `paginate()` and `MixedSearch`, keep `__class_name` in the list: the package uses it to find
the model class of each hit. Without it, these methods fail with `Class "" not found`.
Use `['__class_name']` instead of `false`.

```php
Product::search('shoes')
    ->options(['source' => ['title', '__class_name']])
    ->get();
```

### Pagination
The engine supports [Elasticsearch pagination](https://www.elastic.co/guide/en/elasticsearch/reference/current/paginate-search-results.html)
with [Scout Builder pagination](https://laravel.com/docs/11.x/scout#pagination) or by setting page sizes 
and offsets using the `->take($size)` method and `->options(['from' => $from])`.

> Caution : Builder pagination takes precedence over the `take()` and `options()` setting.

For example:

```php
Product::search()
    ->take(20)
    ->options([
        'from' => 20,
    ])
    ->paginate(50);
```
This will return the first 50 results, ignoring the specified offset.

### Search amongst multiple models
You can do it with `MixedSearch` class, just pass indices names separated by commas to the `within` method.
```php
MixedSearch::search('title:Barcelona or to:Barcelona')
    ->within(implode(',', [
        (new Ticket())->searchableAs(),
        (new Book())->searchableAs(),
    ]))
    ->get();
```
In this example you will get collection of `Ticket` and `Book` models where ticket's arrival city or
book title is `Barcelona`

### Working with results

Sometimes you need more than models in the result. For example, the highlighted text or the score of each hit.

#### Score and highlights

Add the `ElasticParams` trait to your model:

```php
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;
use Matchish\ScoutElasticSearch\Traits\ElasticParams;

class Product extends Model
{
    use Searchable, ElasticParams;
}
```

Elasticsearch does not send highlights by default. Add a `Highlight` object to the search body in a callback:

```php
use ONGR\ElasticsearchDSL\Highlight\Highlight;

$products = Product::search('zonga', function (\Elastic\Elasticsearch\Client $client, $body) {
    $highlight = new Highlight();
    $highlight->addField('title');
    $highlight->addField('description');

    $body->addHighlight($highlight);

    return $client->search([
        'index' => (new Product)->searchableAs(),
        'body' => $body->toArray(),
    ])->asArray();
})->get();
```

Now you can read both values from every model:

```php
foreach ($products as $product) {
    $product->getElasticsearchScore();     // 1.4508327
    $product->getElasticsearchHighlight(); // ['title' => ['<em>zonga</em> sneakers']]
}
```

The score is always there. The highlighted text is there only when you ask Elasticsearch for it.

#### Other data from the response

The trait gives you the score and the highlighted text. For anything else, build the result yourself.

The engine builds the result collection with a `HitsIteratorAggregate` taken from the container. You can bind your own class there and put anything you want into the result.

The example below keeps the whole hit on every model:

```php
namespace App\Search;

use ArrayIterator;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;

final class HitsWithRawDataIteratorAggregate implements HitsIteratorAggregate
{
    /** @var array<mixed> */
    private array $results;

    /** @var callable|null */
    private $callback;

    /**
     * @param  array<mixed>  $results
     */
    public function __construct(array $results, ?callable $callback = null)
    {
        $this->results = $results;
        $this->callback = $callback;
    }

    public function getIterator(): ArrayIterator
    {
        $hits = $this->results['hits']['hits'] ?? [];

        // MixedSearch can return hits of different classes.
        // Group them by class and load each group with one query.
        $models = collect($hits)
            ->groupBy('_source.__class_name')
            ->flatMap(function (Collection $classHits, string $class) {
                $model = new $class;
                $model->setKeyType('string');

                $builder = new Builder($model, '');

                // Keep the ->query() callback so eager loading still works.
                if ($this->callback) {
                    $builder->query($this->callback);
                }

                return $model->getScoutModelsByIds($builder, $classHits->pluck('_id')->all())
                    ->keyBy(function ($model) use ($class) {
                        return $class.'::'.$model->getScoutKey();
                    });
            });

        // Sort the models in the same order as the hits.
        $result = collect($hits)->map(function (array $hit) use ($models) {
            $model = $models->get(($hit['_source']['__class_name'] ?? '').'::'.$hit['_id']);

            // The document is in the index, but the model is not in the database.
            if ($model === null) {
                return null;
            }

            // Your class replaces EloquentHitsIteratorAggregate,
            // so fill the ElasticParams trait here as well.
            $model->setElasticsearchScore((float) ($hit['_score'] ?? 0));
            $model->setElasticsearchHighlight($hit['highlight'] ?? []);

            $model->hit = $hit;

            return $model;
        })->filter()->values()->all();

        return new ArrayIterator($result);
    }
}
```

Bind the class in a service provider:

```php
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;
use App\Search\HitsWithRawDataIteratorAggregate;
...
public function register(): void
{
    $this->app->bind(HitsIteratorAggregate::class, HitsWithRawDataIteratorAggregate::class);
}
```

Now every model carries its hit:

```php
foreach ($products as $product) {
    $product->hit['_index'];
    $product->hit['sort'] ?? null;
}
```

#### Good to know

- The engine creates your class with `makeWith(['results' => ..., 'callback' => ...])`. Do not change the constructor signature.
- `$callback` is the callback from the Scout `->query()` method. Give it to the `Builder`. If you skip this, eager loading with `->query()` no longer works.
- Your class replaces `EloquentHitsIteratorAggregate`. The `ElasticParams` trait is filled there, so the score and the highlighted text stay empty until you set them yourself. Remove those two lines if your model does not use the trait.
- `$model->hit = ...` creates a normal model attribute. It appears in `toArray()`, and `save()` tries to write a `hit` column. To avoid this, declare `public array $hit = [];` in your model. Then PHP sets a real property, and Eloquent does not see an attribute.
- Aggregations are in `$this->results['aggregations']`. You can read them in the same class. If you need only the raw response, call `->raw()` instead.

## :free: License
Scout ElasticSearch is an open-sourced software licensed under the [MIT license](LICENSE.md).
