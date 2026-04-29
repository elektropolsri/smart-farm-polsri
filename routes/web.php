<?php


use App\Http\Controllers\AlarmLogController;
use App\Http\Controllers\AlarmRuleController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ConnectionLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceReadingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\TrendingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/logs', [DeviceReadingController::class, 'index'])->name('logs.index');
    Route::post('/logs/filter', [DeviceReadingController::class, 'filter'])->name('logs.filter');
    Route::get('/trending', [TrendingController::class, 'index'])->name('trending.index');
    Route::resource('areas', AreaController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    Route::get('/nodes/{node}', [\App\Http\Controllers\NodeController::class, 'show'])->name('nodes.show');
    Route::resource('nodes', \App\Http\Controllers\NodeController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    Route::resource('devices', DeviceController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    Route::resource('alarm-rules', AlarmRuleController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
  
    Route::get('/alarm-logs', [AlarmLogController::class, 'index'])->name('alarm-logs.index');
    Route::get('/connection-logs', [ConnectionLogController::class, 'index'])->name('connection-logs.index');
  
    Route::resource('users', UserController::class)->only(['index', 'store', 'edit', 'update',  'destroy']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
