<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ContactController;

// User and guest routes
Route::get('/register', [UserController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [UserController::class, 'store'])->name('register');

Route::get('/login', [UserController::class, 'showLoginForm'])->name('login');
Route::post('/login', [UserController::class, 'login']);

Route::get('/forgotpassword', [UserController::class, 'showForgotPasswordForm'])->name('forgotpassword');
Route::post('/forgotpassword', [UserController::class, 'resetPassword'])
    ->name('password.reset')
    ->middleware('throttle:6,1'); // 6 attempts per minute

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/findstore', function () {
    return view('findstore');
})->name('findstore');

Route::get('/contactus', function () {
    return view('contactus');
})->name('contactus');
Route::post('/inquiry', [ContactController::class, 'store'])->name('inquiry.store');

Route::get('/aboutus', function () {
    return view('aboutus');
})->name('aboutus');

// Authenticated routes for User and Admin (profile access)
Route::middleware(['auth', 'can:access-user-admin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'showProfile'])->name('profile.show');
    Route::post('/profile/update', [ProfileController::class, 'updateProfile'])->name('profile.update');
});

// Authenticated user routes
Route::middleware(['auth','can:access-user'])->group(function () {

    Route::post('/cart/add', [CartController::class, 'addToCart'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/delete', [CartController::class, 'destroy'])->name('cart.delete');
    Route::get('/cart', [CartController::class, 'showCart'])->name('cart.view');
    Route::get('/checkout', [CartController::class, 'checkout'])->name('cart.checkout');


    Route::get('/order', [OrderController::class, 'index'])->name('order');
    Route::post('/order/store', [OrderController::class, 'store'])->name('order.store');
    Route::post('/order/receive', [OrderController::class, 'receive'])->name('order.receive');
    Route::post('/order/cancel', [OrderController::class, 'cancel'])->name('order.cancel');
    Route::get('/order/{id}', [OrderController::class, 'show'])->name('order.show');
});

Route::get('/category/{category}', [ProductController::class, 'showByCategory'])->name('category.show');
Route::get('/product/{id}', [ProductController::class, 'show'])->name('product');


Route::post('/logout', [UserController::class, 'logout'])->name('logout')->middleware('auth');

// Admin routes, protected by auth and access-admin gate
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin']) // ← ADD THIS
    ->group(function () {
        Route::get('/orders', function () {
            return view('adminorder');
        })->name('orders.index');

        Route::get('/product', function () {
            return view('adminproduct');
        })->name('products.index');

        Route::get('/user', function () {
            return view('adminuser');
        })->name('users.index');

        Route::get('/location', function () {
            return view('adminlocation');
        })->name('locations.index');

        Route::get('/inquiry', [ContactController::class, 'index'])->name('inquiry.index');
});
