<?php

use App\Http\Controllers\ProductionPlanController;
use Illuminate\Support\Facades\Route;

Route::controller(ProductionPlanController::class)->prefix('production-plans')->name('production-plans.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
