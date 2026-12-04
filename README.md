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
Without a model argument, `scout:import` and `scout:flush` search the application namespace (`App\`) for searchable models. If your models live elsewhere, list the namespaces and the directories with their classes in the `searchable_namespaces` config:

```php
// config/elasticsearch.php
'searchable_namespaces' => [
    'Domain\\' => base_path('src/Domain'),
    'App\\' => app_path(),
],
```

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

Put each class in its own file. When `scout.queue` is on, the scopes that you give to `DefaultImportSource` are stored in the queued import job. The queue worker loads their classes with Composer, which finds a class by its file name. If a scope class shares a file with another class, or a worker runs an older release without it, the import fails with "The script tried to call a method on an incomplete object".

### Zero downtime reimport
While working in production, to keep your existing search experience available while reimporting your data, you also can use `scout:import` Artisan command:  

`php artisan scout:import`

The command create new temporary index, import all models to it, and then switch to the index and remove old index.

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

The value is not limited to term-level queries. You can pass any ElasticSearch query object, for example a full-text `QueryStringQuery`:

```php

use ONGR\ElasticsearchDSL\Query\FullText\QueryStringQuery;

Product::search()
    ->where('q', new QueryStringQuery('this AND that', [
        'fields' => ['name', 'email'],
    ]));
```

When the value is a query object, the first argument of `->where()` (`'q'` in this example) is ignored, because the query object already knows its fields.

Full list of ElasticSearch queries is in `vendor/handcraftedinthealps/elasticsearch-dsl/src/Query` (`TermLevel`, `FullText`, `Compound`, etc.).

> Note : `->where()` always adds the query to the `filter` context of a [bool](https://www.elastic.co/guide/en/elasticsearch/reference/current/query-dsl-bool-query.html) query
> (or to `must_not` when you use the `!=` operator). ElasticSearch does not calculate a score in these contexts.
> So such a query only filters the hits and never changes their `_score`, and with an empty search string every hit has `_score` 0.

If you need a scored query, use the callback from the [Search](#search) section. The `$body` parameter is the `\ONGR\ElasticsearchDSL\Search` object,
so you can add the query with `addQuery()`:

```php
use ONGR\ElasticsearchDSL\Query\FullText\QueryStringQuery;

$results = Product::search('', function(\Elastic\Elasticsearch\Client $client, $body) {

    $body->addQuery(new QueryStringQuery('this AND that', [
        'fields' => ['name', 'email'],
    ]));

    return $client->search(['index' => 'products', 'body' => $body->toArray()])->asArray();
})->raw();
```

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

The engine builds the result collection with a `HitsIteratorAggregate` taken from the container. You can bind your own class there and put anything you want into the result.

The example below adds highlights to the models.

#### 1. Ask Elasticsearch for highlights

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

Now every hit in the response has a `highlight` key. But `->get()` returns only models, so this data is lost. The next step keeps it.

#### 2. Write your own `HitsIteratorAggregate`

```php
namespace App\Search;

use ArrayIterator;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;

final class HighlightedHitsIteratorAggregate implements HitsIteratorAggregate
{
    private array $results;

    /** @var callable|null */
    private $callback;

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

        // Sort the models in the same order as the hits
        // and copy the highlights to each model.
        $result = collect($hits)->map(function (array $hit) use ($models) {
            $model = $models->get(($hit['_source']['__class_name'] ?? '').'::'.$hit['_id']);

            // The document is in the index, but the model is not in the database.
            if ($model === null) {
                return null;
            }

            $model->highlight = $hit['highlight'] ?? [];

            return $model;
        })->filter()->values()->all();

        return new ArrayIterator($result);
    }
}
```

#### 3. Bind the class in a service provider

```php
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;
use App\Search\HighlightedHitsIteratorAggregate;
...
public function register(): void
{
    $this->app->bind(HitsIteratorAggregate::class, HighlightedHitsIteratorAggregate::class);
}
```

#### 4. Read the highlights

```php
foreach ($products as $product) {
    $product->highlight; // ['title' => ['<em>zonga</em> sneakers']]
}
```

#### Good to know

- The engine creates your class with `makeWith(['results' => ..., 'callback' => ..., 'builder' => ...])`. Keep `$results` and `$callback` as the first two parameters of the constructor. `$builder` is optional, see [Use the search builder](#use-the-search-builder).
- `$callback` is the callback from the Scout `->query()` method. Give it to the `Builder`. If you skip this, eager loading with `->query()` no longer works.
- `$model->highlight = ...` creates a normal model attribute. It appears in `toArray()`, and `save()` tries to write a `highlight` column. To avoid this, declare `public array $highlight = [];` in your model. Then PHP sets a real property, and Eloquent does not see an attribute.
- Aggregations are in `$this->results['aggregations']`. You can read them in the same class. If you need only the raw response, call `->raw()` instead.

#### Use the search builder

The engine also gives your class the Scout builder of the search. To get it, add `?Builder $builder = null` as the third parameter of the constructor. `$builder->model` is the model that you search. The builder also has the `->query()` callback, the `where()` conditions and the other settings of the search.

By default, the class of each model comes from the `__class_name` field of its hit. The class below loads the model that you search instead. Use it when the documents have no `__class_name`, for example because another service writes them, or when you search with a subclass of the imported model and want instances of the subclass.

```php
namespace App\Search;

use ArrayIterator;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;

final class SearchedModelHitsIteratorAggregate implements HitsIteratorAggregate
{
    private array $results;

    private ?Builder $builder;

    public function __construct(array $results, ?callable $callback = null, ?Builder $builder = null)
    {
        $this->results = $results;
        $this->builder = $builder;
    }

    public function getIterator(): ArrayIterator
    {
        $ids = array_column($this->results['hits']['hits'] ?? [], '_id');

        // The builder has the ->query() callback, so eager loading still works.
        $models = $this->builder->model->getScoutModelsByIds($this->builder, $ids)
            ->keyBy(function ($model) {
                return $model->getScoutKey();
            });

        // Sort the models in the same order as the hits.
        // Skip the hits whose model is not in the database.
        $result = collect($ids)
            ->map(function ($id) use ($models) {
                return $models->get($id);
            })
            ->filter()->values()->all();

        return new ArrayIterator($result);
    }
}
```

Bind it in a service provider, as in step 3. This class works with `Model::search()`. With `MixedSearch`, `$builder->model` is not one of your models, so group the hits by `__class_name` as in step 2.

## :free: License
Scout ElasticSearch is an open-sourced software licensed under the [MIT license](LICENSE.md).
