<?php

namespace App\Http\Controllers;

use App\Models\Customer;

class CustomerController extends RegisterController
{
    protected const ENTRY = Customer::class;

    protected const VIEW = 'modules.Customer';
}
