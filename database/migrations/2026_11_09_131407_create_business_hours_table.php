<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();

            // Dia da semana: 0 = domingo, 6 = sábado
            $table->unsignedTinyInteger('day_of_week');

            // Horário de funcionamento
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();

            // Permite fechar a barbearia nesse dia
            $table->boolean('is_closed')->default(false);

            $table->timestamps();

            // Apenas um registro por dia da semana
            $table->unique('day_of_week');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
