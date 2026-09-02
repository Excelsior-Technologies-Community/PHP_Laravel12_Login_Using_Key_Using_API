<?php

namespace App\Http\Controllers\Api;

use App\Models\FcmAuth;
use App\Models\DeviceToken;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class FcmAuthController extends ApiController
{
    /**
     * REGISTER API
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:fcmauths,email',
            'login_key' => 'required|string|digits:4',
            'device_name' => 'nullable|string|max:255',
            'device_type' => 'nullable|string|max:50',
        ]);

        $fcmToken = Str::random(40);

        $user = FcmAuth::create([
            'name' => $request->name,
            'email' => $request->email,
            'login_key' => Hash::make($request->login_key),
            'fcm_token' => $fcmToken,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        $deviceToken = DeviceToken::create([
            'user_id' => $user->id,
            'token' => $fcmToken,
            'device_name' => $request->device_name ?? 'Primary Device',
            'device_type' => $request->device_type,
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        $this->logActivity(
            $user->id,
            'register',
            $request,
            $deviceToken->id,
            [
                'email' => $user->email,
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'User Registered Successfully',
            'data' => $user,
        ]);
    }

    /**
     * LOGIN API
     */
    public function login(Request $request)
    {
        $request->validate([
            'login_key' => 'required|string|digits:4',
            'fcm_token' => 'required|string',
        ]);

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('is_active', true)
            ->first();

        if ($deviceToken) {
            $user = FcmAuth::find($deviceToken->user_id);
        } else {
            $user = FcmAuth::where(
                'fcm_token',
                $request->fcm_token
            )->first();
        }

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | Check account lock
        |--------------------------------------------------------------------------
        */

        if ($user->locked_until && now()->lessThan($user->locked_until)) {

            $remainingSeconds = now()->diffInSeconds(
                $user->locked_until,
                false
            );

            $remainingMinutes = max(
                1,
                ceil($remainingSeconds / 60)
            );

            return response()->json([
                'status' => false,
                'message' => 'Account temporarily locked due to multiple failed login attempts.',
                'locked_until' => $user->locked_until->toDateTimeString(),
                'retry_after_minutes' => $remainingMinutes,
            ], 423);
        }

        /*
        |--------------------------------------------------------------------------
        | Automatically unlock
        |--------------------------------------------------------------------------
        */

        if (
            $user->locked_until &&
            now()->greaterThanOrEqualTo($user->locked_until)
        ) {
            $user->update([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Check Login Key
        |--------------------------------------------------------------------------
        */

        if (!Hash::check($request->login_key, $user->login_key)) {

            $attempts = $user->failed_login_attempts + 1;

            if ($attempts >= 3) {

                $user->update([
                    'failed_login_attempts' => $attempts,
                    'locked_until' => now()->addMinutes(5),
                ]);

                $this->logActivity(
                    $user->id,
                    'login_locked',
                    $request,
                    $deviceToken?->id,
                    [
                        'failed_attempts' => $attempts,
                        'locked_for_minutes' => 5,
                    ]
                );

                return response()->json([
                    'status' => false,
                    'message' => 'Too many failed login attempts. Account locked for 5 minutes.',
                    'locked_until' => $user->locked_until->toDateTimeString(),
                    'retry_after_minutes' => 5,
                ], 423);
            }

            $user->update([
                'failed_login_attempts' => $attempts,
            ]);

            $remainingAttempts = 3 - $attempts;

            $this->logActivity(
                $user->id,
                'login_failed',
                $request,
                $deviceToken?->id,
                [
                    'failed_attempts' => $attempts,
                    'remaining_attempts' => $remainingAttempts,
                ]
            );

            return response()->json([
                'status' => false,
                'message' => 'Invalid login key.',
                'failed_attempts' => $attempts,
                'remaining_attempts' => $remainingAttempts,
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | Successful Login
        |--------------------------------------------------------------------------
        */

        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        if ($deviceToken) {

            $deviceToken->update([
                'last_used_at' => now(),
            ]);

            $this->logActivity(
                $user->id,
                'login',
                $request,
                $deviceToken->id
            );
        } else {

            $this->logActivity(
                $user->id,
                'login',
                $request
            );
        }

        return response()->json([
            'status' => true,
            'message' => 'Login Successful',
            'user' => $user,
        ]);
    }

    /**
     * LOGOUT API
     */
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

            $deviceToken->update([
                'is_active' => false,
            ]);

            $this->logActivity(
                $user->id,
                'logout',
                $request,
                $deviceToken->id
            );

            $hasActiveDevices = DeviceToken::where('user_id', $user->id)
                ->where('is_active', true)
                ->exists();

            if (!$hasActiveDevices) {
                $user->update([
                    'fcm_token' => null,
                ]);
            }
        } else {

            $user->update([
                'fcm_token' => null,
            ]);

            $this->logActivity(
                $user->id,
                'logout',
                $request
            );
        }

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * GET PROFILE API
     */
    public function getProfile(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $this->logActivity(
            $user->id,
            'profile_view',
            $request
        );

        return response()->json([
            'status' => true,
            'data' => $user,
        ]);
    }

    /**
     * UPDATE PROFILE API
     */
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

        $user->update(
            $request->only('name', 'email')
        );

        $this->logActivity(
            $user->id,
            'profile_update',
            $request,
            null,
            $request->only('name', 'email')
        );

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'data' => $user,
        ]);
    }

    /**
     * CHANGE LOGIN KEY API
     */
    public function changeLoginKey(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $request->validate([
            'old_login_key' => 'required|string|digits:4',
            'new_login_key' => 'required|string|digits:4|confirmed',
        ]);

        if (!Hash::check($request->old_login_key, $user->login_key)) {

            return response()->json([
                'status' => false,
                'message' => 'Invalid old login key',
            ], 401);
        }

        $user->update([
            'login_key' => Hash::make($request->new_login_key),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        $this->logActivity(
            $user->id,
            'key_change',
            $request
        );

        return response()->json([
            'status' => true,
            'message' => 'Login key changed successfully',
        ]);
    }

    /**
     * REFRESH FCM TOKEN API
     */
    public function refreshFcmToken(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $deviceToken = DeviceToken::where('token', $request->fcm_token)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if (!$deviceToken) {
            return response()->json([
                'status' => false,
                'message' => 'Current device token not found.',
            ], 404);
        }

        $oldToken = $deviceToken->token;

        do {
            $newToken = Str::random(40);
        } while (
            DeviceToken::where('token', $newToken)->exists()
        );

        $deviceToken->update([
            'token' => $newToken,
            'device_name' => $request->device_name
                ?? $deviceToken->device_name,
            'device_type' => $request->device_type
                ?? $deviceToken->device_type,
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        if ($user->fcm_token === $oldToken) {
            $user->update([
                'fcm_token' => $newToken,
            ]);
        }

        $this->logActivity(
            $user->id,
            'fcm_token_refreshed',
            $request,
            $deviceToken->id,
            [
                'old_token' => substr($oldToken, 0, 8) . '********',
                'new_token' => substr($newToken, 0, 8) . '********',
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'New FCM token generated successfully.',
            'data' => [
                'device_id' => $deviceToken->id,
                'new_fcm_token' => $newToken,
                'device_name' => $deviceToken->device_name,
                'device_type' => $deviceToken->device_type,
                'last_used_at' => $deviceToken->last_used_at,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | NEW FUNCTIONALITY 1
    |--------------------------------------------------------------------------
    | REGENERATE LOGIN KEY
    |--------------------------------------------------------------------------
    */

    public function regenerateLoginKey(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $newLoginKey = str_pad(
            random_int(0, 9999),
            4,
            '0',
            STR_PAD_LEFT
        );

        $user->update([
            'login_key' => Hash::make($newLoginKey),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        $this->logActivity(
            $user->id,
            'login_key_regenerated',
            $request
        );

        return response()->json([
            'status' => true,
            'message' => 'New login key generated successfully.',
            'login_key' => $newLoginKey,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | NEW FUNCTIONALITY 2
    |--------------------------------------------------------------------------
    | DELETE ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function deleteAccount(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        /*
        |----------------------------------------------------------------------
        | Log before deleting the user
        |----------------------------------------------------------------------
        */

        $this->logActivity(
            $user->id,
            'account_deleted',
            $request,
            null,
            [
                'email' => $user->email,
            ]
        );

        /*
        |----------------------------------------------------------------------
        | Delete devices
        |----------------------------------------------------------------------
        */

        DeviceToken::where('user_id', $user->id)->delete();

        /*
        |----------------------------------------------------------------------
        | Delete activity logs
        |----------------------------------------------------------------------
        */

        ActivityLog::where('user_id', $user->id)->delete();

        /*
        |----------------------------------------------------------------------
        | Delete user
        |----------------------------------------------------------------------
        */

        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'Account deleted successfully.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | NEW FUNCTIONALITY 3
    |--------------------------------------------------------------------------
    | LOGOUT FROM ALL DEVICES
    |--------------------------------------------------------------------------
    */

    public function logoutAllDevices(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $updatedDevices = DeviceToken::where('user_id', $user->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
            ]);

        $user->update([
            'fcm_token' => null,
        ]);

        $this->logActivity(
            $user->id,
            'logout_all_devices',
            $request,
            null,
            [
                'devices_logged_out' => $updatedDevices,
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Logged out from all devices successfully.',
            'devices_logged_out' => $updatedDevices,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | NEW FUNCTIONALITY 6
    |--------------------------------------------------------------------------
    | ACCOUNT STATISTICS
    |--------------------------------------------------------------------------
    */

    public function accountStats(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $totalDevices = DeviceToken::where(
            'user_id',
            $user->id
        )->count();

        $activeDevices = DeviceToken::where('user_id', $user->id)
            ->where('is_active', true)
            ->count();

        $inactiveDevices = DeviceToken::where('user_id', $user->id)
            ->where('is_active', false)
            ->count();

        $totalActivities = ActivityLog::where(
            'user_id',
            $user->id
        )->count();

        $failedLogins = ActivityLog::where('user_id', $user->id)
            ->where('action', 'login_failed')
            ->count();

        $successfulLogins = ActivityLog::where('user_id', $user->id)
            ->where('action', 'login')
            ->count();

        $this->logActivity(
            $user->id,
            'account_stats_view',
            $request
        );

        return response()->json([
            'status' => true,
            'message' => 'Account statistics fetched successfully.',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'total_devices' => $totalDevices,
                'active_devices' => $activeDevices,
                'inactive_devices' => $inactiveDevices,
                'total_activities' => $totalActivities,
                'successful_logins' => $successfulLogins,
                'failed_logins' => $failedLogins,
                'account_created_at' => $user->created_at,
            ],
        ]);
    }
}
