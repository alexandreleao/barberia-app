<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_services', function (Blueprint $table) {
            $table->id();

            // Agendamento relacionado
            $table->foreignId('appointment_id')
                ->constrained()
                ->restrictOnDelete();

            // Serviço escolhido pelo cliente
            $table->foreignId('service_id')
                ->constrained()
                ->restrictOnDelete();

            // Profissional que executará o serviço
            $table->foreignId('professional_id')
                ->constrained()
                ->restrictOnDelete();

            // Dados históricos do serviço no momento do agendamento
            $table->string('service_name', 150);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('duration_minutes');

            // Quantidade e observações
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->text('notes')->nullable();

            $table->timestamps();

            // Índices
            $table->index('appointment_id');
            $table->index('service_id');
            $table->index('professional_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_services');
    }
};
