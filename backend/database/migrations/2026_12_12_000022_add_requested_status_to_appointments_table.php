<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['requested', 'scheduled', 'confirmed', 'rescheduled', 'completed', 'cancelled'])
                ->default('requested')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['scheduled', 'confirmed', 'rescheduled', 'completed', 'cancelled'])
                ->default('scheduled')
                ->change();
        });
    }
};
