<?php

use App\Http\Controllers\LinhaPlanilhaController;
use App\Http\Controllers\ManualBoasPraticasController;
use App\Http\Controllers\SecaoController;
use App\Http\Controllers\SupermercadoController;
use App\Http\Controllers\PdfHigieneController;
use App\Http\Controllers\RelatorioController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::view('/', 'inicio')->name('inicio');

    // Escolha do supermercado para o tipo de planilha
    Route::get('/planilhas/{tipo}', function (string $tipo) {
        // O manual de boas práticas não é uma planilha, mas usa a mesma escolha de supermercado
        $tipos = \App\Models\Planilha::TIPOS + ['manual' => 'Manual de Boas Práticas'];
        abort_unless(array_key_exists($tipo, $tipos), 404);

        $nomeTipo = $tipos[$tipo];
        $supermercados = \App\Models\Supermercado::ordenadoPorNomeCliente()->get(['id', 'nome', 'nome_planilha', 'logo_caminho']);

        // Marcações deste tipo: supermercado_id => data
        // (atualizado: card verde; onedrive: etiqueta azul "OneDrive")
        $registros = ($tipo === 'manual'
            ? \App\Models\ManualBoasPraticas::query()
            : \App\Models\Planilha::where('tipo', $tipo))
            ->where(fn ($consulta) => $consulta->whereNotNull('atualizado_em')->orWhereNotNull('onedrive_em'))
            ->get(['supermercado_id', 'atualizado_em', 'onedrive_em']);
        $datas = fn (string $coluna) => $registros->whereNotNull($coluna)
            ->mapWithKeys(fn ($registro) => [$registro->supermercado_id => $registro->{$coluna}->format('d/m/Y')]);
        $atualizados = $datas('atualizado_em');
        $noOnedrive = $datas('onedrive_em');

        return view('planilhas.supermercados', compact('tipo', 'nomeTipo', 'supermercados', 'atualizados', 'noOnedrive'));
    })->name('planilhas.supermercados');
    Route::get('/supermercados', [SupermercadoController::class, 'index'])->name('supermercados.index');
    Route::get('/supermercados/novo', [SupermercadoController::class, 'criar'])->name('supermercados.criar');
    Route::post('/supermercados', [SupermercadoController::class, 'store'])->name('supermercados.store');
    Route::get('/supermercados/{supermercado}/editar', [SupermercadoController::class, 'editar'])->name('supermercados.editar');
    Route::put('/supermercados/{supermercado}', [SupermercadoController::class, 'update'])->name('supermercados.update');
    Route::delete('/supermercados/{supermercado}', [SupermercadoController::class, 'destroy'])->name('supermercados.destroy');

    Route::get('/higiene/{supermercado?}', function (?\App\Models\Supermercado $supermercado = null) {
        if (! $supermercado) {
            return redirect()->route('planilhas.supermercados', 'higiene');
        }

        $supermercados = \App\Models\Supermercado::orderBy('nome')->get(['id', 'nome']);

        return view('planilha.index', compact('supermercado', 'supermercados'));
    })->name('higiene.index');

    Route::get('/higiene/{supermercado}/pdf', [PdfHigieneController::class, 'gerar'])->name('higiene.pdf');

    // Controle de temperatura: mesmo editor da higiene, com o box de legenda
    Route::get('/temperatura/{supermercado?}', function (?\App\Models\Supermercado $supermercado = null) {
        if (! $supermercado) {
            return redirect()->route('planilhas.supermercados', 'temperatura');
        }

        $supermercados = \App\Models\Supermercado::orderBy('nome')->get(['id', 'nome']);
        $tipo = 'temperatura';

        return view('planilha.index', compact('supermercado', 'supermercados', 'tipo'));
    })->name('temperatura.index');

    // Controle de pragas (CIP): seções e folhas com a legenda de pragas
    Route::get('/pragas/{supermercado}', [\App\Http\Controllers\PragasController::class, 'index'])->name('pragas.index');
    Route::post('/pragas/{supermercado}/secoes', [\App\Http\Controllers\PragasController::class, 'store'])->name('pragas.secoes.store');
    Route::delete('/pragas/secoes/{secao}', [\App\Http\Controllers\PragasController::class, 'destroy'])->name('pragas.secoes.destroy');

    // Manual de boas práticas: capa com o cadastro do supermercado, texto editável e rodapé de assinaturas
    Route::get('/manual/{supermercado}', [ManualBoasPraticasController::class, 'index'])->name('manual.index');
    Route::put('/manual/{supermercado}', [ManualBoasPraticasController::class, 'salvar'])->name('manual.salvar');
    Route::put('/manual/{supermercado}/{marcacao}', [ManualBoasPraticasController::class, 'marcar'])
        ->whereIn('marcacao', array_keys(\App\Models\Planilha::MARCACOES))->name('manual.marcacao');

    Route::prefix('api')->group(function () {
        // Planilhas (por tipo) e suas seções
        Route::get('supermercados/{supermercado}/planilhas/{tipo}', [SupermercadoController::class, 'planilha']);
        Route::post('planilhas/{planilha}/secoes', [SecaoController::class, 'store']);
        Route::post('planilhas/{planilha}/importacao', [\App\Http\Controllers\ImportacaoPlanilhaController::class, 'store']);
        Route::post('planilhas/{planilha}/relatorios', [RelatorioController::class, 'store']);
        Route::put('planilhas/{planilha}/modelo', [\App\Http\Controllers\PlanilhaController::class, 'atualizarModelo']);
        // "Marcar como atualizado" / "Marcar no OneDrive"
        Route::put('planilhas/{planilha}/{marcacao}', [\App\Http\Controllers\PlanilhaController::class, 'marcar'])
            ->whereIn('marcacao', array_keys(\App\Models\Planilha::MARCACOES))->name('planilhas.marcacao');
        Route::put('secoes/{secao}', [SecaoController::class, 'update']);
        Route::delete('secoes/{secao}', [SecaoController::class, 'destroy']);

        // Linhas das seções

        Route::get('secoes/{secao}/linhas', [LinhaPlanilhaController::class, 'index']);
        Route::put('secoes/{secao}/linhas', [LinhaPlanilhaController::class, 'sincronizar']);
        Route::post('secoes/{secao}/copiar-para-todas', [LinhaPlanilhaController::class, 'copiarParaTodas']);
        Route::post('secoes/{secao}/copiar-para-supermercado', [SecaoController::class, 'copiarParaSupermercado']);

    });
});