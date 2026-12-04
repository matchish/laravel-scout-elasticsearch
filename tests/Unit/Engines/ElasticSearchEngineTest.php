<?php

namespace Tests\Unit\Engines;

use App\Library\SearchedModelHitsIteratorAggregate;
use App\Product;
use Elastic\Elasticsearch\Client;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;
use Matchish\ScoutElasticSearch\Engines\ElasticSearchEngine;
use Tests\TestCase;

class ElasticSearchEngineTest extends TestCase
{
    public function test_map_ids()
    {
        $sut = new ElasticSearchEngine(app(Client::class));
        $ids = $sut->mapIds(['hits' => ['hits' => [['_id' => 1], ['_id' => 15]]]]);

        $this->assertEquals([1, 15], $ids->all());
    }

    public function test_pass_query_to_callback_before_executing()
    {
        $builder = new Builder(new Product(), 'zonga');
        $spy = new \stdClass();
        $builder->query(function ($query) use ($spy) {
            $spy->executed = true;

            return $query;
        });
        $engine = new ElasticSearchEngine(app(Client::class));
        $engine->map($builder, [
            'hits' => [
                'hits' => [
                    [
                        '_id' => 1, '_source' => [
                            '__class_name' => Product::class,
                        ], ],
                    [
                        '_id' => 2, '_source' => [
                            '__class_name' => Product::class,
                        ], ],
                ],
                'total' => 2,
            ], ], new Product());
        $this->assertTrue($spy->executed);
    }

    public function test_pass_the_builder_to_the_hits_iterator_aggregate()
    {
        $this->app->bind(HitsIteratorAggregate::class, SearchedModelHitsIteratorAggregate::class);
        $ids = Product::withoutSyncingToSearch(function () {
            return factory(Product::class, 3)->create()->modelKeys();
        });
        $ids = array_reverse($ids);
        // Without __class_name, only the builder tells which model was searched.
        $hits = array_map(function ($id) {
            return ['_id' => (string) $id, '_source' => []];
        }, $ids);
        $results = ['hits' => ['hits' => $hits, 'total' => count($hits)]];
        $engine = new ElasticSearchEngine(app(Client::class));

        $models = $engine->map(new Builder(new Product(), 'zonga'), $results, new Product());

        $this->assertContainsOnlyInstancesOf(Product::class, $models);
        $this->assertSame($ids, $models->modelKeys());
    }
}
