<?php

use App\Http\Controllers\Accounting\ExpenseController;
use App\Http\Controllers\Accounting\PaymentController;
use App\Http\Controllers\Accounting\ReportController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ConfirmationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Public\PublicLandingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// --- Auth ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// --- Public landing pages + COD order form ---
Route::get('/l/{slug}', [PublicLandingController::class, 'show'])->name('landing.show');
Route::post('/l/{slug}/order', [PublicLandingController::class, 'storeOrder'])->name('landing.order');

// --- Authenticated app ---
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->group(function () {
        Route::resource('products', ProductController::class);
        Route::resource('landing-pages', LandingPageController::class);
        Route::resource('orders', OrderController::class);
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/orders', [ExportController::class, 'orders'])->name('exports.orders');
        Route::get('/exports/products', [ExportController::class, 'products'])->name('exports.products');
        Route::get('/exports/accounting', [ExportController::class, 'accounting'])->name('exports.accounting');

        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('role:admin,confirmation')->group(function () {
        Route::get('/confirmation', [ConfirmationController::class, 'index'])->name('confirmation.index');
        Route::post('/confirmation/{order}', [ConfirmationController::class, 'update'])->name('confirmation.update');
        Route::get('/confirmation/stats', [ConfirmationController::class, 'stats'])->name('confirmation.stats');
    });

    Route::middleware('role:admin,delivery')->group(function () {
        Route::get('/delivery', [DeliveryController::class, 'index'])->name('delivery.index');
        Route::post('/delivery/{order}', [DeliveryController::class, 'update'])->name('delivery.update');
    });

    Route::middleware('role:admin,accountant')->group(function () {
        Route::get('/accounting', [ReportController::class, 'index'])->name('accounting.index');
        Route::get('/accounting/daily', [ReportController::class, 'daily'])->name('accounting.daily');
        Route::get('/accounting/monthly', [ReportController::class, 'monthly'])->name('accounting.monthly');
        Route::resource('accounting/expenses', ExpenseController::class)->parameters(['expenses' => 'expense'])->names('accounting.expenses');
        Route::resource('accounting/payments', PaymentController::class)->parameters(['payments' => 'payment'])->names('accounting.payments');
    });
});
