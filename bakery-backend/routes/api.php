<?php

use App\Http\Controllers\Auth\CurrentUser;
use App\Http\Controllers\Auth\Login;
use App\Http\Controllers\Auth\Logout;
use App\Http\Controllers\CakeController;
use App\Http\Controllers\CompositionController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplyController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Routes

// Auth Routes
Route::post('/login', Login::class);

// Cake Routes
Route::apiResource('cakes', CakeController::class)->only(['index', 'show']);

// Composition Routes
Route::apiResource('compositions', CompositionController::class)->only(['index', 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', CurrentUser::class);

    Route::post('/logout', Logout::class);

    // Cashier, Admin, & Super Admin Only
    Route::middleware('role:super_admin|admin|cashier')->group(function () {
        // Order Routes
        Route::delete('orders', [OrderController::class, 'destroy']);
        Route::apiResource('orders', OrderController::class)->except(['destroy']);
    });

    // Admin & Super Admin Only
    Route::middleware('role:super_admin|admin')->group(function () {
        // User Routes
        Route::apiResource('users', UserController::class)->only(['index', 'store', 'show']);

        // Cake Routes
        Route::apiResource('cakes', CakeController::class)->only(['store', 'update']);
        Route::delete('cakes', [CakeController::class, 'destroy']);

        // Material Routes
        Route::delete('materials', [MaterialController::class, 'destroy']);
        Route::apiResource('materials', MaterialController::class)->except(['destroy']);

        // Composition Routes
        Route::apiResource('compositions', CompositionController::class)->only(['store', 'update']);
        Route::delete('compositions', [CompositionController::class, 'destroy']);

        // Suppliers Routes
        Route::delete('suppliers', [SupplierController::class, 'destroy']);
        Route::apiResource('suppliers', SupplierController::class)->except(['destroy']);

        // Supplies Routes
        Route::delete('supplies', [SupplyController::class, 'destroy']);
        Route::apiResource('supplies', SupplyController::class)->except(['destroy']);

        // Production Routes
        Route::delete('productions', [ProductionController::class, 'destroy']);
        Route::apiResource('productions', ProductionController::class)->except(['destroy']);

        // Stock Movements Routes
        Route::get('stock-movements', [StockMovementController::class, 'index']);
    });

    // Super Admin Only
    Route::middleware('role:super_admin')->group(function () {
        Route::put('/users/{user}/role', [UserController::class, 'updateRole']);
        Route::delete('users', [UserController::class, 'destroy']);
    });
});
