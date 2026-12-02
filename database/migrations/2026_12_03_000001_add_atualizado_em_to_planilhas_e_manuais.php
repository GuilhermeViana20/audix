<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Marcar como atualizado": data em que a planilha (ou o manual) foi marcada como atualizada.
     * Nulo = não marcada. A lista de supermercados de cada tipo destaca os cards marcados.
     */
    public function up(): void
    {
        Schema::table('planilhas', function (Blueprint $table) {
            $table->timestamp('atualizado_em')->nullable()->after('modelo');
        });
        Schema::table('manuais_boas_praticas', function (Blueprint $table) {
            $table->timestamp('atualizado_em')->nullable()->after('rodape');
        });
    }

    public function down(): void
    {
        Schema::table('planilhas', function (Blueprint $table) {
            $table->dropColumn('atualizado_em');
        });
        Schema::table('manuais_boas_praticas', function (Blueprint $table) {
            $table->dropColumn('atualizado_em');
        });
    }
};
