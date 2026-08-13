<?php

namespace App\Http\Controllers\Api;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityController extends ApiController
{
    public function index(Request $request)
    {
        $user = $this->authenticate($request);
        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $activities = ActivityLog::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        $this->logActivity($user->id, 'activity_view', $request);

        return response()->json([
            'status' => true,
            'data' => $activities
        ]);
    }
}
