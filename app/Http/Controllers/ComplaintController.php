<?php

namespace App\Http\Controllers;

use App\Models\Complaint;

class ComplaintController extends RegisterController
{
    protected const ENTRY = Complaint::class;

    protected const VIEW = 'modules.Complaint';
}
