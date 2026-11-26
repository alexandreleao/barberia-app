<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barbershop_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barbershop_id')
                ->constrained('barbershops')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('role', 30)->default('receptionist');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['barbershop_id', 'user_id'],
                'barbershop_user_unique'
            );

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbershop_user');
    }
};
