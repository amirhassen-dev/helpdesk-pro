<?php

use App\Http\Controllers\Api\V1\Admin\AdminAgentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        DB::connection()->getPdo();

        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'connection' => DB::getDefaultConnection(),
            'database' => DB::connection()->getDatabaseName(),
        ]);
    });

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:password-reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:password-reset');

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        // Active categories for ticket creation & filters
        Route::get('/categories', [CategoryController::class, 'activeIndex']);

        // Core ticket endpoints (authorized per-role via TicketPolicy)
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::get('/tickets/{id}', [TicketController::class, 'show'])->whereNumber('id');
        Route::put('/tickets/{id}', [TicketController::class, 'update'])->whereNumber('id');
        Route::post('/tickets/{id}/assign', [TicketController::class, 'assign'])
            ->whereNumber('id')
            ->middleware(['role:admin', 'user_type:internal']);

        // Admin-only routes
        Route::prefix('admin')->middleware(['role:admin', 'user_type:internal'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'admin',
                'user_id' => $request->user()->id,
            ]));

            Route::get('/categories', [CategoryController::class, 'adminIndex']);

            Route::get('/agents/matching', [AdminAgentController::class, 'matching']);
            Route::get('/agents', [AdminAgentController::class, 'index']);
            Route::post('/agents', [AdminAgentController::class, 'store']);
            Route::put('/agents/{id}', [AdminAgentController::class, 'update'])->whereNumber('id');
            Route::patch('/agents/{id}/availability', [AdminAgentController::class, 'toggleAvailability'])
                ->whereNumber('id');
        });

        Route::prefix('agent')->middleware(['role:agent', 'user_type:internal'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'agent',
                'user_id' => $request->user()->id,
            ]));
        });

        Route::prefix('requester')->middleware(['role:requester'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'requester',
                'user_id' => $request->user()->id,
            ]));
        });
    });
});
