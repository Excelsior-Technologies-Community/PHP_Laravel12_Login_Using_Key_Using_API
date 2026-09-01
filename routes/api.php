<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FcmAuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ActivityController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [FcmAuthController::class, 'register']);

Route::post('/login', [FcmAuthController::class, 'login']);

Route::post('/logout', [FcmAuthController::class, 'logout']);

Route::post('/profile', [FcmAuthController::class, 'getProfile']);

Route::post('/profile/update', [FcmAuthController::class, 'updateProfile']);

Route::post('/change-login-key', [FcmAuthController::class, 'changeLoginKey']);

/*
|--------------------------------------------------------------------------
| FCM Token Refresh
|--------------------------------------------------------------------------
*/

Route::post(
    '/devices/refresh-token',
    [FcmAuthController::class, 'refreshFcmToken']
);

/*
|--------------------------------------------------------------------------
| Activity APIs
|--------------------------------------------------------------------------
*/

Route::get('/activity', [ActivityController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Device APIs
|--------------------------------------------------------------------------
*/

Route::get('/devices', [DeviceController::class, 'index']);

Route::post('/devices', [DeviceController::class, 'store']);

Route::delete('/devices/{id}', [DeviceController::class, 'destroy']);