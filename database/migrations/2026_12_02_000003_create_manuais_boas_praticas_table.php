<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Manual de boas práticas do supermercado: o texto editado na tela e o rodapé de assinaturas.
     * Conteúdo vazio usa o texto padrão; as datas (elaborado/validade) e a marca d'água são calculadas na hora.
     */
    public function up(): void
    {
        Schema::create('manuais_boas_praticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supermercado_id')->unique()->constrained('supermercados')->cascadeOnDelete();
            $table->string('codigo', 20)->default('MBP');
            $table->string('revisao', 10)->default('01');
            $table->longText('conteudo')->nullable();
            // Três colunas: título, nome, cargo, assinatura (imagem em data URL) e altura da assinatura
            $table->longText('rodape')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manuais_boas_praticas');
    }
};
