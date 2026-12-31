<?php

namespace App\Http\Controllers;

use App\Models\Dispatch;

class DispatchController extends RegisterController
{
    protected const ENTRY = Dispatch::class;

    protected const VIEW = 'modules.Dispatch';
}
