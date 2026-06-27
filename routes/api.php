<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CafeController;
use App\Http\Controllers\Api\KitchenController;

// публичные роуты
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');;

// меню
Route::get('/menu', [MenuController::class, 'index']);
Route::get('/menu/{slug}', [MenuController::class, 'show']);
Route::get('/new-products', [MenuController::class, 'newProducts']);

// кафе
Route::get('/cafes', [CafeController::class, 'index']);

// корзина
Route::get('/cart', [CartController::class, 'index']);
Route::post('/cart/add', [CartController::class, 'add']);
Route::put('/cart/update/{productId}', [CartController::class, 'update']);
Route::delete('/cart/remove/{productId}', [CartController::class, 'remove']);
Route::delete('/cart/clear', [CartController::class, 'clear']);

// заказы (требуют авторизации)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/my', [OrderController::class, 'myOrders']);
    Route::get('/orders/{orderId}', [OrderController::class, 'show']);
});

// панель кондитера (требует роль staff)
Route::middleware(['auth:sanctum', 'staff'])->group(function () {
    Route::get('/kitchen/orders', [KitchenController::class, 'activeOrders']);
    Route::get('/kitchen/orders/{orderId}', [KitchenController::class, 'show']);
    Route::put('/kitchen/orders/{orderId}/status', [KitchenController::class, 'updateStatus']);
});
