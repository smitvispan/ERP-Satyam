<?php

namespace App\Http\Controllers;

use App\Models\ReturnEntry;

class ReturnEntryController extends RegisterController
{
    protected const ENTRY = ReturnEntry::class;

    protected const VIEW = 'modules.ReturnEntry';
}
