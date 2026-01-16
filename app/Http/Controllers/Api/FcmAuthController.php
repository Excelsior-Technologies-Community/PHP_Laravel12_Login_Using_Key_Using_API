<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class FcmAuthController extends Controller
{
    // REGISTER API

public function register(Request $request)
{
    $request->validate([
        'name'      => 'required',
        'email'     => 'required|email|unique:fcmauths,email',
        'login_key' => 'required|min:4|max:4'
    ]);

    // Auto-generate FCM token
    $fcmToken = Str::random(40);

    $user = FcmAuth::create([
        'name'      => $request->name,
        'email'     => $request->email,
        'login_key' => Hash::make($request->login_key),   // 👈 HASH HERE!
        'fcm_token' => $fcmToken,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'User Registered Successfully',
        'data' => $user
    ]);
}


    // LOGIN API (login_key + fcm_token required)
  public function login(Request $request)
{
    $request->validate([
        'login_key' => 'required|min:4|max:4',
        'fcm_token' => 'required'
    ]);

    // Find user by FCM token
    $user = FcmAuth::where('fcm_token', $request->fcm_token)->first();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid FCM Token'
        ], 401);
    }

    // Compare plain login key with hashed one
    if (!Hash::check($request->login_key, $user->login_key)) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid Login Key'
        ], 401);
    }

    return response()->json([
        'status' => true,
        'message' => 'Login Successful',
        'user' => $user
    ]);
}

}

