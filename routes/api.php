<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LogController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TrendingController as ApiTrendingController;
use App\Http\Controllers\Api\DeviceController as ApiDeviceController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceReadingController;
use App\Http\Controllers\Api\AlarmController;
use App\Http\Controllers\Api\ConnectionLogController as ApiConnectionLogController;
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
    Route::get('/devices/latest', [ApiDeviceController::class, 'latestReadings'])->middleware('permission:view-dashboard');
    
    // Member Profile Sub-system
    Route::prefix('member')->group(function () {
        Route::put('/profile', [ProfileController::class, 'updateProfileJson']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
    });

    // Logs Sub-system
    Route::prefix('logs')->middleware('permission:view-logs')->group(function () {
        Route::get('/', [LogController::class, 'index']);
        Route::get('/devices', [LogController::class, 'devices']);
        Route::get('/export', [LogController::class, 'export'])->middleware('permission:export-logs');
    });

    // Trending Sub-system
    Route::get('/trending', [ApiTrendingController::class, 'index'])->middleware('permission:view-trending');

    // FCM Token Sub-system (Push Notifications)
    Route::post('/fcm-token', [FcmTokenController::class, 'store']);
    Route::delete('/fcm-token', [FcmTokenController::class, 'destroy']);

    // Alarm Sub-system (Mobile)
    // Alarm rules and logs
    Route::get('/alarm-rules', [AlarmController::class, 'rules'])->middleware('permission:view-alarm-rules');
    Route::get('/alarm-logs', [AlarmController::class, 'logs'])->middleware('permission:view-alarm-logs');
});

Route::middleware('auth.api-key')->group(function () {
    Route::get('/mqtt-subscriptions', [DeviceController::class, 'mqttSubscriptions']);
    Route::get('/modbus-subscriptions', [DeviceController::class, 'modbusSubscriptions']);
    Route::post('/device-readings', [DeviceReadingController::class, 'store']);
    Route::post('/fertilizer-measurements', [
    \App\Http\Controllers\Api\FertilizerMeasurementController::class,
    'store'
    ]);

    // Alarm Sub-system (mqtt_client)
    Route::get('/alarm-rules-internal', [AlarmController::class, 'internalRules']);
    Route::post('/alarm-logs', [AlarmController::class, 'storeLog']);
    Route::post('/connection-logs', [ApiConnectionLogController::class, 'store']);
});

Route::get('/terminals/{terminal}/areas', function ($terminalId) {
    return \App\Models\Area::where('terminal_id', $terminalId)
        ->select('id', 'name')
        ->get();
});
