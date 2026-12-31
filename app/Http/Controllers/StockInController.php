<?php

namespace App\Http\Controllers;

use App\Models\StockIn;

class StockInController extends RegisterController
{
    protected const ENTRY = StockIn::class;

    protected const VIEW = 'modules.StockIn';
}
