<?php

use App\Http\Controllers\ReturnEntryController;
use Illuminate\Support\Facades\Route;

Route::controller(ReturnEntryController::class)->prefix('returns')->name('returns.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
