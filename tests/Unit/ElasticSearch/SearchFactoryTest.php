<?php

declare(strict_types=1);

namespace Tests\Unit\ElasticSearch;

use App\Product;
use InvalidArgumentException;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\SearchFactory;
use ONGR\ElasticsearchDSL\Query\TermLevel\RangeQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchFactoryTest extends TestCase
{
    public function test_limit_set_in_builder(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->take($expectedSize = 50);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expectedSize, $search->getSize());
    }

    public function test_limit_compatible_with_pagination(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->take(30);

        $search = SearchFactory::create($builder, [
            'from' => 0,
            'size' => $expectedSize = 50,
        ]);

        $this->assertEquals($expectedSize, $search->getSize());
    }

    public function test_size_set_in_options_dont_take_effect(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->take($expectedSize = 30)
            ->options([
                'size' => 100,
            ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expectedSize, $search->getSize());
    }

    public function test_size_set_in_options_take_effect_without_limit(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'size' => $expectedSize = 100,
        ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expectedSize, $search->getSize());
    }

    public function test_size_set_in_options_dont_take_effect_on_pagination(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'size' => 100,
        ]);

        $search = SearchFactory::create($builder, [
            'from' => 0,
            'size' => $expectedSize = 50,
        ]);

        $this->assertEquals($expectedSize, $search->getSize());
    }

    public function test_track_total_hits_can_be_set_from_options(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'track_total_hits' => true,
        ]);

        $search = SearchFactory::create($builder);

        $this->assertTrue($search->toArray()['track_total_hits']);
    }

    #[DataProvider('trackTotalHitsValues')]
    public function test_track_total_hits_can_be_set_to_false_or_a_number_from_options(bool|int $expected): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'track_total_hits' => $expected,
        ]);

        $search = SearchFactory::create($builder);

        $this->assertSame($expected, $search->toArray()['track_total_hits']);
    }

    public static function trackTotalHitsValues(): array
    {
        return [
            'false' => [false],
            'number' => [20000],
        ];
    }

    public function test_min_score_can_be_set_from_options(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'min_score' => 0.5,
        ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals(0.5, $search->toArray()['min_score']);
    }

    public function test_search_after_can_be_set_from_options(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->orderBy('id')
            ->options([
                'search_after' => $expected = [42],
            ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expected, $search->toArray()['search_after']);
    }

    public function test_null_search_options_are_not_set(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'track_total_hits' => null,
            'min_score' => null,
            'search_after' => null,
        ]);

        $search = SearchFactory::create($builder)->toArray();

        $this->assertArrayNotHasKey('track_total_hits', $search);
        $this->assertArrayNotHasKey('min_score', $search);
        $this->assertArrayNotHasKey('search_after', $search);
    }

    #[DataProvider('invalidSearchOptions')]
    public function test_search_option_of_invalid_type_throws_exception(string $option, mixed $value, string $message): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            $option => $value,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        SearchFactory::create($builder);
    }

    public static function invalidSearchOptions(): array
    {
        return [
            'track_total_hits' => ['track_total_hits', 'true', 'The [track_total_hits] option must be a boolean or an integer, string given.'],
            'min_score' => ['min_score', '0.5', 'The [min_score] option must be a number, string given.'],
            'search_after' => ['search_after', 42, 'The [search_after] option must be an array, int given.'],
        ];
    }

    public function test_unsupported_options_are_ignored(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'timeout' => '5s',
        ]);

        $search = SearchFactory::create($builder);

        $this->assertArrayNotHasKey('timeout', $search->toArray());
    }

    public function test_from_set_in_options_take_effect(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'from' => $expectedFrom = 100,
        ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expectedFrom, $search->getFrom());
    }

    public function test_both_parameters_dont_take_effect_on_pagination(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'from' => 250,
        ])
            ->take(30);

        $search = SearchFactory::create($builder, [
            'from' => $expectedFrom = 100,
            'size' => $expectedSize = 50,
        ]);

        $this->assertEquals($expectedSize, $search->getSize());
        $this->assertEquals($expectedFrom, $search->getFrom());
    }

    public function test_source_can_be_set_from_options(): void
    {
        $builder = new Builder(new Product(), '*');
        $builder->options([
            'source' => $expectedFields = ['title', 'price'],
        ]);

        $search = SearchFactory::create($builder);

        $this->assertEquals($expectedFields, $search->isSource());
    }

    public function test_where_angle_brackets_operator_adds_term_query_to_must_not(): void
    {
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'type', 'operator' => '<>', 'value' => 'used'],
        ];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'must_not' => [
                    ['term' => ['type' => 'used']],
                ],
            ],
        ], $query);
    }

    public function test_where_angle_brackets_operator_adds_query_object_to_must_not(): void
    {
        $priceRange = new RangeQuery('price', [RangeQuery::GTE => 100, RangeQuery::LTE => 200]);
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'price', 'operator' => '<>', 'value' => $priceRange],
        ];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'must_not' => [
                    ['range' => ['price' => ['gte' => 100, 'lte' => 200]]],
                ],
            ],
        ], $query);
    }

    #[DataProvider('unsupportedOperators')]
    public function test_where_unsupported_operator_throws_exception(string $operator): void
    {
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'type', 'operator' => $operator, 'value' => 'used'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Operator [{$operator}] is not supported");

        SearchFactory::create($builder);
    }

    public static function unsupportedOperators(): array
    {
        return [
            'like' => ['like'],
            'not like' => ['not like'],
            'null-safe equals' => ['<=>'],
        ];
    }

    public function test_where_unsupported_operator_with_query_object_adds_query_object_to_filter(): void
    {
        $priceRange = new RangeQuery('price', [RangeQuery::GTE => 100, RangeQuery::LTE => 200]);
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'price', 'operator' => 'between', 'value' => $priceRange],
        ];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'filter' => [
                    ['range' => ['price' => ['gte' => 100, 'lte' => 200]]],
                ],
            ],
        ], $query);
    }

    public function test_where_equals_null_adds_exists_query_to_must_not(): void
    {
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'discount', 'operator' => '=', 'value' => null],
        ];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'must_not' => [
                    ['exists' => ['field' => 'discount']],
                ],
            ],
        ], $query);
    }

    #[DataProvider('notEqualsOperators')]
    public function test_where_not_equals_null_adds_exists_query_to_filter(string $operator): void
    {
        $builder = new Builder(new Product(), '');
        $builder->wheres = [
            ['field' => 'discount', 'operator' => $operator, 'value' => null],
        ];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'filter' => [
                    ['exists' => ['field' => 'discount']],
                ],
            ],
        ], $query);
    }

    public static function notEqualsOperators(): array
    {
        return [
            'exclamation mark' => ['!='],
            'angle brackets' => ['<>'],
        ];
    }

    public function test_old_scout_wheres_format_null_adds_exists_query_to_must_not(): void
    {
        $builder = new Builder(new Product(), '');
        $builder->wheres = ['discount' => null];

        $query = SearchFactory::create($builder)->toArray()['query'];

        $this->assertEquals([
            'bool' => [
                'must_not' => [
                    ['exists' => ['field' => 'discount']],
                ],
            ],
        ], $query);
    }
}
