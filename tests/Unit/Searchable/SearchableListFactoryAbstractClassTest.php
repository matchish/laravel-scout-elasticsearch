<?php

declare(strict_types=1);

namespace Tests\Unit\Searchable;

use Composer\Autoload\ClassLoader;
use Matchish\ScoutElasticSearch\Searchable\SearchableListFactory;
use PHPUnit\Framework\TestCase;

class SearchableListFactoryAbstractClassTest extends TestCase
{
    private string $appPath = '';

    private ?ClassLoader $loader = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->appPath = sys_get_temp_dir().'/scout-abstract-'.uniqid();
        mkdir($this->appPath);

        $this->loader = new ClassLoader();
        $this->loader->addPsr4('AbstractFixture\\', $this->appPath);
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

    public function test_skip_an_abstract_class_but_find_the_models_that_extend_it(): void
    {
        // The commands create an object of each class in the list, and an abstract class has none.
        file_put_contents($this->appPath.'/BaseModel.php', "<?php\nnamespace AbstractFixture;\nabstract class BaseModel extends \\Illuminate\\Database\\Eloquent\\Model { use \\Laravel\\Scout\\Searchable; }\n");
        file_put_contents($this->appPath.'/Post.php', "<?php\nnamespace AbstractFixture;\nclass Post extends BaseModel {}\n");

        $factory = new SearchableListFactory('AbstractFixture\\', $this->appPath);

        $this->assertSame(['AbstractFixture\\Post'], $factory->make()->all());
    }
}
