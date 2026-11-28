<?php

declare(strict_types=1);

namespace Tests\Unit\Searchable;

use Composer\Autoload\ClassLoader;
use Matchish\ScoutElasticSearch\Searchable\SearchableListFactory;
use PHPUnit\Framework\TestCase;

class SearchableListFactoryAnonymousClassTest extends TestCase
{
    private string $appPath = '';

    private ?ClassLoader $loader = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->appPath = sys_get_temp_dir().'/scout-anonymous-'.uniqid();
        mkdir($this->appPath);

        $this->loader = new ClassLoader();
        $this->loader->addPsr4('AnonymousFixture\\', $this->appPath);
        $this->loader->register();
    }

    protected function tearDown(): void
    {
        $this->loader?->unregister();

        if (is_dir($this->appPath)) {
            array_map('unlink', glob($this->appPath.'/*.php') ?: []);
            rmdir($this->appPath);
        }

        parent::tearDown();
    }

    public function test_skip_anonymous_classes(): void
    {
        // A Laravel migration returns an anonymous class.
        file_put_contents($this->appPath.'/2026_01_01_000000_create_posts_table.php', "<?php\nreturn new class {\n    public function up(): void {}\n};\n");
        file_put_contents($this->appPath.'/Factory.php', "<?php\nnamespace AnonymousFixture;\nclass Factory { public function make(): object { return new class {}; } }\n");
        file_put_contents($this->appPath.'/Post.php', "<?php\nnamespace AnonymousFixture;\nclass Post { use \\Laravel\\Scout\\Searchable; }\n");

        $factory = new SearchableListFactory('AnonymousFixture\\', $this->appPath);

        $this->assertSame(['AnonymousFixture\\Post'], $factory->make()->all());
    }
}
