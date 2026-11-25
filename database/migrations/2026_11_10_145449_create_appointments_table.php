<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            // Cliente do agendamento
            $table->foreignId('customer_id')
                ->constrained()
                ->restrictOnDelete();

            // Barbeiro responsável
            $table->foreignId('professional_id')
                ->constrained()
                ->restrictOnDelete();

            // Data e horário do atendimento
            $table->dateTime('start_at');
            $table->dateTime('end_at');

            // Situação do agendamento
            $table->string('status', 30)->default('scheduled');

            // Origem do agendamento
            $table->string('source', 30)->default('reception');

            // Observações
            $table->text('notes')->nullable();

            // Controle de confirmação e cancelamento
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            // Índices para consultas da agenda
            $table->index(['professional_id', 'start_at']);
            $table->index(['customer_id', 'start_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
