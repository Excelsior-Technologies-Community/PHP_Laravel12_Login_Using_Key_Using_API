<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FcmAuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ActivityController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Yaha aap sari API based routes define karoge.
| Yeh routes automatically "api/" prefix ke sath load hote hain.
|
*/

Route::post('/register', [FcmAuthController::class, 'register']);
Route::post('/login', [FcmAuthController::class, 'login']);

Route::post('/logout', [FcmAuthController::class, 'logout']);
Route::post('/profile', [FcmAuthController::class, 'getProfile']);
Route::post('/profile/update', [FcmAuthController::class, 'updateProfile']);
Route::post('/change-login-key', [FcmAuthController::class, 'changeLoginKey']);

Route::get('/activity', [ActivityController::class, 'index']);
Route::get('/devices', [DeviceController::class, 'index']);
Route::post('/devices', [DeviceController::class, 'store']);
Route::delete('/devices/{id}', [DeviceController::class, 'destroy']);
