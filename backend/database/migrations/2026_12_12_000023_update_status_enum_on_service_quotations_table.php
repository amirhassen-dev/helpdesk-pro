<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Expand enum to hold both legacy and v5.0 Phase 6 statuses
        Schema::table('service_quotations', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'pending_admin',
                'pending_customer',
                'approved',
                'rejected',
                'expired',
                'pending_admin_approval',
                'admin_approved',
                'admin_rejected',
                'customer_accepted',
                'customer_rejected',
            ])->default('pending_admin')->change();
        });

        // Step 2: Normalize any existing seeded/legacy statuses
        DB::table('service_quotations')->where('status', 'pending_admin_approval')->update(['status' => 'pending_admin']);
        DB::table('service_quotations')->where('status', 'admin_approved')->update(['status' => 'pending_customer']);
        DB::table('service_quotations')->where('status', 'customer_accepted')->update(['status' => 'approved']);
        DB::table('service_quotations')->whereIn('status', ['admin_rejected', 'customer_rejected'])->update(['status' => 'rejected']);

        // Step 3: Lock enum to the clean Phase 6 lifecycle
        Schema::table('service_quotations', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'pending_admin',
                'pending_customer',
                'approved',
                'rejected',
                'expired',
            ])->default('pending_admin')->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_quotations', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'pending_admin',
                'pending_customer',
                'approved',
                'rejected',
                'expired',
                'pending_admin_approval',
                'admin_approved',
                'admin_rejected',
                'customer_accepted',
                'customer_rejected',
            ])->default('pending_admin_approval')->change();
        });

        DB::table('service_quotations')->where('status', 'pending_admin')->update(['status' => 'pending_admin_approval']);
        DB::table('service_quotations')->where('status', 'pending_customer')->update(['status' => 'admin_approved']);
        DB::table('service_quotations')->where('status', 'approved')->update(['status' => 'customer_accepted']);
        DB::table('service_quotations')->where('status', 'rejected')->update(['status' => 'customer_rejected']);

        Schema::table('service_quotations', function (Blueprint $table) {
            $table->enum('status', [
                'pending_admin_approval',
                'admin_approved',
                'admin_rejected',
                'customer_accepted',
                'customer_rejected',
                'expired',
            ])->default('pending_admin_approval')->change();
        });
    }
};
