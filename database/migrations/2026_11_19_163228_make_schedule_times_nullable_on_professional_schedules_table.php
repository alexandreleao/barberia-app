<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professional_schedules', function (Blueprint $table) {
            $table->time('start_time')->nullable()->change();
            $table->time('end_time')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('professional_schedules')
            ->whereNull('start_time')
            ->update(['start_time' => '00:00:00']);

        DB::table('professional_schedules')
            ->whereNull('end_time')
            ->update(['end_time' => '00:00:00']);

        Schema::table('professional_schedules', function (Blueprint $table) {
            $table->time('start_time')->nullable(false)->change();
            $table->time('end_time')->nullable(false)->change();
        });
    }
};
