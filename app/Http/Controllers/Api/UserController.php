<?php

namespace App\Http\Controllers\Api;

use App\Models\FcmAuth;
use Illuminate\Http\Request;

class UserController extends ApiController
{
    /**
     * SEARCH USERS API
     */
    public function search(Request $request)
    {
        $user = $this->authenticate($request);

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $request->validate([
            'search' => 'required|string|min:1|max:100',
        ]);

        $search = trim($request->search);

        $users = FcmAuth::query()
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            })
            ->select([
                'id',
                'name',
                'email',
                'created_at',
            ])
            ->orderBy('name')
            ->paginate(10);

        $this->logActivity(
            $user->id,
            'user_search',
            $request,
            null,
            [
                'search' => $search,
                'results' => $users->total(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Users fetched successfully.',
            'data' => $users,
        ]);
    }
}
