<?php

namespace Tests\Fixtures;

use App\Product;

/**
 * A subclass of Product that uses its table, so it searches the same index.
 */
class ProductSubclass extends Product
{
    protected $table = 'products';
}
