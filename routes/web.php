
<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AlarmLogController;
use App\Http\Controllers\AlarmRuleController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ConnectionLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EngineeringMemoryController;
use App\Http\Controllers\FarmerDataController;
use App\Http\Controllers\FarmerActivityController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceReadingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TrendingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FertilizerRecommendationController;
use App\Http\Controllers\RekomendasiPemupukanController;

Route::middleware('auth')->group(function () {

    // Engineering Knowledge - Reasoning
    Route::get("/engineering-knowledge", [\App\Http\Controllers\EngineeringKnowledgeController::class, "index"])->name("engineering-knowledge.index");

    // Rekomendasi Pemupukan - Fuzzy Mamdani
    Route::get('/rekomendasi-pemupukan',
        [FertilizerRecommendationController::class, 'index']
    )->name('rekomendasi-pemupukan.index');

    Route::post('/rekomendasi-pemupukan/calculate',
        [FertilizerRecommendationController::class, 'calculate']
    )->name('rekomendasi-pemupukan.calculate');

    Route::get('/rekomendasi-pemupukan/export-excel',
        [FertilizerRecommendationController::class, 'exportExcel']
    )->name('rekomendasi-pemupukan.export-excel');

    // Machine Learning - Random Forest & SVM
    Route::get('/machine-learning',
        [RekomendasiPemupukanController::class, 'index']
    )->middleware('permission:view-sensors')
     ->name('machine-learning.index');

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

    // ENGINEERING MEMORY
    Route::get('/engineering-memory', [EngineeringMemoryController::class, 'index'])
        ->name('engineering-memory.index');

    Route::get('/engineering-memory/create', [EngineeringMemoryController::class, 'create'])
        ->name('engineering-memory.create');

    Route::post('/engineering-memory', [EngineeringMemoryController::class, 'store'])
        ->name('engineering-memory.store');

    Route::get('/engineering-memory/{engineeringCase}/edit', [EngineeringMemoryController::class, 'edit'])
        ->name('engineering-memory.edit');

    Route::put('/engineering-memory/{engineeringCase}', [EngineeringMemoryController::class, 'update'])
        ->name('engineering-memory.update');

    Route::delete('/engineering-memory/{engineeringCase}', [EngineeringMemoryController::class, 'destroy'])
        ->name('engineering-memory.destroy');

    // Dashboard access
    Route::middleware('permission:view-dashboard')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    });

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

    // MQTT Broker mutations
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
        Route::resource('users', UserController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    });

    // Role Management
    Route::middleware('permission:manage-roles')->group(function () {
        Route::resource('roles', RoleController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    });

    // Documentation
    Route::get('/docs/value-path-guide', fn () => view('pages.docs.value-path-guide'))->name('docs.value-path-guide');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
