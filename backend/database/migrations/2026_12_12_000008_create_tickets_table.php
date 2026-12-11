<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('customer_organization_id')->nullable()->constrained('customer_organizations')->nullOnDelete();
            $table->foreignId('service_location_id')->nullable()->constrained('service_locations')->nullOnDelete();
            $table->enum('ticket_scope', ['internal', 'external'])->default('external')->index();
            $table->string('title');
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium')->index();
            $table->enum('status', [
                'open',
                'assigned',
                'in_progress',
                'waiting_for_requester',
                'waiting_for_visit',
                'resolved',
                'closed',
                'reopened',
                'cancelled',
            ])->default('open')->index();
            $table->enum('preferred_support_method', ['remote', 'physical'])->nullable();
            $table->enum('support_method', ['remote', 'physical'])->nullable();
            $table->text('support_method_reason')->nullable();
            $table->string('contact_phone', 30);
            $table->text('root_cause')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
