<?php

namespace App\Http\Controllers\Api;

use App\Models\DeviceToken;
use App\Models\FcmAuth;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use App\Http\Controllers\Controller as BaseController;

class ApiController extends BaseController
{
    protected function authenticate(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
            'login_key' => 'required|string|min:4|max:4',
        ]);

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('is_active', true)
            ->first();

        if ($deviceToken) {
            $user = FcmAuth::find($deviceToken->user_id);
            if (!$user || !Hash::check($request->login_key, $user->login_key)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }
            $deviceToken->update(['last_used_at' => now()]);
            return $user;
        }

        $user = FcmAuth::where('fcm_token', $request->fcm_token)->first();
        if (!$user || !Hash::check($request->login_key, $user->login_key)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        return $user;
    }

    protected function logActivity($userId, $action, Request $request, $deviceTokenId = null, $metadata = [])
    {
        ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_name' => $request->device_name,
            'device_token_id' => $deviceTokenId,
            'metadata' => $metadata,
        ]);
    }
}
