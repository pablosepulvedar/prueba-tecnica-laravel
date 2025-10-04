<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\TransaccionController;

// Rutas públicas (registro / login)
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', \App\Http\Middleware\AuthenticateApi::class])->group(function () {
    Route::get('user', [AuthController::class, 'user']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::apiResource('usuarios', UsuarioController::class);
    Route::get('transacciones/exportar', [TransaccionController::class, 'exportarCSV']);
    Route::get('transacciones/resumen', [TransaccionController::class, 'resumen']);
    Route::apiResource('transacciones', TransaccionController::class);
});
