<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    /**
     * Register or update an FCM token for the authenticated user.
     * Mobile calls this on login and on token refresh.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string'],
            'platform'  => ['required', 'in:android,ios'],
        ]);

        $user = $request->user();

        $token = FcmToken::updateOrCreate(
            [
                'user_id'   => $user->id,
                'fcm_token' => $validated['fcm_token'],
            ],
            [
                'platform' => $validated['platform'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token registered successfully.',
            'data'    => $token,
        ]);
    }

    /**
     * Remove an FCM token (called on logout).
     */
    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $user = $request->user();

        $deleted = FcmToken::where('user_id', $user->id)
            ->where('fcm_token', $validated['fcm_token'])
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $deleted ? 'FCM token removed.' : 'FCM token not found.',
            'data'    => null,
        ]);
    }
}
