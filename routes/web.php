<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BellScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManualBellController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\SettingController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route(User::query()->where('role', 'admin')->exists() ? 'login' : 'setup');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/setup', [AuthController::class, 'setup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'storeAdmin'])->middleware('throttle:5,1')->name('setup.store');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/schedules', [BellScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules/{schedule}/playback-history', [BellScheduleController::class, 'recordBrowserPlayback'])->name('schedules.playback-history');
    Route::post('/manual-bell', [ManualBellController::class, 'store'])->name('manual-bell.store');
    Route::get('/manual-bell/audio', [ManualBellController::class, 'audio'])->name('manual-bell.audio');

    Route::middleware('admin')->group(function (): void {
        Route::get('/schedules/create', [BellScheduleController::class, 'create'])->name('schedules.create');
        Route::post('/schedules', [BellScheduleController::class, 'store'])->name('schedules.store');
        Route::get('/schedules/{schedule}/edit', [BellScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('/schedules/{schedule}', [BellScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [BellScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/sounds', [SettingController::class, 'storeSound'])->name('settings.sounds.store');
        Route::delete('/settings/sounds/{sound}', [SettingController::class, 'destroySound'])->name('settings.sounds.destroy');

        Route::get('/operators', [OperatorController::class, 'index'])->name('operators.index');
        Route::get('/operators/create', [OperatorController::class, 'create'])->name('operators.create');
        Route::post('/operators', [OperatorController::class, 'store'])->name('operators.store');
        Route::get('/operators/{operator}/edit', [OperatorController::class, 'edit'])->name('operators.edit');
        Route::put('/operators/{operator}', [OperatorController::class, 'update'])->name('operators.update');
        Route::delete('/operators/{operator}', [OperatorController::class, 'destroy'])->name('operators.destroy');
    });
});
