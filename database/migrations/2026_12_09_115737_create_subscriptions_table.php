<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barbershop_id')
                ->constrained('barbershops')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->string('status', 30)->default('trialing');

            $table->string('billing_cycle', 20)->default('monthly');

            $table->date('starts_at');
            $table->date('trial_ends_at')->nullable();

            $table->date('current_period_starts_at')->nullable();
            $table->date('current_period_ends_at')->nullable();

            $table->date('canceled_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['barbershop_id', 'status']);
            $table->index(['plan_id', 'status']);
            $table->index('current_period_ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
