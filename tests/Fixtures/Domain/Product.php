<?php

namespace Tests\Fixtures\Domain;

/**
 * A searchable model outside the application namespace.
 */
class Product extends \App\Product
{
    protected $table = 'products';
}
