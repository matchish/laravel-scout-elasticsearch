<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * A searchable model whose import query method changes the query and returns nothing.
 */
class PostWithVoidImportQuery extends Model
{
    use Searchable;

    protected $table = 'posts';

    protected function makeAllSearchableUsing(Builder $query): void
    {
        $query->where('status', 'published');
    }
}
