<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\WorkspaceController;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', fn (\Illuminate\Http\Request $request) => $request->user());
        Route::get('/workspaces', [WorkspaceController::class, 'index']);
        Route::get('/workspaces/{workspace}', [WorkspaceController::class, 'show']);
        Route::get('/dashboard', [DashboardController::class, 'index']);
    });
});
