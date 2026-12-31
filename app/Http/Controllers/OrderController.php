<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends RegisterController
{
    protected const ENTRY = Order::class;

    protected const VIEW = 'modules.Order';
}
