<?php

use App\Http\Controllers\AccountAccessController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPrivacyController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonalTemplateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PortfolioDesignController;
use App\Http\Controllers\ProfileVisitController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TemplateImportController;
use App\Http\Controllers\VisitingCardController;
use App\Http\Controllers\WikiController;
use App\Http\Controllers\WikiPageController;
use App\Http\Middleware\RequirePersonalCustomer;
use App\Http\Middleware\RequireVerifiedCustomer;
use App\Models\User;
use App\Support\PersonalPageTemplates;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/favicon.png', [SettingsController::class, 'icon'])->name('branding.icon');
Route::view('/privacy-policy', 'customer.privacy-policy')->name('customer.privacy');
Route::view('/delete-account', 'customer.delete-account')->name('customer.deletion');
Route::post('/delete-account', [CustomerPrivacyController::class, 'requestDeletion'])
    ->middleware('throttle:5,10')->name('customer.deletion.request');
Route::get('/delete-account/confirm/{user}', [CustomerPrivacyController::class, 'confirm'])
    ->whereNumber('user')->middleware('signed')->name('customer.deletion.confirm');
Route::post('/delete-account/confirm/{user}', [CustomerPrivacyController::class, 'destroy'])
    ->whereNumber('user')->middleware(['signed', 'throttle:5,10'])->name('customer.deletion.destroy');
Route::view('/support/contact', 'customer.support-contact')->name('customer.support');
Route::post('/support/contact', [CustomerPrivacyController::class, 'contact'])
    ->middleware('throttle:4,10')->name('customer.support.send');

Route::middleware('guest')->group(function () {
    Route::view('/forgot-password', 'customer.recovery', ['mode' => 'password'])->name('password.request');
    Route::view('/forgot-username', 'customer.recovery', ['mode' => 'username'])->name('username.request');
    Route::post('/forgot-password', [AccountAccessController::class, 'recover'])->middleware('throttle:5,1,recover')->name('password.email');
    Route::post('/forgot-username', [AccountAccessController::class, 'recover'])->middleware('throttle:5,1,recover')->name('username.email');
    Route::get('/reset-password/{token}', [AccountAccessController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AccountAccessController::class, 'reset'])->middleware('throttle:5,1,reset')->name('password.update');
    Route::get('/login', [CustomerController::class, 'form'])->name('login');
    Route::get('/register', [CustomerController::class, 'form'])->name('register');
    Route::post('/register/promo', [CustomerController::class, 'previewPromo'])->middleware('throttle:10,1')->name('register.promo');
    Route::post('/register/reset-social', [SocialAuthController::class, 'reset'])->name('social.reset');
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'facebook'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'facebook'])->name('social.callback');
    Route::post('/login', [CustomerController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/register', [CustomerController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/email/verify', [AccountAccessController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [AccountAccessController::class, 'verify'])->middleware('throttle:10,1,verify')->name('verification.verify');
    Route::post('/email/verification-notification', [AccountAccessController::class, 'resend'])->middleware('throttle:3,10,resend')->name('verification.send');
    Route::post('/logout', [CustomerController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active', RequireVerifiedCustomer::class])->group(function () {
    Route::prefix('dashboard')->group(function () {
        Route::get('/visiting-card', [VisitingCardController::class, 'manage'])->name('visiting-card.manage');
        Route::put('/visiting-card/artwork', [VisitingCardController::class, 'updateArtwork'])
            ->middleware('throttle:20,1,visiting-card-artwork')->name('visiting-card.artwork.update');
        Route::get('/visiting-card/qr.png', [VisitingCardController::class, 'qr'])->name('visiting-card.qr');
        Route::get('/visiting-card/preview-qr.png', [VisitingCardController::class, 'previewQr'])->name('visiting-card.preview-qr');
    });
    Route::prefix('dashboard')->middleware(RequirePersonalCustomer::class)->group(function () {
        Route::get('/wiki', [WikiPageController::class, 'manage'])->name('wiki.manage');
        Route::prefix('wiki')->name('wiki.')->controller(WikiController::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{entry}/edit', 'edit')->whereNumber('entry')->name('edit');
            Route::put('/{entry}', 'update')->whereNumber('entry')->name('update');
            Route::delete('/{entry}', 'destroy')->whereNumber('entry')->name('destroy');
            Route::put('/visibility', 'visibility')->name('visibility');
        });
    });
    Route::put('/dashboard/preferences', [RegionController::class, 'preferences'])->name('preferences');
    Route::put('/dashboard/personal-templates/{kind}', [PersonalTemplateController::class, 'update'])
        ->whereIn('kind', array_keys(PersonalPageTemplates::OPTIONS))->name('personal-templates.update');
    Route::get('/dashboard/profile/views', [ProfileVisitController::class, 'index'])->name('profile.views');
    Route::put('/dashboard/profile/views/privacy', [ProfileVisitController::class, 'privacy'])->name('profile.views.privacy');
    Route::prefix('dashboard/templates')->name('templates.')->controller(TemplateController::class)->group(function () {
        Route::get('/{template}/paper', [PortfolioDesignController::class, 'edit'])->name('paper.edit');
        Route::put('/{template}/paper', [PortfolioDesignController::class, 'save'])->name('paper.save');
        Route::get('/', 'catalog')->name('index');
        Route::get('/{template}/preview', 'preview')->name('preview');
        Route::post('/{template}', 'select')->middleware('throttle:20,1')->name('select');
        Route::post('/{template}/checkout', [PaymentController::class, 'templateCheckout'])->middleware('throttle:10,1')->name('checkout');
        Route::get('/payment/paypal/return', [PaymentController::class, 'paypalTemplateReturn'])->name('payment.paypal.return');
        Route::delete('/orders/{order}', 'withdraw')->name('withdraw');
    });
    Route::get('/dashboard/plans', [PlanController::class, 'compare'])->name('plans');
    Route::post('/dashboard/plans/promo', [PlanController::class, 'previewPromo'])->middleware('throttle:10,1')->name('plans.promo');
    Route::post('/dashboard/plans/{plan}', [PlanController::class, 'requestChange'])->middleware('throttle:10,1')->name('plans.request');
    Route::post('/dashboard/plans/{plan}/checkout', [PaymentController::class, 'subscriptionCheckout'])->middleware('throttle:10,1')->name('plans.checkout');
    Route::delete('/dashboard/plans/request/{subscription}', [PlanController::class, 'withdraw'])->name('plans.withdraw');
    Route::controller(PageController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::get('/dashboard/profile', 'profile')->name('profile');
        Route::put('/dashboard/profile', 'update')->name('profile.update');
        Route::put('/dashboard/category', 'category')->name('category');
        Route::post('/dashboard/profile/video', 'uploadVideo')->middleware('throttle:10,1')->name('profile.video');
        Route::delete('/dashboard/profile/video', 'removeVideo')->name('profile.video.delete');
        Route::get('/dashboard/qr', 'qr')->name('qr');
        Route::get('/dashboard/qr.png', 'image')->name('qr.image');
        Route::post('/dashboard/items', 'save')->name('items.store');
        Route::put('/dashboard/items/{id}', 'save')->whereNumber('id')->name('items.update');
        Route::delete('/dashboard/items/{id}', 'remove')->whereNumber('id')->name('items.destroy');
    });
    Route::controller(SocialAccountController::class)->prefix('dashboard/social-accounts')->name('social-accounts.')->group(function () {
        Route::get('/{workspace?}', 'index')->whereNumber('workspace')->name('index');
        Route::post('/{workspace}', 'store')->whereNumber('workspace')->middleware('throttle:30,1')->name('store');
        Route::put('/{workspace}/{account}', 'update')->whereNumber(['workspace', 'account'])->middleware('throttle:30,1')->name('update');
    });
    Route::post('/workspaces/{workspace}/drafts', [DraftController::class, 'store'])
        ->whereNumber('workspace')->name('drafts.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [CustomerController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.store');
});

