<?php

namespace App\Http\Controllers;

use App\Models\Endereco;
use App\Models\Planilha;
use App\Models\Supermercado;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupermercadoController extends Controller
{
    public function index(): View
    {
        $supermercados = Supermercado::ordenadoPorNomeCliente()->get();

        return view('supermercados.index', compact('supermercados'));
    }

    public function criar(): View
    {
        return view('supermercados.form', ['supermercado' => new Supermercado()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);

        $supermercado = Supermercado::create([
            'nome' => $dados['nome'],
            'nome_planilha' => $dados['nome_planilha'],
            'nome_social' => $dados['nome_social'] ?? null,
            'cnpj' => $dados['cnpj'] ?? null,
            'slug' => $this->slugUnico($dados['nome']),
        ]);

        $this->guardarLogo($request, $supermercado);
        $this->guardarEndereco($dados, $supermercado);

        return redirect()->route('supermercados.index')->with('ok', "{$supermercado->nome} cadastrado.");
    }

    public function editar(Supermercado $supermercado): View
    {
        $supermercado->load('endereco');

        return view('supermercados.form', compact('supermercado'));
    }

    public function update(Request $request, Supermercado $supermercado): RedirectResponse
    {
        $dados = $this->validar($request);

        $supermercado->update([
            'nome' => $dados['nome'],
            'nome_planilha' => $dados['nome_planilha'],
            'nome_social' => $dados['nome_social'] ?? null,
            'cnpj' => $dados['cnpj'] ?? null,
            'slug' => $this->slugUnico($dados['nome'], $supermercado->id),
        ]);

        $this->guardarLogo($request, $supermercado);
        $this->guardarEndereco($dados, $supermercado);

        return redirect()->route('supermercados.index')->with('ok', "{$supermercado->nome} atualizado.");
    }

    /** Remove o supermercado, junto com suas seções, linhas e logo. */
    public function destroy(Supermercado $supermercado): RedirectResponse
    {
        $nome = $supermercado->nome;

        $supermercado->delete();

        return redirect()->route('supermercados.index')->with('ok', "{$nome} removido.");
    }

    /** Seções e linhas do supermercado, em uma só resposta, para montar a planilha. */
    public function planilha(Supermercado $supermercado, string $tipo): JsonResponse
    {
        $planilha = $supermercado->planilha($tipo);

        $secoes = $planilha->secoes()
            ->with('linhas')
            ->get()
            ->map(fn ($secao) => [
                'id' => $secao->id,
                'nome' => $secao->nome,
                'titulo_primeira_coluna' => $secao->titulo_primeira_coluna,
                'legenda' => $secao->legenda,
                'linhas' => $secao->linhas->map(fn ($l) => [
                    'id' => $l->id,
                    'tipo' => $l->tipo,
                    'texto' => $l->texto,
                ])->values(),
            ])->values();

        return response()->json([
            'planilha' => [
                'id' => $planilha->id,
                'tipo' => $planilha->tipo,
                'nome' => $planilha->nome,
                'modelo' => $planilha->modelo ?? 'padrao',
                'atualizado_em' => $planilha->atualizado_em?->format('d/m/Y'),
                'onedrive_em' => $planilha->onedrive_em?->format('d/m/Y'),
            ],
            'modelos' => $tipo === 'temperatura' ? Planilha::MODELOS_TEMPERATURA : [],
            'logo_url' => $supermercado->logo_url,
            'nome_cliente' => $supermercado->nome_cliente,
            'secoes' => $secoes,
        ]);
    }

    private function validar(Request $request): array
    {
        // CNPJ guardado sempre no formato 00.000.000/0000-00
        $cnpj = preg_replace('/\D/', '', (string) $request->input('cnpj', ''));
        $request->merge(['cnpj' => $cnpj === '' ? null : $cnpj]);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'nome_planilha' => ['required', 'string', 'max:120'],
            'nome_social' => ['nullable', 'string', 'max:120'],
            'cnpj' => ['nullable', 'digits:14'],
            'logo_url' => ['nullable', 'url:http,https', 'max:500', 'regex:/\.(png|jpe?g|webp|svg|gif)(\?.*)?$/i'],
            'endereco.logradouro' => ['nullable', 'string', 'max:160'],
            'endereco.numero' => ['nullable', 'string', 'max:20'],
            'endereco.bairro' => ['nullable', 'string', 'max:80'],
            'endereco.municipio' => ['nullable', 'string', 'max:80'],
            'endereco.uf' => ['nullable', Rule::in(array_keys(Endereco::UFS))],
        ], [
            'nome.required' => 'Informe o nome fantasia do supermercado.',
            'nome_planilha.required' => 'Informe o nome que vai aparecer nas planilhas.',
            'cnpj.digits' => 'O CNPJ deve ter 14 números.',
            'logo_url.url' => 'Informe um link válido, começando com http:// ou https://.',
            'logo_url.regex' => 'Use o link direto da imagem, que termina em .png, .jpg, .webp, .svg ou .gif.',
            'endereco.uf.in' => 'Escolha uma UF da lista.',
        ]);

        if (! empty($dados['cnpj'])) {
            $dados['cnpj'] = preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $dados['cnpj']);
        }

        return $dados;
    }

    /** Cria ou atualiza o endereço do supermercado (campos vazios ficam nulos). */
    private function guardarEndereco(array $dados, Supermercado $supermercado): void
    {
        $endereco = collect(['logradouro', 'numero', 'bairro', 'municipio', 'uf'])
            ->mapWithKeys(fn (string $campo) => [$campo => filled($dados['endereco'][$campo] ?? null) ? trim($dados['endereco'][$campo]) : null])
            ->all();

        if (! $supermercado->endereco && collect($endereco)->filter()->isEmpty()) {
            return;
        }

        $supermercado->endereco()->updateOrCreate([], $endereco);
    }

    /** Guarda o link da logo informado no formulário (vazio remove a logo). */
    private function guardarLogo(Request $request, Supermercado $supermercado): void
    {
        $url = trim((string) $request->input('logo_url', ''));

        $supermercado->update(['logo_caminho' => $url === '' ? null : $url]);
    }

    /** Gera o slug a partir do nome, acrescentando -2, -3… se já existir. */
    private function slugUnico(string $nome, ?int $ignorarId = null): string
    {
        $base = Str::slug($nome) ?: 'supermercado';
        $slug = $base;
        $n = 2;

        while (Supermercado::where('slug', $slug)
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }
}
