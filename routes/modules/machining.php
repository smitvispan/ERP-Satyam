<?php

use App\Http\Controllers\MachiningController;
use Illuminate\Support\Facades\Route;

Route::controller(MachiningController::class)->prefix('machining')->name('machining.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
