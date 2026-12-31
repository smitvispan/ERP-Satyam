<?php

namespace App\Http\Controllers;

use App\Models\Invoice;

class InvoiceController extends RegisterController
{
    protected const ENTRY = Invoice::class;

    protected const VIEW = 'modules.Invoice';
}
