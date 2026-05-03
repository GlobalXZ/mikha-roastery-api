<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ExportController;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('verify-pin', [AuthController::class, 'verifyPin']);
    });

    // Categories
    Route::apiResource('categories', CategoryController::class)->only(['index', 'store', 'update']);

    // Products
    Route::apiResource('products', ProductController::class)->only(['index', 'store', 'show', 'update']);
    Route::patch('products/{id}/toggle', [ProductController::class, 'toggle']);

    // Stock
    Route::get('stocks', [StockController::class, 'index']);
    Route::get('stocks/low', [StockController::class, 'lowStock']);
    Route::get('stocks/movements', [StockController::class, 'movements']);
    Route::patch('stocks/{id}', [StockController::class, 'update']);

    // Transactions
    Route::get('transactions', [TransactionController::class, 'index']);
    Route::post('transactions', [TransactionController::class, 'store']);
    Route::patch('transactions/{id}/void', [TransactionController::class, 'void']);

    // Shifts
    Route::post('shifts/open', [ShiftController::class, 'open']);
    Route::patch('shifts/{id}/close', [ShiftController::class, 'close']);
    Route::get('shifts/current', [ShiftController::class, 'current']);

    // Reports
    Route::get('reports/daily', [ReportController::class, 'daily']);
    Route::get('reports/weekly', [ReportController::class, 'weekly']);
    Route::get('reports/top-products', [ReportController::class, 'topProducts']);

    // Notifications
    Route::post('notifications/stock-alert', [NotificationController::class, 'sendStockAlert']);
    Route::post('notifications/daily-summary', [NotificationController::class, 'sendDailySummary']);
    Route::post('notifications/test', [NotificationController::class, 'testEmail']);

    // Excel Export
    Route::get('export/full-report', [ExportController::class, 'fullReport']);
    Route::get('export/transactions', [ExportController::class, 'transactions']);
    Route::get('export/stock', [ExportController::class, 'stock']);
});
