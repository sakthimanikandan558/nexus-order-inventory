<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ApiResponse::success(
    data: ['application' => 'NEXUS', 'status' => 'ok'],
    message: 'API is working.',
));

Route::get('/customers/lookup', [CustomerController::class, 'lookup']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/low-stock', [ProductController::class, 'lowStock']);

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/history', [OrderController::class, 'history']);
// Compatibility alias for clients using the original collection route.
Route::get('/orders', [OrderController::class, 'history']);
Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
