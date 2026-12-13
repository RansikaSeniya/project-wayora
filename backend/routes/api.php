<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\MealPlanController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'Wayora Pet Nutrition API',
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/contact', [ContactController::class, 'store']);
Route::post('/orders', [OrderController::class, 'store']);
Route::post('/meal-plans', [MealPlanController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/contact/my', [ContactController::class, 'myInquiries']);
    Route::get('/orders/my', [OrderController::class, 'myOrders']);
    Route::get('/meal-plans/my', [MealPlanController::class, 'myPlans']);
    Route::patch('/meal-plans/{id}', [MealPlanController::class, 'update']);
});

Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);
