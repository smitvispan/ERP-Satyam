<?php

use App\Http\Controllers\FoundryController;
use Illuminate\Support\Facades\Route;

Route::controller(FoundryController::class)->prefix('foundry')->name('foundry.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
