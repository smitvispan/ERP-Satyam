<?php

use App\Http\Controllers\RecoveryController;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('satyam:reset-link {email}', function () {
    $user = User::where('email', $this->argument('email'))->firstOrFail();
    $this->line(RecoveryController::url($user, Password::createToken($user)));
})->purpose('Generate a private single-use local reset link');
