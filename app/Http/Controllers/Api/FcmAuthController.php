<?php

namespace App\Http\Controllers\Api;

use App\Models\FcmAuth;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class FcmAuthController extends ApiController
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:fcmauths,email',
            'login_key' => 'required|string|min:4|max:4',
            'device_name' => 'nullable|string|max:255',
            'device_type' => 'nullable|string|max:50',
        ]);

        $fcmToken = Str::random(40);

        $user = FcmAuth::create([
            'name' => $request->name,
            'email' => $request->email,
            'login_key' => Hash::make($request->login_key),
            'fcm_token' => $fcmToken,
        ]);

        DeviceToken::create([
            'user_id' => $user->id,
            'token' => $fcmToken,
            'device_name' => $request->device_name ?? 'Primary Device',
            'device_type' => $request->device_type,
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        $this->logActivity($user->id, 'register', $request, null, ['email' => $user->email]);

        return response()->json([
            'status' => true,
            'message' => 'User Registered Successfully',
            'data' => $user
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login_key' => 'required|string|min:4|max:4',
            'fcm_token' => 'required|string',
        ]);

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('is_active', true)
            ->first();

        if ($deviceToken) {
            $user = FcmAuth::find($deviceToken->user_id);
            if (!$user || !Hash::check($request->login_key, $user->login_key)) {
                if ($user) {
                    $this->logActivity($user->id, 'login_failed', $request);
                }
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }
            $deviceToken->update(['last_used_at' => now()]);
            $this->logActivity($user->id, 'login', $request, $deviceToken->id);
            return response()->json([
                'status' => true,
                'message' => 'Login Successful',
                'user' => $user
            ]);
        }

        $user = FcmAuth::where('fcm_token', $request->fcm_token)->first();
        if (!$user || !Hash::check($request->login_key, $user->login_key)) {
            if ($user) {
                $this->logActivity($user->id, 'login_failed', $request);
            }
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        $this->logActivity($user->id, 'login', $request);
        return response()->json([
            'status' => true,
            'message' => 'Login Successful',
            'user' => $user
        ]);
    }

    public function logout(Request $request)
    {
        $user = $this->authenticate($request);
        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('user_id', $user->id)
            ->first();

        if ($deviceToken) {
            $deviceToken->update(['is_active' => false]);
            $this->logActivity($user->id, 'logout', $request, $deviceToken->id);

            $hasActiveDevices = DeviceToken::where('user_id', $user->id)
                ->where('is_active', true)
                ->exists();
            if (!$hasActiveDevices) {
                $user->update(['fcm_token' => null]);
            }
        } else {
            $user->update(['fcm_token' => null]);
            $this->logActivity($user->id, 'logout', $request);
        }

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    public function getProfile(Request $request)
    {
        $user = $this->authenticate($request);
        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $this->logActivity($user->id, 'profile_view', $request);

        return response()->json([
            'status' => true,
            'data' => $user
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $this->authenticate($request);
        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:fcmauths,email,' . $user->id,
        ]);

        $user->update($request->only('name', 'email'));

        $this->logActivity($user->id, 'profile_update', $request, null, $request->only('name', 'email'));

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'data' => $user
        ]);
    }

    public function changeLoginKey(Request $request)
    {
        $user = $this->authenticate($request);
        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $request->validate([
            'old_login_key' => 'required|string|min:4|max:4',
            'new_login_key' => 'required|string|min:4|max:4|confirmed',
        ]);

        if (!Hash::check($request->old_login_key, $user->login_key)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid old login key'
            ], 401);
        }

        $user->update([
            'login_key' => Hash::make($request->new_login_key)
        ]);

        $this->logActivity($user->id, 'key_change', $request);

        return response()->json([
            'status' => true,
            'message' => 'Login key changed successfully'
        ]);
    }
}
