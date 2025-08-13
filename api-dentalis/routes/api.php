<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AvailabilityController;

// Routes pour la gestion des comptes et l'authentification
Route::prefix('users')->group(function () {
    Route::post('register', [UserController::class, 'register']);
    Route::post('login', [UserController::class, 'login']); 
    Route::get('me', [UserController::class, 'me'])->middleware('auth:sanctum'); 
    Route::post('logout', [UserController::class, 'logout'])->middleware('auth:sanctum'); 
    Route::delete('delete', [UserController::class, 'delete'])->middleware(['auth:sanctum', 'admin']);
    Route::patch('update', [UserController::class, 'update'])->middleware(['auth:sanctum', 'admin']); 
    Route::get('verifyEmail/{id}/{hash}', [UserController::class, 'verifyEmail'])->middleware(['signed'])->name('verification.verify');
});

Route::prefix('appointments')->middleware(['auth:sanctum'])->group(function () {
    Route::post('create', [AppointmentController::class, 'create']);
    Route::get('get', [AppointmentController::class, 'get']);
    Route::patch('update', [AppointmentController::class, 'update']);
    Route::delete('delete', [AppointmentController::class, 'delete']);
});

Route::prefix('availabilities')->middleware(['auth:sanctum'])->group(function () {
    Route::post('create', [AvailabilityController::class, 'create']);
    Route::get('get', [AvailabilityController::class, 'get']);
    Route::delete('delete', [AvailabilityController::class, 'delete']);
});
