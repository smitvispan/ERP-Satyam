<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::controller(AccountController::class)->prefix('accounts')->name('accounts.')->group(function (): void {
    Route::get('/', 'screen')->name('index');
    Route::post('/', 'save')->name('store');
    Route::match(['put', 'delete'], '/{id}', 'save')->whereNumber('id')->name('change');
});
