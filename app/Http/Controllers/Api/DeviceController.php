<?php

namespace App\Http\Controllers\Api;

use App\Models\DeviceToken;
use Illuminate\Http\Request;

class DeviceController extends ApiController
{
    /**
     * GET ALL DEVICES
     */
    public function index(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $devices = DeviceToken::where(
            'user_id',
            $user->id
        )
            ->orderByDesc('last_used_at')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $devices,
        ]);
    }

    /**
     * ADD DEVICE
     */
    public function store(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $request->validate([
            'new_fcm_token' => 'required|string|unique:device_tokens,token',
            'device_name' => 'nullable|string|max:255',
            'device_type' => 'nullable|string|max:50',
        ]);

        $deviceToken = DeviceToken::create([
            'user_id' => $user->id,
            'token' => $request->new_fcm_token,
            'device_name' => $request->device_name ?? 'New Device',
            'device_type' => $request->device_type,
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        $this->logActivity(
            $user->id,
            'device_added',
            $request,
            $deviceToken->id
        );

        return response()->json([
            'status' => true,
            'message' => 'Device added successfully',
            'data' => $deviceToken,
        ]);
    }

    /**
     * REMOVE DEVICE
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $deviceToken = DeviceToken::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$deviceToken) {
            return response()->json([
                'status' => false,
                'message' => 'Device not found',
            ], 404);
        }

        $deviceToken->update([
            'is_active' => false,
        ]);

        $this->logActivity(
            $user->id,
            'device_removed',
            $request,
            $deviceToken->id
        );

        return response()->json([
            'status' => true,
            'message' => 'Device removed successfully',
        ]);
    }

    /**
     * ACTIVATE / DEACTIVATE DEVICE
     */
    public function toggleStatus(Request $request, $id)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $deviceToken = DeviceToken::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$deviceToken) {
            return response()->json([
                'status' => false,
                'message' => 'Device not found.',
            ], 404);
        }

        $deviceToken->update([
            'is_active' => !$deviceToken->is_active,
        ]);

        $status = $deviceToken->is_active
            ? 'activated'
            : 'deactivated';

        $this->logActivity(
            $user->id,
            'device_status_changed',
            $request,
            $deviceToken->id,
            [
                'new_status' => $status,
            ]
        );

        return response()->json([
            'status' => true,
            'message' => "Device {$status} successfully.",
            'data' => [
                'device_id' => $deviceToken->id,
                'is_active' => $deviceToken->is_active,
                'device_name' => $deviceToken->device_name,
                'device_type' => $deviceToken->device_type,
            ],
        ]);
    }
}
