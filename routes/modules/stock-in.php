<?php

use App\Http\Controllers\StockInController;
use Illuminate\Support\Facades\Route;

Route::controller(StockInController::class)->prefix('stock-in')->name('stock-in.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
