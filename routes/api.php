<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use Illuminate\Support\Facades\Route;

// API JSON del proyecto (sin sesiones): salud pública, login con token y creación de citas.
Route::prefix('v1')->group(function () {
    Route::get('/salud', HealthController::class);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware('api.token')->post('/citas', [AppointmentController::class, 'store']);
});
