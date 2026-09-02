<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FcmAuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\UserController;

/*
|--------------------------------------------------------------------------
| Authentication APIs
|--------------------------------------------------------------------------
*/

Route::post('/register', [
    FcmAuthController::class,
    'register'
]);

Route::post('/login', [
    FcmAuthController::class,
    'login'
]);

Route::post('/logout', [
    FcmAuthController::class,
    'logout'
]);

/*
|--------------------------------------------------------------------------
| Profile APIs
|--------------------------------------------------------------------------
*/

Route::post('/profile', [
    FcmAuthController::class,
    'getProfile'
]);

Route::post('/profile/update', [
    FcmAuthController::class,
    'updateProfile'
]);

/*
|--------------------------------------------------------------------------
| Login Key APIs
|--------------------------------------------------------------------------
*/

Route::post('/change-login-key', [
    FcmAuthController::class,
    'changeLoginKey'
]);

Route::post('/regenerate-login-key', [
    FcmAuthController::class,
    'regenerateLoginKey'
]);

/*
|--------------------------------------------------------------------------
| FCM Token
|--------------------------------------------------------------------------
*/

Route::post('/devices/refresh-token', [
    FcmAuthController::class,
    'refreshFcmToken'
]);

/*
|--------------------------------------------------------------------------
| Account APIs
|--------------------------------------------------------------------------
*/

Route::post('/logout-all-devices', [
    FcmAuthController::class,
    'logoutAllDevices'
]);

Route::post('/account-stats', [
    FcmAuthController::class,
    'accountStats'
]);

Route::delete('/delete-account', [
    FcmAuthController::class,
    'deleteAccount'
]);

/*
|--------------------------------------------------------------------------
| Activity APIs
|--------------------------------------------------------------------------
*/

Route::get('/activity', [
    ActivityController::class,
    'index'
]);

/*
|--------------------------------------------------------------------------
| Device APIs
|--------------------------------------------------------------------------
*/

Route::get('/devices', [
    DeviceController::class,
    'index'
]);

Route::post('/devices', [
    DeviceController::class,
    'store'
]);

Route::delete('/devices/{id}', [
    DeviceController::class,
    'destroy'
]);

Route::post('/devices/{id}/toggle', [
    DeviceController::class,
    'toggleStatus'
]);

/*
|--------------------------------------------------------------------------
| User APIs
|--------------------------------------------------------------------------
*/

Route::get('/users/search', [
    UserController::class,
    'search'
]);
