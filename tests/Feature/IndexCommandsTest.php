<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Product;
use Illuminate\Support\Facades\Artisan;
use Matchish\ScoutElasticSearch\ElasticSearch\Index;
use Matchish\ScoutElasticSearch\Jobs\Stages\CreateWriteIndex;
use Matchish\ScoutElasticSearch\Searchable\DefaultImportSourceFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IntegrationTestCase;

final class IndexCommandsTest extends IntegrationTestCase
{
    public function test_index_command_creates_the_index_with_the_configured_mappings(): void
    {
        Artisan::call('scout:index', ['name' => Product::class]);

        $this->assertStringContainsString('Synchronised index ["products"] successfully.', Artisan::output());
        $mappings = current($this->elasticsearch->indices()->getMapping(['index' => 'products'])->asArray());
        $this->assertSame('keyword', $mappings['mappings']['properties']['type']['type']);
    }

    /**
     * @param  array<string, bool>  $options
     */
    #[DataProvider('imports')]
    public function test_import_works_after_a_save_to_the_created_index(array $options): void
    {
        Artisan::call('scout:index', ['name' => Product::class]);
        factory(Product::class)->create();
        Product::withoutSyncingToSearch(fn () => factory(Product::class, 3)->create());

        Artisan::call('scout:import', ['searchable' => [Product::class]] + $options);

        $this->assertSame(4, $this->elasticsearch->count(['index' => 'products'])->asArray()['count']);
    }

    /**
     * @return array<string, array{array<string, bool>}>
     */
    public static function imports(): array
    {
        return [
            'sequential' => [[]],
            'parallel' => [['--parallel' => true]],
        ];
    }

    public function test_index_command_fails_when_the_index_exists(): void
    {
        Artisan::call('scout:import', ['searchable' => [Product::class]]);
        $before = $this->indices();

        Artisan::call('scout:index', ['name' => Product::class]);

        $this->assertStringContainsString('Index [products] already exists.', Artisan::output());
        $this->assertSame($before, $this->indices());
    }

    public function test_delete_index_command_deletes_a_plain_index_that_blocks_the_import(): void
    {
        // Without an index, Elasticsearch creates a plain one on the first save.
        factory(Product::class)->create();
        $this->assertSame(['products'], $this->indices());

        Artisan::call('scout:delete-index', ['name' => 'products']);

        $this->assertStringContainsString('Index "products" deleted.', Artisan::output());
        $this->assertSame([], $this->indices());
    }

    public function test_delete_index_command_deletes_every_index_behind_the_alias(): void
    {
        Artisan::call('scout:index', ['name' => Product::class]);
        // An import that stopped before the switch leaves its index under the alias too.
        $source = DefaultImportSourceFactory::from(Product::class);
        (new CreateWriteIndex($source, Index::fromSource($source)))->handle($this->elasticsearch);
        $this->assertCount(2, $this->indices());

        Artisan::call('scout:delete-index', ['name' => Product::class]);

        $this->assertSame([], $this->indices());
    }

    #[DataProvider('namesWithoutExactMatch')]
    public function test_delete_index_command_deletes_only_an_exact_match(string $name): void
    {
        Artisan::call('scout:index', ['name' => 'products']);
        Artisan::call('scout:index', ['name' => 'books']);
        $before = $this->indices();

        Artisan::call('scout:delete-index', ['name' => $name]);

        $this->assertStringContainsString("Index [{$name}] not found.", Artisan::output());
        $this->assertSame($before, $this->indices());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function namesWithoutExactMatch(): array
    {
        return [
            'wildcard' => ['*'],
            'all' => ['_all'],
            'part of a name' => ['prod*'],
            'list' => ['products,books'],
            'unknown' => ['orders'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function indices(): array
    {
        // Only the indices of these tests: the cluster can have its own indices.
        $response = $this->elasticsearch->indices()->get(['index' => 'products*,books*']);
        $names = array_map('strval', array_keys($response->asArray()));
        sort($names);

        return $names;
    }
}
