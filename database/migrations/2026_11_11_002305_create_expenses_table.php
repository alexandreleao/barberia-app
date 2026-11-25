<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();

            // Usuário responsável pelo lançamento
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Descrição e categoria da despesa
            $table->string('description', 150);
            $table->string('category', 50);

            // Valor da despesa
            $table->decimal('amount', 10, 2);

            // Datas de controle financeiro
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();

            // Forma de pagamento
            $table->string('payment_method', 30)->nullable();

            // Situação da despesa
            $table->string('status', 20)->default('pending');

            // Observações
            $table->text('notes')->nullable();

            $table->timestamps();

            // Índices para consultas financeiras
            $table->index(['status', 'due_date']);
            $table->index(['category', 'status']);
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
