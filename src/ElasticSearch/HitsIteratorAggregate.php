<?php

namespace Matchish\ScoutElasticSearch\ElasticSearch;

interface HitsIteratorAggregate extends \IteratorAggregate
{
    /**
     * The engine passes the named arguments results, callback and builder, the Scout builder of the search.
     * To get the builder, add ?\Laravel\Scout\Builder $builder = null as the third parameter.
     *
     * @param  array  $results  The search response
     * @param  callable|null  $callback  The callback of the Scout query() method
     */
    public function __construct(array $results, ?callable $callback = null);

    #[\ReturnTypeWillChange]
    public function getIterator();
}
