<?php

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

// Web installer. Uses the 'installer' middleware group (file sessions, no database).
Route::get('/install', [InstallController::class, 'show'])->name('install.show');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');
