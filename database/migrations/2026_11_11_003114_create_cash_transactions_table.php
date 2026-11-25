<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();

            // Caixa ao qual a movimentação pertence
            $table->foreignId('cash_register_id')
                ->constrained('cash_registers')
                ->restrictOnDelete();

            // Usuário responsável pelo lançamento
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Tipo de movimentação: entrada, saída ou ajuste
            $table->string('type', 20);

            // Descrição e valor
            $table->string('description', 150);
            $table->decimal('amount', 10, 2);

            // Data e hora da movimentação
            $table->dateTime('occurred_at');

            // Observações e justificativa
            $table->text('notes')->nullable();

            $table->timestamps();

            // Índices para consultas do caixa
            $table->index(['cash_register_id', 'occurred_at']);
            $table->index(['type', 'occurred_at']);
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
