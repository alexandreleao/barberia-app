<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employment_contracts', function (Blueprint $table) {
            $table->id();

            // Empregado vinculado ao contrato
            $table->foreignId('professional_id')
                ->constrained()
                ->restrictOnDelete();

            // Dados do contrato
            $table->string('contract_type', 40);
            $table->date('admission_date');
            $table->date('termination_date')->nullable();

            // Jornada contratual
            $table->decimal('weekly_hours', 5, 2);

            // Remuneração
            $table->string('salary_type', 30);
            $table->decimal('salary_amount', 10, 2);

            // Situação do contrato
            $table->string('status', 20)->default('active');

            // Documento e observações
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['professional_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employment_contracts');
    }
};
