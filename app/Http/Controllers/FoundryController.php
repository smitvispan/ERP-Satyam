<?php

namespace App\Http\Controllers;

use App\Models\Foundry;

class FoundryController extends RegisterController
{
    protected const ENTRY = Foundry::class;

    protected const VIEW = 'modules.Foundry';
}