Route::post('/admin/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')->name('admin.logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:'.implode('|', User::ADMIN_ROLES)])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('/settings/region', [RegionController::class, 'defaults'])->middleware('can:settings.manage')->name('settings.region');
    Route::middleware('can:settings.manage')->controller(SettingsController::class)->group(function () {
        Route::get('/settings', 'edit')->name('settings.edit');
        Route::put('/settings', 'update')->name('settings.update');
        Route::delete('/settings/favicon', 'reset')->name('settings.reset');
    });
    Route::prefix('templates')->name('templates.')->middleware('can:settings.manage')->controller(TemplateController::class)->group(function () {
        Route::get('/{template}/paper', [PortfolioDesignController::class, 'edit'])->name('paper.edit');
        Route::put('/{template}/paper', [PortfolioDesignController::class, 'save'])->name('paper.save');
        Route::get('/', 'admin')->name('index');
        Route::get('/create', 'form')->name('create');
        Route::get('/import', fn () => view('admin.templates.import'))->name('import');
        Route::post('/import', [TemplateImportController::class, 'store'])->name('upload');
        Route::get('/{template}/edit', 'form')->name('edit');
        Route::get('/{template}/preview', 'sample')->name('preview');
        Route::post('/', 'save')->name('store');
        Route::put('/{template}', 'save')->name('update');
        Route::delete('/{template}', 'destroy')->whereNumber('template')->name('destroy');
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
            Route::patch('/{id}/verify-email', 'verifyEmail')->whereNumber('id')->middleware('can:users.manage')->name('verify-email');
            Route::patch('/{id}', 'update')->whereNumber('id')->middleware('can:users.manage')->name('update');
        });
});

Route::get('/template-assets/{key}/{file}', [TemplateImportController::class, 'asset'])
    ->whereUuid('key')->where('file', '[0-9]+\.[a-z0-9]+')->name('templates.asset');
Route::get('/templates/paper', [PortfolioDesignController::class, 'sample'])->name('paper.sample');
Route::get('/paper-images/{template}/{pageId}/{slot}', [PortfolioDesignController::class, 'photo'])->whereNumber('pageId')->name('paper.photo');
Route::get('/templates/kinetic', [TemplateController::class, 'kinetic'])->name('kinetic.sample');
Route::get('/p/{page:public_id}', [PageController::class, 'legacy'])->name('page.legacy');
Route::get('/p/{page:public_id}/card/qr.png', [VisitingCardController::class, 'publicQr'])->name('page.visiting-card-qr');
Route::get('/p/{page:public_id}/card', [VisitingCardController::class, 'legacy'])->name('page.legacy-card');
Route::get('/p/{page:public_id}/preview', [PageController::class, 'ownerPreview'])->middleware('signed')->name('page.owner-preview');
Route::get('/reels/{page:public_id}', [PageController::class, 'video'])->name('page.video');
Route::get('/media/{item}', [PageController::class, 'photo'])->name('items.photo');

Route::prefix('{username}')->where(['username' => '[A-Za-z0-9_]{3,32}'])->name('page.')->group(function () {
    Route::get('/', [PageController::class, 'show'])->name('show');
    Route::get('/visitingcard', [VisitingCardController::class, 'show'])->name('visiting-card');
    Route::get('/wiki', [WikiPageController::class, 'show'])->name('wiki');
});

Route::post('/webhooks/stripe', [PaymentWebhookController::class, 'stripe'])->name('webhooks.stripe');
Route::post('/webhooks/paypal', [PaymentWebhookController::class, 'paypal'])->name('webhooks.paypal');
