<?php

namespace App\Http\Controllers;

use App\Models\ManualBoasPraticas;
use App\Models\Planilha;
use App\Models\Supermercado;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManualBoasPraticasController extends Controller
{
    /** Tamanho máximo de cada assinatura (data URL). O recorte na tela gera imagens bem menores. */
    private const ASSINATURA_MAX = 1_500_000;

    /** Editor do manual: capa preenchida com o cadastro, texto editável e rodapé de assinaturas. */
    public function index(Supermercado $supermercado): View
    {
        $supermercado->loadMissing(['endereco', 'manualBoasPraticas']);
        $manual = $supermercado->manualBoasPraticas ?? new ManualBoasPraticas([
            'codigo' => 'MBP',
            'revisao' => '01',
        ]);

        // Elaborado no mês atual, com validade de um ano
        $hoje = now();
        $dados = [
            'codigo' => $manual->codigo,
            'revisao' => $manual->revisao,
            'conteudo' => $manual->conteudoOuPadrao(),
            'conteudoPadrao' => ManualBoasPraticas::conteudoPadrao(),
            'rodape' => $this->rodapeCompleto($manual->rodape),
            'elaborado' => $hoje->format('m/Y'),
            'validade' => $hoje->copy()->addYear()->format('m/Y'),
            'ano' => $hoje->format('Y'),
            'salvo' => $manual->exists,
            'urlSalvar' => route('manual.salvar', $supermercado),
            // Botões "Marcar como atualizado" e "Marcar no OneDrive": rota e data de cada marcação
            'marcacoes' => collect(Planilha::MARCACOES)->map(fn (string $coluna, string $marcacao) => [
                'url' => route('manual.marcacao', [$supermercado, $marcacao]),
                'em' => $manual->{$coluna}?->format('d/m/Y'),
            ])->all(),
            'nomeArquivo' => 'MBP_'.mb_strtoupper(str_replace(' ', '_', $supermercado->nome_cliente)).'_'.$hoje->format('Y'),
        ];

        return view('manual.index', compact('supermercado', 'dados'));
    }

    public function salvar(Request $request, Supermercado $supermercado): JsonResponse
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:20'],
            'revisao' => ['required', 'string', 'max:10'],
            'conteudo' => ['required', 'string', 'max:500000'],
            'rodape' => ['required', 'array', 'size:3'],
            'rodape.*.titulo' => ['nullable', 'string', 'max:60'],
            'rodape.*.nome' => ['nullable', 'string', 'max:120'],
            'rodape.*.cargo' => ['nullable', 'string', 'max:120'],
            'rodape.*.assinatura' => ['nullable', 'string', 'max:'.self::ASSINATURA_MAX, 'regex:#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#'],
            'rodape.*.registro' => ['nullable', 'string', 'max:60'],
            'rodape.*.altura' => ['nullable', 'integer', 'min:20', 'max:90'],
        ], [
            'conteudo.required' => 'O texto do manual está vazio.',
            'rodape.*.assinatura.max' => 'A imagem da assinatura ficou grande demais. Recorte uma área menor.',
            'rodape.*.assinatura.regex' => 'A assinatura precisa ser uma imagem PNG ou JPG.',
        ]);

        $conteudo = ManualBoasPraticas::limparHtml($dados['conteudo']);
        if (trim(strip_tags($conteudo)) === '') {
            return response()->json(['message' => 'O texto do manual está vazio.'], 422);
        }

        $manual = $supermercado->manualBoasPraticas()->updateOrCreate([], [
            'codigo' => trim($dados['codigo']),
            'revisao' => trim($dados['revisao']),
            'conteudo' => $conteudo,
            'rodape' => $this->rodapeCompleto($dados['rodape']),
        ]);

        return response()->json([
            'conteudo' => $manual->conteudo,
            'atualizado_em' => $manual->updated_at->format('d/m/Y H:i'),
        ]);
    }

    /** Marca (ou desmarca) o manual como atualizado ou no OneDrive; cria o registro se o manual ainda não foi salvo. */
    public function marcar(Request $request, Supermercado $supermercado, string $marcacao): JsonResponse
    {
        $coluna = Planilha::MARCACOES[$marcacao];
        $dados = $request->validate(['marcado' => ['required', 'boolean']]);

        $manual = $supermercado->manualBoasPraticas()->updateOrCreate([], [
            $coluna => $dados['marcado'] ? now() : null,
        ]);

        return response()->json(['marcado_em' => $manual->{$coluna}?->format('d/m/Y')]);
    }

    /** Sempre três colunas, com os campos esperados (completa o que faltar com o padrão). */
    private function rodapeCompleto(?array $rodape): array
    {
        return collect(ManualBoasPraticas::RODAPE_PADRAO)
            ->map(function (array $padrao, int $i) use ($rodape) {
                $coluna = $rodape[$i] ?? [];

                return [
                    'titulo' => trim((string) ($coluna['titulo'] ?? $padrao['titulo'])),
                    'nome' => trim((string) ($coluna['nome'] ?? '')),
                    'cargo' => trim((string) ($coluna['cargo'] ?? '')),
                    'registro' => trim((string) ($coluna['registro'] ?? '')),
                    'assinatura' => $coluna['assinatura'] ?? null,
                    'altura' => (int) ($coluna['altura'] ?? $padrao['altura']),
                ];
            })
            ->all();
    }
}
