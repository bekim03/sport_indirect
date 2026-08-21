<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\ContactController;

//Profile
Route::get('/profile/{id}',[ProfileController::class,'getProfile']);
Route::put('/profile/{id}',[ProfileController::class,'update']);

//User
Route::get('/user',[UserController::class,'index']);
Route::post('/user',[UserController::class,'store']);
Route::delete('/user/{id}',[UserController::class,'destroy']);
Route::put('/user/{id}', [UserController::class, 'update']);
Route::get('/user/search', [UserController::class, 'search']);

//security question
Route::get('/security-questions', [UserController::class, 'securityQuestions']);

//contact inquiries
Route::get('/inquiry', [ContactController::class, 'index'])->name('inquiry.index');
Route::get('/inquiry/{id}', [ContactController::class, 'show'])->name('inquiry.show');
Route::delete('/inquiry/{id}', [ContactController::class, 'destroy'])->name('inquiry.destroy');

//Store 
Route::get('/location', [StoreController::class, 'index']);
Route::get('/location/{id}', [StoreController::class, 'show']);
Route::post('/location', [StoreController::class, 'store']);
Route::put('/location/{id}', [StoreController::class, 'update']);
Route::delete('/location/{id}', [StoreController::class, 'destroy']);

//Cart
Route::get('/cart', [CartController::class, 'index']);
Route::get('/cart/{user_id}', [CartController::class, 'getUserCart']);
Route::post('/cart',[CartController::class, 'addToCart']);
Route::put('/cart',[CartController::class,'update']);
Route::delete('/cart',[CartController::class,'destroy']);

//Product
Route::get('/product', [ProductController::class, 'index']);
Route::post('/product', [ProductController::class, 'store']);
Route::put('/product/{id}', [ProductController::class, 'update']);
Route::delete('/product/{id}', [ProductController::class, 'destroy']);
Route::get('/product/search', [ProductController::class, 'search']);

//Order
Route::get('/orders', [AdminOrderController::class, 'index']);
Route::get('/orders/search', [AdminOrderController::class, 'search']);
Route::post('/orders/{id}/ship', [AdminOrderController::class, 'ship']);
Route::post('/orders/{id}/cancel', [AdminOrderController::class, 'cancel']);

//Address
Route::get('/address',[AddressController::class,'index']);
Route::get('/address/{id}',[AddressController::class,'getUserAddressBook']);
Route::post('/address',[AddressController::class,'store']);
Route::put('/address/{id}',[AddressController::class,'update']);
Route::delete('/address/{id}',[AddressController::class,'destroy']);