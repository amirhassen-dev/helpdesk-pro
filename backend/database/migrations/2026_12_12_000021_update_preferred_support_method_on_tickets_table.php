<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('preferred_support_method', ['remote', 'physical', 'no_preference'])
                ->nullable()
                ->default('no_preference')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('preferred_support_method', ['remote', 'physical'])
                ->nullable()
                ->change();
        });
    }
};
