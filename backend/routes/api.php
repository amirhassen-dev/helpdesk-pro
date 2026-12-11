<?php

use App\Http\Controllers\Api\V1\AuthController;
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
        Route::prefix('admin')->middleware(['role:admin', 'user_type:internal'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'admin',
                'user_id' => $request->user()->id,
            ]));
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
