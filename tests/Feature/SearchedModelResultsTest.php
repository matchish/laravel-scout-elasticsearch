<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Library\SearchedModelHitsIteratorAggregate;
use App\Product;
use Illuminate\Support\Facades\Artisan;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;
use Tests\Fixtures\ProductSubclass;
use Tests\IntegrationTestCase;

/**
 * Covers the example in the "Use the search builder" section of the README.
 */
final class SearchedModelResultsTest extends IntegrationTestCase
{
    public function test_custom_hits_iterator_aggregate_loads_documents_without_class_name(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        collect([32, 15, 45, 22])->each(function (int $price) {
            factory(Product::class)->state('iphone')->create(['price' => $price]);
        });
        factory(Product::class, rand(1, 3))->state('kindle')->create();

        Product::setEventDispatcher($dispatcher);

        // Another service writes the documents, so they have no __class_name.
        Product::all()->each(function (Product $product) {
            $this->elasticsearch->index([
                'index' => $product->searchableAs(),
                'id' => (string) $product->getScoutKey(),
                'body' => ['title' => $product->title, 'price' => $product->price],
            ]);
        });
        $this->elasticsearch->indices()->refresh(['index' => (new Product)->searchableAs()]);

        $this->app->bind(HitsIteratorAggregate::class, SearchedModelHitsIteratorAggregate::class);

        $products = Product::search('iphone')->orderBy('price', 'desc')->get();

        $this->assertContainsOnlyInstancesOf(Product::class, $products);
        $this->assertEquals([45, 32, 22, 15], $products->pluck('price')->all());
    }

    public function test_custom_hits_iterator_aggregate_loads_the_searched_subclass(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $iphonesAmount = rand(2, 5);
        factory(Product::class, $iphonesAmount)->state('iphone')->create();
        factory(Product::class, rand(1, 3))->state('kindle')->create();

        Product::setEventDispatcher($dispatcher);

        // The documents get the __class_name of Product.
        Artisan::call('scout:import');

        $this->app->bind(HitsIteratorAggregate::class, SearchedModelHitsIteratorAggregate::class);

        $products = ProductSubclass::search('iphone')->get();

        $this->assertCount($iphonesAmount, $products);
        $this->assertContainsOnlyInstancesOf(ProductSubclass::class, $products);
    }
}
