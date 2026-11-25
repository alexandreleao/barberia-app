<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();

            // Identificação da empresa
            $table->string('trade_name', 150);
            $table->string('legal_name', 200)->nullable();
            $table->string('cnpj', 18)->nullable()->unique();

            // Contato
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email')->nullable();

            // Endereço
            $table->string('zip_code', 10)->nullable();
            $table->string('street', 150)->nullable();
            $table->string('number', 20)->nullable();
            $table->string('complement', 100)->nullable();
            $table->string('neighborhood', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->char('state', 2)->nullable();

            // Apresentação
            $table->string('logo_path')->nullable();

            // Configurações do sistema
            $table->string('timezone', 50)->default('America/Bahia');
            $table->unsignedSmallInteger('booking_interval_minutes')
                ->default(15);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
