<?php

use App\Http\Controllers\Api\SharedAuthController;
use App\Http\Middleware\EnsureBookkeepingRole;
use Illuminate\Support\Facades\Route;

if (config('shared_auth.enabled')) {
    Route::post('/auth/login', [SharedAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/logout', [SharedAuthController::class, 'logout'])
        ->middleware(['auth:sanctum', EnsureBookkeepingRole::class]);
}
