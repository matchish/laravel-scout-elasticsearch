<?php

declare(strict_types=1);

namespace Tests\Unit\Searchable;

use App\Book;
use App\Product;
use Closure;
use Composer\Autoload\ClassLoader;
use InvalidArgumentException;
use Matchish\ScoutElasticSearch\Searchable\SearchableListFactory;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class SearchableListFactoryConfigTest extends TestCase
{
    private string $domainPath = '';

    private ?Closure $autoloader = null;

    public function setUp(): void
    {
        parent::setUp();

        $this->domainPath = sys_get_temp_dir().'/scout-domain-'.uniqid();
        mkdir($this->domainPath);

        file_put_contents($this->domainPath.'/Article.php', "<?php\nnamespace ConfigFixture\\Domain;\nclass Article { use \\Laravel\\Scout\\Searchable; }\n");
        file_put_contents($this->domainPath.'/Author.php', "<?php\nnamespace ConfigFixture\\Domain;\nclass Author {}\n");

        // spl_autoload_unregister() needs this same Closure object.
        $this->autoloader = $this->autoload(...);
        spl_autoload_register($this->autoloader);
    }

    public function tearDown(): void
    {
        // parent::setUp() can throw, for example when the database is not reachable.
        if ($this->autoloader !== null) {
            spl_autoload_unregister($this->autoloader);
        }

        if (is_dir($this->domainPath)) {
            array_map('unlink', glob($this->domainPath.'/*.php') ?: []);
            rmdir($this->domainPath);
        }

        parent::tearDown();
    }

    public function test_search_the_application_namespace_by_default(): void
    {
        $searchable = SearchableListFactory::fromConfig();

        $this->assertCount(5, $searchable);
        $this->assertContains(Product::class, $searchable);
    }

    public function test_search_the_configured_namespaces(): void
    {
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Domain' => $this->domainPath,
        ]]);

        $this->assertSame(['ConfigFixture\\Domain\\Article'], SearchableListFactory::fromConfig()->all());
    }

    public function test_search_all_the_configured_namespaces(): void
    {
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Domain\\' => $this->domainPath,
            'App\\' => app()->path(),
        ]]);

        $searchable = SearchableListFactory::fromConfig();

        $this->assertCount(6, $searchable);
        $this->assertContains('ConfigFixture\\Domain\\Article', $searchable);
        $this->assertContains(Book::class, $searchable);
    }

    public function test_find_no_models_when_the_key_is_not_the_namespace_of_the_directory(): void
    {
        // The class name is built from the key and the file path, as with PSR-4.
        // So Article.php becomes ConfigFixture\Domain\Models\Article, which does not exist.
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Domain\\Models\\' => $this->domainPath,
        ]]);

        $this->assertSame([], SearchableListFactory::fromConfig()->all());
    }

    public function test_build_the_class_names_of_each_entry_from_its_own_namespace(): void
    {
        // Both entries search the same directory. The first one finds nothing,
        // and the second one must not get the result of the first one.
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Domain\\Models\\' => $this->domainPath,
            'ConfigFixture\\Domain\\' => $this->domainPath,
        ]]);

        $this->assertSame(['ConfigFixture\\Domain\\Article'], SearchableListFactory::fromConfig()->all());
    }

    public function test_list_a_searchable_once_when_namespaces_overlap(): void
    {
        // 'App' and 'App\\' are the same namespace, so both entries find the same searchables.
        config(['elasticsearch.searchable_namespaces' => [
            'App' => app()->path(),
            'App\\' => app()->path(),
        ]]);

        $searchable = SearchableListFactory::fromConfig();

        $this->assertCount(5, $searchable);
        $this->assertSame($searchable->unique()->values()->all(), $searchable->all());
    }

    public function test_reject_a_list_of_directories(): void
    {
        config(['elasticsearch.searchable_namespaces' => [$this->domainPath]]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('searchable_namespaces');

        SearchableListFactory::fromConfig();
    }

    public function test_reject_several_directories_for_a_namespace(): void
    {
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Domain\\' => [$this->domainPath, app()->path()],
        ]]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('searchable_namespaces');

        SearchableListFactory::fromConfig();
    }

    public function test_ignore_a_leading_backslash_in_a_namespace(): void
    {
        config(['elasticsearch.searchable_namespaces' => [
            '\\ConfigFixture\\Domain\\' => $this->domainPath,
        ]]);

        $this->assertSame(['ConfigFixture\\Domain\\Article'], SearchableListFactory::fromConfig()->all());
    }

    /**
     * Two entries scan the same files here. Composer includes a class file
     * again when its class could not be loaded before, and PHP stops when a
     * file that declares a function is included twice. So the test runs in
     * its own process.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_load_a_class_once_when_two_entries_scan_its_folder(): void
    {
        $root = sys_get_temp_dir().'/scout-overlap-'.uniqid();
        mkdir($root.'/Models', 0777, true);
        // The parent class is missing, so Broken cannot be loaded. PHP still declares the function.
        file_put_contents($root.'/Models/Broken.php', "<?php\nnamespace ConfigFixture\\Overlap\\Models;\nfunction helper() {}\nclass Broken extends \\ConfigFixture\\Missing {}\n");
        file_put_contents($root.'/Models/Post.php', "<?php\nnamespace ConfigFixture\\Overlap\\Models;\nclass Post { use \\Laravel\\Scout\\Searchable; }\n");

        $loader = new ClassLoader();
        $loader->addPsr4('ConfigFixture\\Overlap\\', $root);
        $loader->register();

        // Both entries are PSR-4 pairs, so both build the same class names for the files in Models.
        config(['elasticsearch.searchable_namespaces' => [
            'ConfigFixture\\Overlap\\' => $root,
            'ConfigFixture\\Overlap\\Models\\' => $root.'/Models',
        ]]);

        try {
            $this->assertSame(['ConfigFixture\\Overlap\\Models\\Post'], SearchableListFactory::fromConfig()->all());
        } finally {
            $loader->unregister();
            array_map('unlink', glob($root.'/Models/*.php') ?: []);
            rmdir($root.'/Models');
            rmdir($root);
        }
    }

    private function autoload(string $class): void
    {
        $prefix = 'ConfigFixture\\Domain\\';
        $file = $this->domainPath.'/'.substr($class, strlen($prefix)).'.php';

        if (str_starts_with($class, $prefix) && is_file($file)) {
            require_once $file;
        }
    }
}
