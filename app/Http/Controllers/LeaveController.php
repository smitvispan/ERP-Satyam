<?php

namespace App\Http\Controllers;

use App\Models\Leave;

class LeaveController extends RegisterController
{
    protected const ENTRY = Leave::class;

    protected const VIEW = 'modules.Leave';
}
