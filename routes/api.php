<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LogController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TrendingController as ApiTrendingController;
use App\Http\Controllers\Api\DeviceController as ApiDeviceController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceReadingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/devices/latest', [ApiDeviceController::class, 'latestReadings']);
    
    // Member Profile Sub-system
    Route::prefix('member')->group(function () {
        Route::put('/profile', [ProfileController::class, 'updateProfileJson']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
    });

    // Logs Sub-system
    Route::prefix('logs')->group(function () {
        Route::get('/', [LogController::class, 'index']);
        Route::get('/devices', [LogController::class, 'devices']);
        Route::get('/export', [LogController::class, 'export']);
    });

    // Trending Sub-system
    Route::get('/trending', [ApiTrendingController::class, 'index']);

    // FCM Token Sub-system (Push Notifications)
    Route::post('/fcm-token', [FcmTokenController::class, 'store']);
    Route::delete('/fcm-token', [FcmTokenController::class, 'destroy']);

    // Alarm Sub-system (Mobile)
    Route::get('/alarm-rules', function () {
        $rules = \App\Models\AlarmRule::with(['device' => function ($q) {
            $q->withTrashed()->select('id', 'name', 'unit', 'type');
        }])->where('is_enabled', true)->get();
        return response()->json(['success' => true, 'data' => $rules]);
    });
    
    Route::get('/alarm-logs', function (\Illuminate\Http\Request $request) {
        $query = \App\Models\AlarmLog::with(['device' => function ($q) {
            $q->withTrashed()->select('id', 'name', 'unit');
        }])->orderBy('created_at', 'desc');
        
        if ($request->filled('device_id')) {
            $query->where('device_id', $request->device_id);
        }
        
        $logs = $query->limit($request->input('limit', 50))->get();
        return response()->json(['success' => true, 'data' => $logs]);
    });
});

Route::middleware('auth.api-key')->group(function () {
    Route::get('/mqtt-subscriptions', [DeviceController::class, 'mqttSubscriptions']);
    Route::post('/device-readings', [DeviceReadingController::class, 'store']);

    // Alarm Sub-system (mqtt_client)
    Route::get('/alarm-rules-internal', function () {
        return \App\Models\AlarmRule::with(['device' => function ($q) {
            $q->select('id', 'name', 'unit');
        }])->where('is_enabled', true)->get();
    });
    Route::post('/alarm-logs', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'device_id' => 'required|exists:devices,id',
            'alarm_level' => 'required|string|max:50',
            'value' => 'required|numeric',
            'message' => 'nullable|string|max:500',
        ]);
        return \App\Models\AlarmLog::create($request->only(['device_id', 'alarm_level', 'value', 'message']));
    });
});

Route::get('/terminals/{terminal}/areas', function ($terminalId) {
    return \App\Models\Area::where('terminal_id', $terminalId)
        ->select('id', 'name')
        ->get();
});
