<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Endereço do supermercado (um por supermercado), usado na capa do manual de boas práticas. */
    public function up(): void
    {
        Schema::create('enderecos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supermercado_id')->unique()->constrained('supermercados')->cascadeOnDelete();
            $table->string('logradouro', 160)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 80)->nullable();
            $table->string('municipio', 80)->nullable();
            $table->char('uf', 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enderecos');
    }
};
