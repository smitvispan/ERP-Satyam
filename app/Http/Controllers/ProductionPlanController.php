<?php

namespace App\Http\Controllers;

use App\Models\ProductionPlan;

class ProductionPlanController extends RegisterController
{
    protected const ENTRY = ProductionPlan::class;

    protected const VIEW = 'modules.ProductionPlan';
}
