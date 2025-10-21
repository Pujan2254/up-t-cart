<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public routes
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Products (public read, auth write)
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // Webhooks (no auth - signature verified in controller)
    Route::post('/webhooks/gmopg', [WebhookController::class, 'handleGMOPG']);
    Route::post('/webhooks/ss-events', [WebhookController::class, 'handleServerSideEvent']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/token/refresh', [AuthController::class, 'refresh']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Tenants
        Route::apiResource('tenants', \App\Http\Controllers\TenantController::class);

        // Products (write operations)
        Route::post('/products', [ProductController::class, 'store']);
        Route::patch('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);

        // Variants
        Route::get('/products/{id}/variants', [\App\Http\Controllers\VariantController::class, 'index']);
        Route::post('/products/{id}/variants', [\App\Http\Controllers\VariantController::class, 'store']);
        Route::patch('/variants/{id}', [\App\Http\Controllers\VariantController::class, 'update']);
        Route::delete('/variants/{id}', [\App\Http\Controllers\VariantController::class, 'destroy']);

        // Inventory
        Route::get('/variants/{id}/inventory', [\App\Http\Controllers\InventoryController::class, 'show']);
        Route::patch('/variants/{id}/inventory', [\App\Http\Controllers\InventoryController::class, 'adjust']);

        // Orders
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);

        // Payments
        Route::post('/payments/intent', [PaymentController::class, 'createIntent']);
        Route::post('/payments/{id}/capture', [PaymentController::class, 'capture']);
        Route::post('/payments/{id}/refund', [PaymentController::class, 'refund']);

        // Coupons
        Route::apiResource('coupons', \App\Http\Controllers\CouponController::class);
        Route::post('/coupons/{code}/validate', [\App\Http\Controllers\CouponController::class, 'validate']);

        // Reports
        Route::get('/reports/kpi', [\App\Http\Controllers\ReportController::class, 'kpi']);

        // Audit Logs
        Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index']);
    });
});
