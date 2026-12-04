<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Product;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Artisan;
use ONGR\ElasticsearchDSL\Search;
use Tests\IntegrationTestCase;

final class ElasticSearchEngineTest extends IntegrationTestCase
{
    public function test_pass_empty_response(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);
        factory(Product::class, $productsAmount)->states(['iphone'])->create();
        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');

        $results = Product::search('Quia', static function ($client, $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()])->asArray();
        })->raw();

        $this->assertIsArray($results);
        $this->assertEmpty($results['hits']['hits']);
    }

    public function test_pass_with_response(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);
        factory(Product::class, $productsAmount)->states(['iphone'])->create();
        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');

        $results = Product::search('iphone', static function ($client, $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()])->asArray();
        })->raw();

        $this->assertIsArray($results);
        $this->assertNotEmpty($results['hits']['hits']);
    }

    public function test_get_with_a_callback_that_returns_the_response(): void
    {
        $iphones = $this->importIphonesAndKindles();

        $results = Product::search('iphone', static function (Client $client, Search $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()]);
        })->get();

        $this->assertEqualsCanonicalizing($iphones->modelKeys(), $results->modelKeys());
    }

    public function test_paginate_with_a_callback_that_returns_the_response(): void
    {
        $iphones = $this->importIphonesAndKindles();

        $page = Product::search('iphone', static function (Client $client, Search $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()]);
        })->paginate(2);

        $this->assertSame($iphones->count(), $page->total());
        $this->assertCount(2, $page->items());
        $this->assertContainsOnlyInstancesOf(Product::class, $page->items());
    }

    public function test_simple_paginate_with_a_callback_that_returns_the_response(): void
    {
        $this->importIphonesAndKindles();

        $page = Product::search('iphone', static function (Client $client, Search $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()]);
        })->simplePaginate(2);

        $this->assertTrue($page->hasMorePages());
        $this->assertCount(2, $page->items());
        $this->assertContainsOnlyInstancesOf(Product::class, $page->items());
    }

    public function test_cursor_with_a_callback_that_returns_the_response(): void
    {
        $iphones = $this->importIphonesAndKindles();

        $results = Product::search('iphone', static function (Client $client, Search $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()]);
        })->cursor();

        $this->assertEqualsCanonicalizing($iphones->modelKeys(), $results->map->getKey()->all());
    }

    public function test_raw_returns_the_response_that_the_callback_returns(): void
    {
        $iphones = $this->importIphonesAndKindles();

        $results = Product::search('iphone', static function (Client $client, Search $body) {
            return $client->search(['index' => 'products', 'body' => $body->toArray()]);
        })->raw();

        $this->assertInstanceOf(Elasticsearch::class, $results);
        $this->assertSame($iphones->count(), $results['hits']['total']['value']);
    }

    /**
     * @return Collection<int, Product>
     */
    private function importIphonesAndKindles(): Collection
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $iphones = factory(Product::class, random_int(3, 5))->states(['iphone'])->create();
        factory(Product::class, random_int(1, 3))->states(['kindle'])->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');

        return $iphones;
    }
}
