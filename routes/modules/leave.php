<?php

use App\Http\Controllers\LeaveController;
use Illuminate\Support\Facades\Route;

Route::controller(LeaveController::class)->prefix('leave')->name('leave.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
