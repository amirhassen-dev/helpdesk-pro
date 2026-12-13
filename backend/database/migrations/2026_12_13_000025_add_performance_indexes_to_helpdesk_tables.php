<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array<string, array<int, string>>>
     */
    private array $targetIndexes = [
        'tickets' => [
            'idx_tickets_status' => ['status'],
            'idx_tickets_scope' => ['ticket_scope'],
            'idx_tickets_priority' => ['priority'],
            'idx_tickets_category_id' => ['category_id'],
            'idx_tickets_agent_id' => ['agent_id'],
            'idx_tickets_created_at' => ['created_at'],
            'idx_tickets_agent_status' => ['agent_id', 'status'],
        ],
        'payments' => [
            'idx_payments_status' => ['payment_status'],
            'idx_payments_ticket_id' => ['ticket_id'],
            'idx_payments_paid_at' => ['paid_at'],
        ],
        'service_quotations' => [
            'idx_quotations_status' => ['status'],
            'idx_quotations_ticket_id' => ['ticket_id'],
        ],
        'notifications' => [
            'idx_notifications_user_id' => ['user_id'],
            'idx_notifications_is_read' => ['is_read'],
            'idx_notifications_user_read' => ['user_id', 'is_read'],
        ],
        'appointments' => [
            'idx_appointments_agent_id' => ['agent_id'],
            'idx_appointments_date' => ['appointment_date'],
            'idx_appointments_status' => ['status'],
            'idx_appointments_agent_date_status' => ['agent_id', 'appointment_date', 'status'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->targetIndexes as $tableName => $indexes) {
            $existingColumnSets = collect(Schema::getIndexes($tableName))
                ->pluck('columns')
                ->all();

            Schema::table($tableName, function (Blueprint $table) use ($indexes, $existingColumnSets): void {
                foreach ($indexes as $indexName => $columns) {
                    if (! in_array($columns, $existingColumnSets, true)) {
                        $table->index($columns, $indexName);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targetIndexes as $tableName => $indexes) {
            $existingNames = collect(Schema::getIndexes($tableName))
                ->pluck('name')
                ->all();

            Schema::table($tableName, function (Blueprint $table) use ($indexes, $existingNames): void {
                foreach ($indexes as $indexName => $columns) {
                    if (in_array($indexName, $existingNames, true)) {
                        $table->dropIndex($indexName);
                    }
                }
            });
        }
    }
};
