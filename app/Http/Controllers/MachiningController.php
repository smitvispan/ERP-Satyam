<?php

namespace App\Http\Controllers;

use App\Models\Machining;

class MachiningController extends RegisterController
{
    protected const ENTRY = Machining::class;

    protected const VIEW = 'modules.Machining';
}
