<?php

use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/team', [TeamController::class, 'screen'])->name('team.index');
Route::post('/team', [TeamController::class, 'team']);
Route::match(['put', 'delete'], '/team/{member}', [TeamController::class, 'team']);
