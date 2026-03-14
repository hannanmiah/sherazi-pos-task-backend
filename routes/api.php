<?php

use App\Http\Controllers\AuthTokenController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/token', [AuthTokenController::class, 'store'])
    ->middleware('throttle:auth-token');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', function (Request $request) {
        return UserResource::make($request->user());
    });

    Route::delete('/auth/token', [AuthTokenController::class, 'destroy']);
});

Route::middleware('throttle:api')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::get('/products/dashboard', [ProductController::class, 'dashboard']);
    Route::get('/products/sales-report', [ProductController::class, 'salesReport']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/filter', [OrderController::class, 'filterByStatus']);
});
