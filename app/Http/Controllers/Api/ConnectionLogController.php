<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConnectionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConnectionLogController extends Controller
{
    /**
     * Store a connection event from middleware services.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service'  => 'required|string|max:50',
            'event'    => 'required|string|max:50',
            'message'  => 'nullable|string|max:1000',
            'metadata' => 'nullable|array',
        ]);

        $log = ConnectionLog::create($validated);

        return response()->json([
            'success' => true,
            'data'    => $log,
        ], 201);
    }
}
