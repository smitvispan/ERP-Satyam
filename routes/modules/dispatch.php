<?php

use App\Http\Controllers\DispatchController;
use Illuminate\Support\Facades\Route;

Route::controller(DispatchController::class)->prefix('dispatch')->name('dispatch.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
