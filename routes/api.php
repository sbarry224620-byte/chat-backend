<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->get('/users', [AuthController::class, 'getUsers']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/messages', [App\Http\Controllers\MessageController::class, 'sendMessage']);
    Route::get('/messages/{userId}', [App\Http\Controllers\MessageController::class, 'getMessages']);
});
Route::middleware('auth:sanctum')->get('/profile', [AuthController::class, 'getProfile']);