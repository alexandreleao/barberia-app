<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_schedules', function (Blueprint $table) {
            $table->id();

            // Contrato de trabalho relacionado
            $table->foreignId('employment_contract_id')
                ->constrained()
                ->restrictOnDelete();

            // Dia da semana: 0 = domingo, 6 = sábado
            $table->unsignedTinyInteger('day_of_week');

            // Período de trabalho
            $table->time('start_time');
            $table->time('end_time');

            // Intervalo de descanso
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();

            // Identifica folgas semanais
            $table->boolean('is_day_off')->default(false);

            $table->timestamps();

            $table->index([
                'employment_contract_id',
                'day_of_week'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_schedules');
    }
};
