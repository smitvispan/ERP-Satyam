<?php

use App\Http\Controllers\StockOutController;
use Illuminate\Support\Facades\Route;

Route::controller(StockOutController::class)->prefix('stock-out')->name('stock-out.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
