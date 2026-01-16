<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FcmAuthController;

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
