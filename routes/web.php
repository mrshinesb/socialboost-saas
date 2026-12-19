<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\TemplateController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::view('/login', 'customer.auth', ['register' => false])->name('login');
    Route::view('/register', 'customer.auth', ['register' => true])->name('register');
    Route::post('/login', [CustomerController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/register', [CustomerController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::prefix('dashboard/templates')->name('templates.')->controller(TemplateController::class)->group(function () {
        Route::get('/', 'catalog')->name('index');
        Route::get('/{template}/preview', 'preview')->name('preview');
        Route::post('/{template}', 'select')->middleware('throttle:20,1')->name('select');
        Route::delete('/orders/{order}', 'withdraw')->name('withdraw');
    });
    Route::get('/dashboard/plans', [PlanController::class, 'compare'])->name('plans');
    Route::post('/dashboard/plans/promo', [PlanController::class, 'previewPromo'])->middleware('throttle:10,1')->name('plans.promo');
    Route::post('/dashboard/plans/{plan}', [PlanController::class, 'requestChange'])->middleware('throttle:10,1')->name('plans.request');
    Route::delete('/dashboard/plans/request/{subscription}', [PlanController::class, 'withdraw'])->name('plans.withdraw');
    Route::controller(PageController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::get('/dashboard/profile', 'profile')->name('profile');
        Route::put('/dashboard/profile', 'update')->name('profile.update');
        Route::put('/dashboard/category', 'category')->name('category');
        Route::get('/dashboard/qr', 'qr')->name('qr');
        Route::get('/dashboard/qr.png', 'image')->name('qr.image');
        Route::post('/dashboard/items', 'save')->name('items.store');
        Route::put('/dashboard/items/{id}', 'save')->whereNumber('id')->name('items.update');
        Route::delete('/dashboard/items/{id}', 'remove')->whereNumber('id')->name('items.destroy');
    });
    Route::post('/workspaces/{workspace}/drafts', [CustomerController::class, 'storeDraft'])
        ->whereNumber('workspace')->name('drafts.store');
    Route::post('/logout', [CustomerController::class, 'logout'])->name('logout');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [CustomerController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.store');
});

Route::post('/admin/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')->name('admin.logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:'.implode('|', User::ADMIN_ROLES)])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::prefix('templates')->name('templates.')->middleware('can:settings.manage')->controller(TemplateController::class)->group(function () {
        Route::get('/', 'admin')->name('index');
        Route::get('/create', 'form')->name('create');
        Route::get('/{template}/edit', 'form')->name('edit');
        Route::get('/{template}/preview', 'sample')->name('preview');
        Route::post('/', 'save')->name('store');
        Route::put('/{template}', 'save')->name('update');
        Route::patch('/orders/{order}', 'review')->name('review');
    });
    Route::prefix('promos')->name('promos.')->controller(PromoController::class)
        ->middleware(['can:subscriptions.view', 'can:subscriptions.manage'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'form')->name('create');
            Route::get('/bulk', 'form')->name('bulk');
            Route::post('/bulk', 'generate')->middleware('throttle:10,1')->name('generate');
            Route::get('/batches/{batch}/csv', 'download')->whereUuid('batch')->name('download');
            Route::get('/{promo}/edit', 'form')->name('edit');
            Route::post('/', 'save')->name('store');
            Route::put('/{promo}', 'save')->name('update');
        });
    Route::prefix('plans')->name('plans.')->controller(PlanController::class)->middleware('can:subscriptions.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::middleware('can:subscriptions.manage')->group(function () {
            Route::get('/create', 'form')->name('create');
            Route::get('/{plan}/edit', 'form')->name('edit');
            Route::post('/', 'save')->name('store');
            Route::put('/{plan}', 'save')->name('update');
            Route::patch('/requests/{subscription}', 'review')->name('review');
            Route::put('/customers/{id}/assign', 'assign')->middleware('can:users.view')->name('assign');
        });
    });
    Route::prefix('customers')->name('customers.')->controller(AccountController::class)
        ->middleware('can:users.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::get('/{id}/qr.png', 'qr')->whereNumber('id')->name('qr');
            Route::patch('/{id}', 'update')->whereNumber('id')->middleware('can:users.manage')->name('update');
        });
});

Route::get('/p/{page:public_id}', [PageController::class, 'show'])->name('page.show');
Route::get('/media/{item}', [PageController::class, 'photo'])->name('items.photo');
