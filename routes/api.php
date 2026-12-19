<?php

use App\Http\Controllers\AccountAccessController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use App\Http\Middleware\RequireVerifiedCustomer;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/plans', fn () => SubscriptionPlan::available()->get(['id', 'name', 'price_minor', 'currency', 'billing_interval']));
    Route::prefix('auth')->group(function () {
        Route::get('/captcha', [AccountAccessController::class, 'captcha'])->middleware('throttle:30,1,captcha')->name('captcha');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/verify', [AccountAccessController::class, 'verify'])->middleware('throttle:10,1,verify');
        Route::post('/auth/verification-notification', [AccountAccessController::class, 'resend'])->middleware('throttle:3,10,resend');
    });

    Route::middleware(['auth:sanctum', 'active', RequireVerifiedCustomer::class])->group(function () {
        Route::get('/me', fn (Request $request) => $request->user());
        Route::get('/workspaces', [WorkspaceController::class, 'index']);
        Route::get('/workspaces/{workspace}', [WorkspaceController::class, 'show']);
        Route::get('/dashboard', [DashboardController::class, 'index']);
    });
});
