<?php

use App\Http\Controllers\Affiliate;
use App\Http\Controllers\Seller;
use Illuminate\Support\Facades\Route;

/*
| The seller and affiliate panels. Each has its own sign-in (guards "seller" and
| "affiliate"), separate from customer and admin accounts.
*/

Route::prefix('seller')->name('seller.')->group(function () {
    Route::redirect('/', '/seller/dashboard');
    Route::redirect('notifications', '/seller/inquiries');

    Route::middleware('guest:seller')->group(function () {
        Route::get('login', [Seller\AuthController::class, 'create'])->name('login');
        Route::post('login', [Seller\AuthController::class, 'store'])->middleware('throttle:10,1');
        Route::get('register', [Seller\RegisterController::class, 'create'])->name('register');
        Route::post('register', [Seller\RegisterController::class, 'store'])->middleware('throttle:5,10');
    });

    Route::middleware(['auth:seller', 'auth.session', 'panel.active:seller'])->group(function () {
        Route::post('logout', [Seller\AuthController::class, 'destroy'])->name('logout');
        Route::get('dashboard', Seller\DashboardController::class)->name('dashboard');

        Route::patch('products/{product}/stock', [Seller\ProductController::class, 'stock'])->whereNumber('product')->name('products.stock');
        Route::post('products/bulk', [Seller\ProductController::class, 'bulk'])->name('products.bulk');
        Route::resource('products', Seller\ProductController::class)->except('show')->whereNumber('product');

        Route::get('orders', [Seller\OrderController::class, 'index'])->name('orders.index');
        Route::patch('orders/items/{item}', [Seller\OrderController::class, 'update'])->whereNumber('item')->name('orders.update');
        Route::get('earnings', [Seller\EarningController::class, 'index'])->name('earnings.index');
        Route::get('withdrawals', [Seller\WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('withdrawals', [Seller\WithdrawalController::class, 'store'])->middleware('throttle:10,1')->name('withdrawals.store');
        Route::get('profile', [Seller\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Seller\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Seller\ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');

        Route::get('inquiries', [Seller\InquiryController::class, 'index'])->name('inquiries.index');
        Route::post('inquiries/{inquiry}/claim', [Seller\InquiryController::class, 'claim'])->whereNumber('inquiry')->name('inquiries.claim');
    });
});

Route::prefix('affiliate')->name('affiliate.')->group(function () {
    Route::redirect('/', '/affiliate/dashboard');

    Route::middleware('guest:affiliate')->group(function () {
        Route::get('login', [Affiliate\AuthController::class, 'create'])->name('login');
        Route::post('login', [Affiliate\AuthController::class, 'store'])->middleware('throttle:10,1');
        Route::get('register', [Affiliate\RegisterController::class, 'create'])->name('register');
        Route::post('register', [Affiliate\RegisterController::class, 'store'])->middleware('throttle:5,10');
    });

    Route::middleware(['auth:affiliate', 'auth.session', 'panel.active:affiliate'])->group(function () {
        Route::post('logout', [Affiliate\AuthController::class, 'destroy'])->name('logout');
        Route::get('dashboard', Affiliate\DashboardController::class)->name('dashboard');
        Route::get('links', [Affiliate\LinkController::class, 'index'])->name('links');
        Route::get('links/products', [Affiliate\LinkController::class, 'products'])->middleware('throttle:60,1')->name('links.products');
        Route::get('commissions', [Affiliate\CommissionController::class, 'index'])->name('commissions');
        Route::get('payouts', [Affiliate\PayoutController::class, 'index'])->name('payouts.index');
        Route::post('payouts', [Affiliate\PayoutController::class, 'store'])->middleware('throttle:10,1')->name('payouts.store');
        Route::get('profile', [Affiliate\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Affiliate\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Affiliate\ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    });
});
