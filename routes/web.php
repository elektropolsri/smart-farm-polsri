<?php


use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AlarmLogController;
use App\Http\Controllers\AlarmRuleController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ConnectionLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EngineeringCaseController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceReadingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TrendingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FarmerDataController;
use App\Http\Controllers\FarmerActivityController;
use App\Http\Controllers\EngineeringKnowledgeController;
use App\Http\Controllers\AdaptiveRecommendationController;

Route::middleware('auth')->group(function () {
    // Dashboard access
    Route::middleware('permission:view-dashboard')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    });

    // DATA PETANI
    Route::get('/data-petani', [FarmerDataController::class, 'index'])
        ->name('farmer.index');

    Route::post('/data-petani', [FarmerDataController::class, 'store'])
        ->name('farmer.store');

    Route::get('/data-petani/tambah', [FarmerDataController::class, 'create'])
        ->name('farmer.create');

    // AKTIVITAS PETANI
    Route::get('/data-petani/aktivitas', [FarmerActivityController::class, 'create'])
        ->name('farmer.activity.create');

    Route::post('/data-petani/aktivitas', [FarmerActivityController::class, 'store'])
        ->name('farmer.activity.store');

// ENGINEERING KNOWLEDGE
Route::get('/engineering-knowledge',
    [EngineeringKnowledgeController::class, 'index']
)->name('engineering-knowledge.index');

// Engineering Memory - Case Memory
Route::prefix('engineering-memory')->group(function () {

    Route::get('/cases', [EngineeringCaseController::class, 'index'])
        ->name('engineering-cases.index');

    Route::get('/cases/create', [EngineeringCaseController::class, 'create'])
        ->name('engineering-cases.create');

    Route::post('/cases', [EngineeringCaseController::class, 'store'])
        ->name('engineering-cases.store');

    Route::get('/cases/{case}', [EngineeringCaseController::class, 'show'])
        ->name('engineering-cases.show');

    Route::get('/cases/{case}/edit', [EngineeringCaseController::class, 'edit'])
        ->name('engineering-cases.edit');

    Route::put('/cases/{case}', [EngineeringCaseController::class, 'update'])
        ->name('engineering-cases.update');

    Route::delete('/cases/{case}', [EngineeringCaseController::class, 'destroy'])
        ->name('engineering-cases.destroy');

    Route::delete('/cases', [EngineeringCaseController::class, 'destroyAll'])
        ->name('engineering-cases.destroy-all');
});

// Adaptive Recommendation
Route::get('/adaptive-recommendation', [AdaptiveRecommendationController::class, 'index'])
    ->name('adaptive-recommendation.index');

    // Area Read
    Route::middleware('permission:view-areas')->group(function () {
        Route::get('areas', [AreaController::class, 'index'])->name('areas.index');
    });

    // Node Read
    Route::middleware('permission:view-sensors')->group(function () {
        Route::get('nodes', [\App\Http\Controllers\NodeController::class, 'index'])->name('nodes.index');
        Route::get('nodes/{node}', [\App\Http\Controllers\NodeController::class, 'show'])->name('nodes.show');
    });

    Route::middleware('permission:view-mqtt-brokers')->group(function () {
        Route::get('mqtt-brokers', [\App\Http\Controllers\MqttBrokerController::class, 'index'])->name('mqtt-brokers.index');
    });

    // Device Read
    Route::middleware('permission:view-parameters')->group(function () {
        Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    });

    // Alarm Rules Read
    Route::middleware('permission:view-alarm-rules')->group(function () {
        Route::get('alarm-rules', [AlarmRuleController::class, 'index'])->name('alarm-rules.index');
    });

    // Area mutations
    Route::middleware('permission:manage-areas')->group(function () {
        Route::post('areas', [AreaController::class, 'store'])->name('areas.store');
        Route::get('areas/{area}/edit', [AreaController::class, 'edit'])->name('areas.edit');
        Route::put('areas/{area}', [AreaController::class, 'update'])->name('areas.update');
        Route::delete('areas/{area}', [AreaController::class, 'destroy'])->name('areas.destroy');
    });

    // Node mutations
    Route::middleware('permission:manage-sensors')->group(function () {
        Route::post('nodes', [\App\Http\Controllers\NodeController::class, 'store'])->name('nodes.store');
        Route::get('nodes/{node}/edit', [\App\Http\Controllers\NodeController::class, 'edit'])->name('nodes.edit');
        Route::put('nodes/{node}', [\App\Http\Controllers\NodeController::class, 'update'])->name('nodes.update');
        Route::delete('nodes/{node}', [\App\Http\Controllers\NodeController::class, 'destroy'])->name('nodes.destroy');
    });

    Route::middleware('permission:manage-mqtt-brokers')->group(function () {
        Route::post('mqtt-brokers', [\App\Http\Controllers\MqttBrokerController::class, 'store'])->name('mqtt-brokers.store');
        Route::put('mqtt-brokers/{mqtt_broker}', [\App\Http\Controllers\MqttBrokerController::class, 'update'])->name('mqtt-brokers.update');
        Route::delete('mqtt-brokers/{mqtt_broker}', [\App\Http\Controllers\MqttBrokerController::class, 'destroy'])->name('mqtt-brokers.destroy');
    });

    // Device mutations
    Route::middleware('permission:manage-parameters')->group(function () {
        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::get('devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
        Route::put('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });

    // Alarm Rules mutations
    Route::middleware('permission:manage-alarm-rules')->group(function () {
        Route::post('alarm-rules', [AlarmRuleController::class, 'store'])->name('alarm-rules.store');
        Route::get('alarm-rules/{alarm_rule}/edit', [AlarmRuleController::class, 'edit'])->name('alarm-rules.edit');
        Route::put('alarm-rules/{alarm_rule}', [AlarmRuleController::class, 'update'])->name('alarm-rules.update');
        Route::delete('alarm-rules/{alarm_rule}', [AlarmRuleController::class, 'destroy'])->name('alarm-rules.destroy');
    });

    // Logs & History
    Route::middleware('permission:view-logs')->group(function () {
        Route::get('/logs', [DeviceReadingController::class, 'index'])->name('logs.index');
        Route::post('/logs/filter', [DeviceReadingController::class, 'filter'])->name('logs.filter');
    });

    Route::get('/trending', [TrendingController::class, 'index'])->name('trending.index')->middleware('permission:view-trending');
    Route::get('/alarm-logs', [AlarmLogController::class, 'index'])->name('alarm-logs.index')->middleware('permission:view-alarm-logs');
    Route::get('/connection-logs', [ConnectionLogController::class, 'index'])->name('connection-logs.index')->middleware('permission:view-connection-logs');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index')->middleware('permission:view activity logs');

    // User Management
    Route::middleware('permission:manage-users')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'edit', 'update',  'destroy']);
    });

    // Role Management
    Route::middleware('permission:manage-roles')->group(function () {
        Route::resource('roles', RoleController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    });

    // Documentation
    Route::get('/docs/value-path-guide', fn () => view('pages.docs.value-path-guide'))->name('docs.value-path-guide');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
