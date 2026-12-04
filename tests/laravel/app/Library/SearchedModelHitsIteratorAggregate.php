<?php

namespace App\Library;

use ArrayIterator;
use Laravel\Scout\Builder;
use Matchish\ScoutElasticSearch\ElasticSearch\HitsIteratorAggregate;

/**
 * The example from the "Use the search builder" section of the README.
 */
final class SearchedModelHitsIteratorAggregate implements HitsIteratorAggregate
{
    private array $results;

    private ?Builder $builder;

    public function __construct(array $results, ?callable $callback = null, ?Builder $builder = null)
    {
        $this->results = $results;
        $this->builder = $builder;
    }

    public function getIterator(): ArrayIterator
    {
        $ids = array_column($this->results['hits']['hits'] ?? [], '_id');

        // The builder has the ->query() callback, so eager loading still works.
        $models = $this->builder->model->getScoutModelsByIds($this->builder, $ids)
            ->keyBy(function ($model) {
                return $model->getScoutKey();
            });

        // Sort the models in the same order as the hits.
        // Skip the hits whose model is not in the database.
        $result = collect($ids)
            ->map(function ($id) use ($models) {
                return $models->get($id);
            })
            ->filter()->values()->all();

        return new ArrayIterator($result);
    }
}
