<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_financial_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->nullable()
                ->constrained('subscriptions')
                ->nullOnDelete();

            $table->foreignId('barbershop_id')
                ->nullable()
                ->constrained('barbershops')
                ->nullOnDelete();

            $table->string('type', 30);
            $table->string('status', 30)->default('pending');

            $table->decimal('amount', 12, 2);
            $table->decimal('commission_rate', 5, 2)->nullable();

            $table->string('currency', 3)->default('BRL');
            $table->string('payment_method', 50)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('description', 180);

            $table->date('occurred_at')->nullable();
            $table->date('due_at')->nullable();
            $table->date('paid_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('occurred_at');
            $table->index('due_at');
            $table->index('barbershop_id');
            $table->index('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_financial_transactions');
    }
};
