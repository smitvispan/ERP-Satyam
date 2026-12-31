<?php

namespace App\Http\Controllers;

use App\Models\Quality;

class QualityController extends RegisterController
{
    protected const ENTRY = Quality::class;

    protected const VIEW = 'modules.Quality';
}
