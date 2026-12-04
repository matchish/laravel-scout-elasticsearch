<?php

declare(strict_types=1);

namespace Tests\Integration\Engines;

use App\Product;
use Elastic\Elasticsearch\ClientBuilder;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Artisan;
use Matchish\ScoutElasticSearch\ElasticSearch\Config\Config;
use Matchish\ScoutElasticSearch\Engines\ElasticSearchEngine;
use Psr\Http\Message\ResponseInterface;
use Tests\IntegrationTestCase;

/**
 * A model can change before its index exists. Elasticsearch would then
 * create an index by itself: without the config, and with the name that
 * scout:import needs for its alias.
 */
final class MissingIndexTest extends IntegrationTestCase
{
    public function test_first_save_creates_the_index_with_the_configured_mappings(): void
    {
        $product = factory(Product::class)->create();

        $this->assertTrue(
            $this->elasticsearch->exists(['index' => 'products', 'id' => (string) $product->getKey()])->asBool()
        );
        $mappings = current($this->elasticsearch->indices()->getMapping(['index' => 'products'])->asArray());
        $this->assertSame('keyword', $mappings['mappings']['properties']['type']['type']);
    }

    public function test_import_works_after_the_first_save(): void
    {
        factory(Product::class)->create();
        Product::withoutSyncingToSearch(fn () => factory(Product::class, 3)->create());

        Artisan::call('scout:import', ['searchable' => [Product::class]]);

        $this->assertSame(4, $this->elasticsearch->count(['index' => 'products'])->asArray()['count']);
    }

    public function test_save_works_when_another_process_creates_the_index_at_the_same_moment(): void
    {
        $products = Product::withoutSyncingToSearch(fn () => factory(Product::class, 2)->create());
        $answers = 0;
        $handler = HandlerStack::create();
        $handler->push(Middleware::mapResponse(function (ResponseInterface $response) use (&$answers) {
            // The first answer says that the index is missing. The other
            // process creates it before this one can react.
            if (++$answers === 1) {
                Artisan::call('scout:index', ['name' => Product::class]);
            }

            return $response;
        }));
        $client = ClientBuilder::create()
            ->setHosts(Config::hosts())
            ->setHttpClient(new HttpClient(['handler' => $handler]))
            ->build();

        (new ElasticSearchEngine($client))->update($products);

        $this->elasticsearch->indices()->refresh(['index' => 'products']);
        $this->assertSame(2, $this->elasticsearch->count(['index' => 'products'])->asArray()['count']);
    }

    public function test_save_names_the_repair_when_an_index_blocks_the_alias(): void
    {
        $this->elasticsearch->indices()->create(['index' => 'products']);

        $this->expectExceptionMessage('php artisan scout:delete-index products');

        factory(Product::class)->create();
    }

    public function test_delete_before_the_first_save_creates_no_index(): void
    {
        $product = Product::withoutSyncingToSearch(fn () => factory(Product::class)->create());

        $product->delete();

        $this->assertFalse($this->elasticsearch->indices()->exists(['index' => 'products'])->asBool());
    }
}
