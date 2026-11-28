<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Book;
use App\Product;
use Illuminate\Support\Facades\Artisan;
use Matchish\ScoutElasticSearch\ElasticSearch\Params\Bulk;
use Matchish\ScoutElasticSearch\ElasticSearch\Params\Indices\Refresh;
use Tests\IntegrationTestCase;

final class FlushCommandTest extends IntegrationTestCase
{
    public function test_clear_index(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = rand(1, 5);

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);
        $params = new Bulk();
        $params->index(Product::all());
        $this->elasticsearch->bulk($params->toArray());
        $this->elasticsearch->indices()->refresh((new Refresh('products'))->toArray());
        Artisan::call('scout:flush');

        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new \stdClass(),
                ],
            ],
        ];

        $response = $this->elasticsearch->search($params);
        $this->assertEquals(0, $response['hits']['total']['value']);
    }

    public function test_clear_the_indices_of_the_configured_namespaces(): void
    {
        $this->app['config']->set('elasticsearch.searchable_namespaces', [
            'Tests\\Fixtures\\Domain\\' => dirname(__DIR__).'/Fixtures/Domain',
        ]);

        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $booksAmount = rand(1, 5);

        factory(Product::class, rand(1, 5))->create();
        factory(Book::class, $booksAmount)->create();

        Product::setEventDispatcher($dispatcher);
        // A Bulk keeps one document per key, and products and books have the same keys.
        foreach ([Product::all(), Book::all()] as $searchables) {
            $params = new Bulk();
            $params->index($searchables);
            $this->elasticsearch->bulk($params->toArray());
        }
        $this->elasticsearch->indices()->refresh((new Refresh('products'))->toArray());
        $this->elasticsearch->indices()->refresh((new Refresh('books'))->toArray());
        Artisan::call('scout:flush');

        $this->assertEquals(0, $this->elasticsearch->count(['index' => 'products'])['count']);
        // App\Book is outside the configured namespace.
        $this->assertEquals($booksAmount, $this->elasticsearch->count(['index' => 'books'])['count']);
    }
}
