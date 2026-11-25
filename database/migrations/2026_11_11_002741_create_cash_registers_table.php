<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();

            // Usuário responsável pela abertura
            $table->foreignId('opened_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Usuário responsável pelo fechamento
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Valores do caixa
            $table->decimal('opening_balance', 10, 2)->default(0);
            $table->decimal('expected_balance', 10, 2)->nullable();
            $table->decimal('counted_balance', 10, 2)->nullable();
            $table->decimal('difference', 10, 2)->nullable();

            // Datas e horários
            $table->dateTime('opened_at');
            $table->dateTime('closed_at')->nullable();

            // Situação do caixa
            $table->string('status', 20)->default('open');

            // Observações
            $table->text('opening_notes')->nullable();
            $table->text('closing_notes')->nullable();

            $table->timestamps();

            // Índices para consultas
            $table->index(['status', 'opened_at']);
            $table->index('opened_by');
            $table->index('closed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_registers');
    }
};
