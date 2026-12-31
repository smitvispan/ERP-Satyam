<?php

use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::controller(SupplierController::class)->prefix('suppliers')->name('suppliers.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
