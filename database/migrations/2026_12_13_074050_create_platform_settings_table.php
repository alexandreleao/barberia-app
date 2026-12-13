<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('platform_name', 120)->default('Barberia App');
            $table->string('description', 500)->nullable();
            $table->string('locale', 10)->default('pt_BR');
            $table->string('currency', 3)->default('BRL');
            $table->string('timezone')->default('America/Bahia');
            $table->boolean('registrations_enabled')->default(true);
            $table->boolean('barbershop_approval_required')->default(true);
            $table->boolean('maintenance_mode')->default(false);
            $table->timestamps();
        });

        DB::table('platform_settings')->insert([
            'id' => 1,
            'platform_name' => 'Barberia App',
            'description' => 'Marketplace de serviços',
            'locale' => 'pt_BR',
            'currency' => 'BRL',
            'timezone' => 'America/Bahia',
            'registrations_enabled' => true,
            'barbershop_approval_required' => true,
            'maintenance_mode' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
