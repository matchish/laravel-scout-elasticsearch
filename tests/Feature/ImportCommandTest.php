<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Book;
use App\BookWithCustomKey;
use App\Post;
use App\Product;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Matchish\ScoutElasticSearch\Jobs\Import;
use Matchish\ScoutElasticSearch\Jobs\QueueableJob;
use stdClass;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Fixtures\PostWithPublicImportQuery;
use Tests\Fixtures\PostWithVoidImportQuery;
use Tests\IntegrationTestCase;

final class ImportCommandTest extends IntegrationTestCase
{
    public function test_import_entities(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);

        factory(Product::class, $productsAmount)->create();

        $productsUnsearchableAmount = random_int(1, 5);
        factory(Product::class, $productsUnsearchableAmount)->states(['archive'])->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            'searchable' => [Product::class],
        ]);
        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_entities_in_queue(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);

        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);
        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');
        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_entities_in_parallel(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);

        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);
        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            '--parallel' => true,
        ]);
        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_entities_in_parallel_with_catch_up(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);

        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);
        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            '--parallel' => true,
            '--catch-up' => true,
        ]);
        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_all_pages(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = 10;

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');
        $params = [
            'index' => (new Product())->searchableAs(),
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_all_pages_in_parallel(): void
    {
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = 10;

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            '--parallel' => true,
        ]);
        $params = [
            'index' => (new Product())->searchableAs(),
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
    }

    public function test_import_with_custom_key_all_pages(): void
    {
        $this->app['config']['scout.key'] = 'title';

        $dispatcher = BookWithCustomKey::getEventDispatcher();
        BookWithCustomKey::unsetEventDispatcher();

        $booksAmount = 10;

        factory(BookWithCustomKey::class, $booksAmount)->create();

        BookWithCustomKey::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            'searchable' => BookWithCustomKey::class,
        ]);
        $params = [
            'index' => (new BookWithCustomKey())->searchableAs(),
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($booksAmount, $response['hits']['total']['value']);
    }

    public function test_import_with_custom_key_all_pages_in_parallel(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);
        $this->app['config']['scout.key'] = 'title';

        $dispatcher = BookWithCustomKey::getEventDispatcher();
        BookWithCustomKey::unsetEventDispatcher();

        $booksAmount = 10;

        factory(BookWithCustomKey::class, $booksAmount)->create();

        BookWithCustomKey::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            'searchable' => BookWithCustomKey::class,
            '--parallel' => true,
        ]);
        $params = [
            'index' => (new BookWithCustomKey())->searchableAs(),
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($booksAmount, $response['hits']['total']['value']);
    }

    public function test_import_the_searchables_of_the_configured_namespaces(): void
    {
        $this->app['config']->set('elasticsearch.searchable_namespaces', [
            'Tests\\Fixtures\\Domain\\' => dirname(__DIR__).'/Fixtures/Domain',
        ]);

        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');
        $params = [
            'index' => 'products',
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];
        $response = $this->elasticsearch->search($params);
        $this->assertEquals($productsAmount, $response['hits']['total']['value']);
        $this->assertFalse($this->elasticsearch->indices()->exists(['index' => 'books'])->asBool(), 'App\Book is outside the configured namespace');
    }

    public function test_remove_old_index_after_switching_to_new(): void
    {
        $params = [
            'index' => 'products_old',
            'body' => [
                'aliases' => ['products' => new stdClass()],
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                ],
            ],
        ];
        $this->elasticsearch->indices()->create($params);
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import');

        $this->assertFalse($this->elasticsearch->indices()->exists(['index' => 'products_old'])->asBool(), 'Old index must be deleted');
    }

    public function test_remove_old_index_after_switching_to_new_in_parallel_import(): void
    {
        $params = [
            'index' => 'products_old',
            'body' => [
                'aliases' => ['products' => new stdClass()],
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                ],
            ],
        ];
        $this->elasticsearch->indices()->create($params);
        $dispatcher = Product::getEventDispatcher();
        Product::unsetEventDispatcher();

        $productsAmount = random_int(1, 5);

        factory(Product::class, $productsAmount)->create();

        Product::setEventDispatcher($dispatcher);

        Artisan::call('scout:import', [
            '--parallel' => true,
        ]);

        $this->assertFalse($this->elasticsearch->indices()->exists(['index' => 'products_old'])->asBool(), 'Old index must be deleted');
    }

    public function test_progress_report(): void
    {
        $output = new BufferedOutput();
        Artisan::call('scout:import', ['searchable' => [Product::class, Book::class]], $output);

        // The number of blank lines around the progress bar depends on the symfony/console version.
        $output = array_values(array_filter(array_map('trim', explode("\n", $output->fetch()))));
        $this->assertEquals(
            trans('scout::import.start', ['searchable' => Product::class]),
            $output[0]
        );
        $this->assertEquals(
            '[OK] '.trans('scout::import.done', ['searchable' => Product::class]),
            $output[9]
        );
        $this->assertEquals(
            trans('scout::import.start', ['searchable' => Book::class]),
            $output[10]
        );
        $this->assertEquals(
            '[OK] '.trans('scout::import.done', ['searchable' => Book::class]),
            $output[19]
        );
    }

    public function test_progress_report_in_queue(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);

        $output = new BufferedOutput();
        Artisan::call('scout:import', [], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);
    }

    public function test_progress_report_in_parallel(): void
    {
        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);

        $output = new BufferedOutput();
        Artisan::call('scout:import', [
            '--parallel' => true,
        ], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);
    }

    public function test_queue_timeout_configuration(): void
    {
        Bus::fake([
            QueueableJob::class,
        ]);

        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);
        $this->app['config']->set('elasticsearch.queue.timeout', 2);

        $output = new BufferedOutput();
        Artisan::call('scout:import', [], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);

        Bus::assertDispatched(function (QueueableJob $job) {
            return $job->timeout === 2;
        });
    }

    public function test_chained_queue_timeout_configuration(): void
    {
        Bus::fake([
            Import::class,
        ]);

        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);
        $this->app['config']->set('elasticsearch.queue.timeout', 2);

        $output = new BufferedOutput();
        Artisan::call('scout:import', [], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);

        Bus::assertDispatched(function (Import $job) {
            return $job->timeout === 2;
        });
    }

    public function test_chained_queue_timeout_configuration_with_null_value(): void
    {
        Bus::fake([
            Import::class,
        ]);

        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);
        $this->app['config']->set('elasticsearch.queue.timeout', null);

        $output = new BufferedOutput();
        Artisan::call('scout:import', [], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);

        Bus::assertDispatched(function (Import $job) {
            return $job->timeout === null;
        });
    }

    public function test_chained_queue_timeout_configuration_with_empty_string(): void
    {
        Bus::fake([
            Import::class,
        ]);

        $this->app['config']->set('scout.queue', ['connection' => 'sync', 'queue' => 'scout']);
        $this->app['config']->set('elasticsearch.queue.timeout', '');

        $output = new BufferedOutput();
        Artisan::call('scout:import', [], $output);

        $output = array_map('trim', explode("\n", $output->fetch()));

        $this->assertContains(trans('scout::import.start', ['searchable' => Product::class]), $output);
        $this->assertContains('[OK] '.trans('scout::import.done.queue', ['searchable' => Product::class]), $output);

        Bus::assertDispatched(function (Import $job) {
            return $job->timeout === null;
        });
    }

    public function test_makeAllSearchableUsing_method_is_called_in_the_product_model(): void
    {
        $dispatcher = Post::getEventDispatcher();
        Post::unsetEventDispatcher();

        factory(Post::class)->states('draft')->create();
        factory(Post::class)->states('draft')->create();
        factory(Post::class)->states('draft')->create();
        factory(Post::class)->states('published')->create();

        Post::setEventDispatcher($dispatcher);

        // Call the makeAllSearchableUsing method on the Product model
        Artisan::call('scout:import', ['searchable' => [Post::class]]);

        $params = [
            'index' => (new Post())->searchableAs(),
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ];

        $response = $this->elasticsearch->search($params);

        // Assert that only the published posts are searchable
        // bacause in the Post model we have defined the makeAllSearchableUsing method
        // which returns only the published posts.
        $this->assertEquals(1, $response['hits']['total']['value']);
    }

    public function test_public_makeAllSearchableUsing_method_is_called(): void
    {
        $this->createDraftPostsAndOnePublishedPost();

        Artisan::call('scout:import', ['searchable' => [PostWithPublicImportQuery::class]]);

        $this->assertSame(1, $this->countDocuments((new PostWithPublicImportQuery())->searchableAs()));
    }

    public function test_makeAllSearchableUsing_method_that_returns_nothing_is_called(): void
    {
        $this->createDraftPostsAndOnePublishedPost();

        Artisan::call('scout:import', ['searchable' => [PostWithVoidImportQuery::class]]);

        $this->assertSame(1, $this->countDocuments((new PostWithVoidImportQuery())->searchableAs()));
    }

    private function createDraftPostsAndOnePublishedPost(): void
    {
        $dispatcher = Post::getEventDispatcher();
        Post::unsetEventDispatcher();

        factory(Post::class, 3)->states('draft')->create();
        factory(Post::class)->states('published')->create();

        Post::setEventDispatcher($dispatcher);
    }

    private function countDocuments(string $index): int
    {
        $response = $this->elasticsearch->search([
            'index' => $index,
            'body' => [
                'query' => [
                    'match_all' => new stdClass(),
                ],
            ],
        ]);

        return $response['hits']['total']['value'];
    }
}
