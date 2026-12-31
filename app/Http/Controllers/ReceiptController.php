<?php

namespace App\Http\Controllers;

use App\Models\Receipt;

class ReceiptController extends RegisterController
{
    protected const ENTRY = Receipt::class;

    protected const VIEW = 'modules.Receipt';
}
