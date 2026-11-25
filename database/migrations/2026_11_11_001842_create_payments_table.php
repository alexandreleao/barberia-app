<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Agendamento relacionado ao pagamento
            $table->foreignId('appointment_id')
                ->constrained()
                ->restrictOnDelete();

            // Usuário responsável pelo recebimento
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Dados do pagamento
            $table->decimal('amount', 10, 2);

            // Forma de pagamento
            // Ex.: cash, pix, credit_card, debit_card
            $table->string('payment_method', 30);

            // Situação do pagamento
            // Ex.: paid, refunded, cancelled
            $table->string('status', 20)->default('paid');

            // Data e hora do recebimento
            $table->dateTime('paid_at')->nullable();

            // Identificação da transação externa
            $table->string('transaction_reference')->nullable();

            // Observações
            $table->text('notes')->nullable();

            $table->timestamps();

            // Índices para consultas financeiras
            $table->index(['appointment_id', 'status']);
            $table->index(['payment_method', 'paid_at']);
            $table->index('received_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
