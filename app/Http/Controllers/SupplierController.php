<?php

namespace App\Http\Controllers;

use App\Models\Supplier;

class SupplierController extends RegisterController
{
    protected const ENTRY = Supplier::class;

    protected const VIEW = 'modules.Supplier';
}
