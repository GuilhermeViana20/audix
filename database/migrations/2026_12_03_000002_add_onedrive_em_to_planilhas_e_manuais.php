<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Marcar no OneDrive": data em que a planilha (ou o manual) foi marcada como enviada ao OneDrive.
     * Nulo = não marcada. A lista de supermercados de cada tipo mostra uma etiqueta azul nos marcados.
     */
    public function up(): void
    {
        Schema::table('planilhas', function (Blueprint $table) {
            $table->timestamp('onedrive_em')->nullable()->after('atualizado_em');
        });
        Schema::table('manuais_boas_praticas', function (Blueprint $table) {
            $table->timestamp('onedrive_em')->nullable()->after('atualizado_em');
        });
    }

    public function down(): void
    {
        Schema::table('planilhas', function (Blueprint $table) {
            $table->dropColumn('onedrive_em');
        });
        Schema::table('manuais_boas_praticas', function (Blueprint $table) {
            $table->dropColumn('onedrive_em');
        });
    }
};
