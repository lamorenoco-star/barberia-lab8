<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PrototypeController;
use Illuminate\Support\Facades\Route;

// API JSON del proyecto (sin sesiones): salud pública, login con token y creación de citas.
Route::prefix('v1')->group(function () {
    Route::get('/salud', HealthController::class);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware('api.token')->group(function () {
        Route::get('/catalogo', [PrototypeController::class, 'catalog']);
        Route::get('/horarios', [PrototypeController::class, 'slots']);
        Route::post('/citas', [AppointmentController::class, 'store']);
        Route::get('/citas', [PrototypeController::class, 'index']);
        Route::get('/admin/agenda', [PrototypeController::class, 'overview']);
    });
});
