<?php

namespace App\Http\Controllers;

use App\Models\Maintenance;

class MaintenanceController extends RegisterController
{
    protected const ENTRY = Maintenance::class;

    protected const VIEW = 'modules.Maintenance';
}
