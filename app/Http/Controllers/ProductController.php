<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductController extends RegisterController
{
    protected const ENTRY = Product::class;

    protected const VIEW = 'modules.Product';
}
