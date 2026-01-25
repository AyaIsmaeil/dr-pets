<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [App\Http\Controllers\Api\Auth\RegisterController::class, 'register']);
    Route::post('login', [App\Http\Controllers\Api\Auth\LoginController::class, 'login']);
});
