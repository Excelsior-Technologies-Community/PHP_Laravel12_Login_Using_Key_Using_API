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
    /**
     * Authenticate user using FCM token + login key.
     */
    protected function authenticate(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
            'login_key' => 'required|string|digits:4',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Find active device
        |--------------------------------------------------------------------------
        */

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('is_active', true)
            ->first();

        if ($deviceToken) {

            $user = FcmAuth::find($deviceToken->user_id);

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not found',
                ], 401);
            }

            /*
            |--------------------------------------------------------------------------
            | Check temporary lock
            |--------------------------------------------------------------------------
            */

            if ($user->locked_until && now()->lessThan($user->locked_until)) {

                $remainingSeconds = now()->diffInSeconds(
                    $user->locked_until,
                    false
                );

                return response()->json([
                    'status' => false,
                    'message' => 'Account temporarily locked.',
                    'locked_until' => $user->locked_until->toDateTimeString(),
                    'retry_after_minutes' => max(
                        1,
                        ceil($remainingSeconds / 60)
                    ),
                ], 423);
            }

            /*
            |--------------------------------------------------------------------------
            | Login key verification
            |--------------------------------------------------------------------------
            */

            if (!Hash::check($request->login_key, $user->login_key)) {

                return response()->json([
                    'status' => false,
                    'message' => 'Invalid credentials',
                ], 401);
            }

            $deviceToken->update([
                'last_used_at' => now(),
            ]);

            return $user;
        }

        /*
        |--------------------------------------------------------------------------
        | Backward compatibility with original FCM token
        |--------------------------------------------------------------------------
        */

        $user = FcmAuth::where(
            'fcm_token',
            $request->fcm_token
        )->first();

        if (!$user || !Hash::check(
            $request->login_key,
            $user->login_key
        )) {

            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        return $user;
    }

    /**
     * Store activity log.
     */
    protected function logActivity(
        $userId,
        $action,
        Request $request,
        $deviceTokenId = null,
        $metadata = []
    ) {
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
