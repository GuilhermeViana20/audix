<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nome para planilhas: o que aparece como CLIENTE no topo das planilhas.
     * Nome social e nome fantasia ficam para o manual de boas práticas.
     * Os cadastros existentes recebem o nome social (o que as planilhas já mostravam), ou o fantasia.
     */
    public function up(): void
    {
        Schema::table('supermercados', function (Blueprint $table) {
            $table->string('nome_planilha', 120)->nullable()->after('nome');
        });

        DB::table('supermercados')->update([
            'nome_planilha' => DB::raw("COALESCE(NULLIF(TRIM(nome_social), ''), nome)"),
        ]);
    }

    public function down(): void
    {
        Schema::table('supermercados', function (Blueprint $table) {
            $table->dropColumn('nome_planilha');
        });
    }
};
