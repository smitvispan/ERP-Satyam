<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::controller(ReceiptController::class)->prefix('receipts')->name('receipts.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
