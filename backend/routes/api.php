<?php

use App\Http\Controllers\Api\V1\Admin\AdminAgentController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminDepartmentController;
use App\Http\Controllers\Api\V1\Admin\AdminOrganizationController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use App\Http\Controllers\Api\V1\AgentDashboardController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CallLogController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\QuotationController;
use App\Http\Controllers\Api\V1\RequesterDashboardController;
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
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:5,1,forgot-password');
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:5,1,verify-otp');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1,reset-password');

        Route::middleware(['auth:sanctum', 'idle.timeout', 'active'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });

    Route::middleware(['auth:sanctum', 'idle.timeout', 'active'])->group(function () {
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

            // Phase 8: Admin Dashboard & Reports
            Route::get('/dashboard', [AdminDashboardController::class, 'index']);
            Route::get('/reports/export', [AdminReportController::class, 'export']);
            Route::get('/reports', [AdminReportController::class, 'index']);

            // Admin Users Management
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::put('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id');
            Route::patch('/users/{id}/status', [AdminUserController::class, 'toggleStatus'])->whereNumber('id');

            // Admin Categories Management
            Route::get('/categories', [CategoryController::class, 'adminIndex']);
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
            Route::patch('/categories/{id}/status', [CategoryController::class, 'toggleStatus'])->whereNumber('id');

            // Admin Departments Management
            Route::get('/departments', [AdminDepartmentController::class, 'index']);
            Route::post('/departments', [AdminDepartmentController::class, 'store']);
            Route::put('/departments/{id}', [AdminDepartmentController::class, 'update'])->whereNumber('id');
            Route::patch('/departments/{id}/status', [AdminDepartmentController::class, 'toggleStatus'])->whereNumber('id');

            // Admin Customer Organizations Management
            Route::get('/organizations', [AdminOrganizationController::class, 'index']);
            Route::post('/organizations', [AdminOrganizationController::class, 'store']);
            Route::put('/organizations/{id}', [AdminOrganizationController::class, 'update'])->whereNumber('id');
            Route::patch('/organizations/{id}/status', [AdminOrganizationController::class, 'toggleStatus'])->whereNumber('id');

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
            Route::get('/dashboard', [AgentDashboardController::class, 'index']);
            Route::get('/appointments/today', [AppointmentController::class, 'todayForAgent']);
        });

        // Requester-only routes
        Route::prefix('requester')->middleware(['role:requester'])->group(function () {
            Route::get('/access-check', fn (Request $request) => response()->json([
                'scope' => 'requester',
                'user_id' => $request->user()->id,
            ]));
            Route::get('/dashboard', [RequesterDashboardController::class, 'index']);
        });
    });
});
