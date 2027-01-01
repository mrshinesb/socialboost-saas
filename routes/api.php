<?php

use App\Http\Controllers\AccountAccessController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonalTemplateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PortfolioDesignController;
use App\Http\Controllers\ProfileVisitController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\VisitingCardController;
use App\Http\Controllers\WikiController;
use App\Http\Middleware\ApplyRegion;
use App\Http\Middleware\RequirePersonalCustomer;
use App\Http\Middleware\RequireVerifiedCustomer;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use App\Support\PersonalPageTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/plans', fn (Request $request) => SubscriptionPlanResource::collection(SubscriptionPlan::available()->get())->resolve($request))->name('plans.index');
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('/captcha', [AccountAccessController::class, 'captcha'])->middleware('throttle:30,1,captcha')->name('captcha');
        Route::post('/register', [AuthController::class, 'register'])->middleware([ApplyRegion::class, 'throttle:5,1'])->name('register');
        Route::post('/register/promo', [CustomerController::class, 'previewPromo'])->middleware([ApplyRegion::class, 'throttle:10,1,register-promo'])->name('register.promo');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
        Route::post('/forgot-password', [AccountAccessController::class, 'recover'])->middleware('throttle:5,1,recover')->name('forgot-password');
        Route::post('/forgot-username', [AccountAccessController::class, 'recover'])->middleware('throttle:5,1,recover')->name('forgot-username');
        Route::post('/reset-password', [AccountAccessController::class, 'reset'])->middleware('throttle:5,1,reset')->name('reset-password');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/status', [AuthController::class, 'status'])->name('auth.status');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/verify', [AccountAccessController::class, 'verify'])->middleware('throttle:10,1,verify')->name('auth.verify');
        Route::post('/auth/verification-notification', [AccountAccessController::class, 'resend'])->middleware([ApplyRegion::class, 'throttle:3,10,resend'])->name('auth.verification-notification');
    });

    Route::middleware(['auth:sanctum', 'active', RequireVerifiedCustomer::class])->group(function () {
        Route::get('/me', fn (Request $request) => $request->user())->name('me');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
        Route::prefix('workspaces/{workspace}')->whereNumber('workspace')->group(function () {
            Route::get('/', [WorkspaceController::class, 'show'])->name('workspaces.show');
            Route::controller(SocialAccountController::class)->group(function () {
                Route::get('/social-accounts', 'index')->name('workspaces.social-accounts');
                Route::post('/social-accounts', 'store')->middleware('throttle:30,1')->name('workspaces.social-accounts.store');
                Route::put('/social-accounts/{account}', 'update')->whereNumber('account')->middleware('throttle:30,1')->name('workspaces.social-accounts.update');
            });
            Route::controller(DraftController::class)->group(function () {
                Route::get('/drafts', 'index')->name('workspaces.drafts.index');
                Route::post('/drafts', 'store')->name('workspaces.drafts.store');
                Route::get('/drafts/{draft}', 'show')->whereNumber('draft')->name('workspaces.drafts.show');
                Route::put('/drafts/{draft}', 'update')->whereNumber('draft')->name('workspaces.drafts.update');
                Route::delete('/drafts/{draft}', 'destroy')->whereNumber('draft')->name('workspaces.drafts.destroy');
            });
        });

        Route::get('/preferences', [RegionController::class, 'show'])->name('preferences.show');
        Route::put('/preferences', [RegionController::class, 'preferences'])->name('preferences.update');
        Route::get('/page/views', [ProfileVisitController::class, 'index'])->name('page.views');
        Route::put('/page/views/privacy', [ProfileVisitController::class, 'privacy'])->name('page.views.privacy');
        Route::prefix('page')->name('page.')->middleware(RequirePersonalCustomer::class)->group(function () {
            Route::get('/visiting-card/qr.png', [VisitingCardController::class, 'qr'])->name('visiting-card.qr');
            Route::get('/visiting-card/preview-qr.png', [VisitingCardController::class, 'previewQr'])->name('visiting-card.preview-qr');
            Route::get('/personal-templates', [PersonalTemplateController::class, 'index'])->name('personal-templates.index');
            Route::put('/personal-templates/{kind}', [PersonalTemplateController::class, 'update'])
                ->whereIn('kind', array_keys(PersonalPageTemplates::OPTIONS))->name('personal-templates.update');
            Route::prefix('wiki')->name('wiki.')->controller(WikiController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/visibility', 'visibility')->name('visibility');
                Route::get('/{entry}', 'show')->whereNumber('entry')->name('show');
                Route::put('/{entry}', 'update')->whereNumber('entry')->name('update');
                Route::delete('/{entry}', 'destroy')->whereNumber('entry')->name('destroy');
            });
        });

        Route::prefix('page')->name('page.')->controller(PageController::class)->group(function () {
            Route::get('/', 'profile')->name('show');
            Route::put('/', 'update')->name('update');
            Route::put('/category', 'category')->name('category');
            Route::get('/qr.png', 'image')->name('qr');
            Route::get('/video', 'profileVideo')->name('video.show');
            Route::post('/video', 'uploadVideo')->middleware('throttle:10,1,profile-video')->name('video.store');
            Route::delete('/video', 'removeVideo')->name('video.destroy');
            Route::get('/items', 'items')->name('items.index');
            Route::post('/items', 'save')->name('items.store');
            Route::get('/items/{id}', 'item')->whereNumber('id')->name('items.show');
            Route::put('/items/{id}', 'save')->whereNumber('id')->name('items.update');
            Route::delete('/items/{id}', 'remove')->whereNumber('id')->name('items.destroy');
            Route::get('/items/{id}/photo', 'itemPhoto')->whereNumber('id')->name('items.photo');
        });

        Route::prefix('templates')->name('templates.')->group(function () {
            Route::get('/', [TemplateController::class, 'catalog'])->name('index');
            Route::get('/{template}/preview', [TemplateController::class, 'preview'])->whereNumber('template')->name('preview');
            Route::post('/{template}', [TemplateController::class, 'select'])->whereNumber('template')->middleware('throttle:20,1,template')->name('select');
            Route::post('/{template}/checkout', [PaymentController::class, 'templateCheckout'])->whereNumber('template')->middleware('throttle:10,1,template-checkout')->name('checkout');
            Route::delete('/orders/{order}', [TemplateController::class, 'withdraw'])->whereNumber('order')->name('withdraw');
            Route::get('/{template}/paper', [PortfolioDesignController::class, 'edit'])->whereNumber('template')->name('paper.show');
            Route::put('/{template}/paper', [PortfolioDesignController::class, 'save'])->whereNumber('template')->middleware('throttle:20,1,paper-save')->name('paper.update');
            Route::get('/{template}/paper/photos/{pageId}/{slot}', [PortfolioDesignController::class, 'photo'])
                ->whereNumber(['template', 'pageId'])->name('paper.photo');
        });

        Route::prefix('subscription')->name('subscription.')->controller(PlanController::class)->group(function () {
            Route::get('/', 'subscription')->name('show');
            Route::post('/promo', 'previewPromo')->middleware('throttle:10,1,subscription-promo')->name('promo');
            Route::post('/requests/{plan}', 'requestChange')->whereNumber('plan')->middleware('throttle:10,1,subscription-request')->name('request');
            Route::post('/checkout/{plan}', [PaymentController::class, 'subscriptionCheckout'])->whereNumber('plan')->middleware('throttle:10,1,subscription-checkout')->name('checkout');
            Route::delete('/requests/{subscription}', 'withdraw')->whereNumber('subscription')->name('withdraw');
        });
    });
});
