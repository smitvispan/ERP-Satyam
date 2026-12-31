<?php

namespace App\Http\Controllers;

use App\Models\Purchase;

class PurchaseController extends RegisterController
{
    protected const ENTRY = Purchase::class;

    protected const VIEW = 'modules.Purchase';
}
