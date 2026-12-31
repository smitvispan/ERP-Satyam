<?php

namespace App\Http\Controllers;

use App\Models\StockOut;

class StockOutController extends RegisterController
{
    protected const ENTRY = StockOut::class;

    protected const VIEW = 'modules.StockOut';
}
