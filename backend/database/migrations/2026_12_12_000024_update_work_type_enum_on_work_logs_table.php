<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_logs', function (Blueprint $table) {
            $table->enum('work_type', [
                'remote',
                'physical',
                'investigation',
                'diagnosis',
                'remote_support',
                'onsite_visit',
                'parts_replacement',
                'testing',
                'other',
            ])->default('remote')->change();
        });

        DB::table('work_logs')->where('work_type', 'remote_support')->update(['work_type' => 'remote']);
        DB::table('work_logs')->whereIn('work_type', ['onsite_visit', 'parts_replacement'])->update(['work_type' => 'physical']);
        DB::table('work_logs')->whereIn('work_type', ['diagnosis', 'testing', 'other'])->update(['work_type' => 'investigation']);

        Schema::table('work_logs', function (Blueprint $table) {
            $table->enum('work_type', ['remote', 'physical', 'investigation'])
                ->default('remote')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('work_logs', function (Blueprint $table) {
            $table->enum('work_type', [
                'remote',
                'physical',
                'investigation',
                'diagnosis',
                'remote_support',
                'onsite_visit',
                'parts_replacement',
                'testing',
                'other',
            ])->default('remote_support')->change();
        });

        DB::table('work_logs')->where('work_type', 'remote')->update(['work_type' => 'remote_support']);
        DB::table('work_logs')->where('work_type', 'physical')->update(['work_type' => 'onsite_visit']);
        DB::table('work_logs')->where('work_type', 'investigation')->update(['work_type' => 'diagnosis']);

        Schema::table('work_logs', function (Blueprint $table) {
            $table->enum('work_type', ['diagnosis', 'remote_support', 'onsite_visit', 'parts_replacement', 'testing', 'other'])
                ->default('remote_support')
                ->change();
        });
    }
};
