<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * A searchable model that declares Scout's import query method as public.
 */
class PostWithPublicImportQuery extends Model
{
    use Searchable;

    protected $table = 'posts';

    public function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
