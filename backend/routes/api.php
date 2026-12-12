<?php

use App\Http\Controllers\Api\V1\Admin\AdminAgentController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CallLogController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\QuotationController;
use App\Http\Controllers\Api\V1\ServiceLocationController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\WorkLogController;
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

        // Service Locations (Requester CRUD)
        Route::get('/service-locations', [ServiceLocationController::class, 'index']);
        Route::post('/service-locations', [ServiceLocationController::class, 'store']);
        Route::put('/service-locations/{id}', [ServiceLocationController::class, 'update'])->whereNumber('id');
        Route::delete('/service-locations/{id}', [ServiceLocationController::class, 'destroy'])->whereNumber('id');

        // Core ticket endpoints (authorized per-role via TicketPolicy)
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::get('/tickets/{id}', [TicketController::class, 'show'])->whereNumber('id');
        Route::put('/tickets/{id}', [TicketController::class, 'update'])->whereNumber('id');
        Route::post('/tickets/{id}/assign', [TicketController::class, 'assign'])
            ->whereNumber('id')
            ->middleware(['role:admin', 'user_type:internal']);
        Route::post('/tickets/{id}/resolve', [TicketController::class, 'resolve'])->whereNumber('id');
        Route::post('/tickets/{id}/close', [TicketController::class, 'close'])->whereNumber('id');
        Route::post('/tickets/{id}/reopen', [TicketController::class, 'reopen'])->whereNumber('id');

        // Phase 5: Phone Call Logs, Diagnosis, Requester Locations & Appointments
        Route::get('/tickets/{id}/call-logs', [CallLogController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/call-logs', [CallLogController::class, 'store'])->whereNumber('id');
        Route::patch('/tickets/{id}/diagnosis', [TicketController::class, 'updateDiagnosis'])->whereNumber('id');
        Route::get('/tickets/{id}/requester-locations', [ServiceLocationController::class, 'requesterLocations'])->whereNumber('id');
        Route::get('/tickets/{id}/appointments', [AppointmentController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/appointments', [AppointmentController::class, 'store'])->whereNumber('id');

        Route::put('/appointments/{id}', [AppointmentController::class, 'update'])->whereNumber('id');
        Route::patch('/appointments/{id}/status', [AppointmentController::class, 'updateStatus'])->whereNumber('id');

        // Phase 6: Quotations & Payments
        Route::get('/tickets/{id}/quotations', [QuotationController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/quotations', [QuotationController::class, 'store'])->whereNumber('id');
        Route::patch('/quotations/{id}/customer-respond', [QuotationController::class, 'customerRespond'])->whereNumber('id');

        Route::get('/tickets/{id}/payments', [PaymentController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/payments', [PaymentController::class, 'store'])->whereNumber('id');
        Route::get('/payment-transactions/{id}/proof', [PaymentController::class, 'proof'])->whereNumber('id');

        // Phase 7: Comments, Attachments, Work Logs & Notifications
        Route::get('/tickets/{id}/comments', [CommentController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/comments', [CommentController::class, 'store'])->whereNumber('id');
        Route::put('/comments/{id}', [CommentController::class, 'update'])->whereNumber('id');
        Route::delete('/comments/{id}', [CommentController::class, 'destroy'])->whereNumber('id');

        Route::get('/tickets/{id}/attachments', [AttachmentController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/attachments', [AttachmentController::class, 'store'])->whereNumber('id');
        Route::get('/attachments/{id}/download', [AttachmentController::class, 'download'])->whereNumber('id');
        Route::delete('/attachments/{id}', [AttachmentController::class, 'destroy'])->whereNumber('id');

        Route::get('/tickets/{id}/work-logs', [WorkLogController::class, 'index'])->whereNumber('id');
        Route::post('/tickets/{id}/work-logs', [WorkLogController::class, 'store'])->whereNumber('id');

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');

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

            Route::get('/quotations', [QuotationController::class, 'adminIndex']);
            Route::get('/payments', [PaymentController::class, 'adminIndex']);
        });

        // Admin Quotation Approval & Payment Verification
        Route::middleware(['role:admin', 'user_type:internal'])->group(function () {
            Route::patch('/quotations/{id}/admin-approve', [QuotationController::class, 'adminApprove'])->whereNumber('id');
            Route::patch('/payments/{id}/verify', [PaymentController::class, 'verify'])->whereNumber('id');
        });

        // Agent-only routes
        Route::prefix('agent')->middleware(['role:agent', 'user_type:internal'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'agent',
                'user_id' => $request->user()->id,
            ]));
            Route::get('/appointments/today', [AppointmentController::class, 'todayForAgent']);
        });

        // Requester-only routes
        Route::prefix('requester')->middleware(['role:requester'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'requester',
                'user_id' => $request->user()->id,
            ]));
        });
    });
});
