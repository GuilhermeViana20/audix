@extends('layouts.app')

@section('titulo', $supermercado->exists ? 'Editar supermercado' : 'Novo supermercado')

@section('breadcrumb')
    @include('partials.breadcrumb', ['itens' => [
        ['nome' => 'Início', 'url' => route('inicio')],
        ['nome' => 'Supermercados', 'url' => route('supermercados.index')],
        ['nome' => $supermercado->exists ? $supermercado->nome : 'Novo supermercado'],
    ]])
@endsection

@section('conteudo')
    @php($editando = $supermercado->exists)
    @php($linkAtual = $editando ? (string) $supermercado->logo_caminho : '')
    @php($previewInicial = old('logo_url', $linkAtual ?: ($editando ? $supermercado->logo_url : '')))

    <h1 class="text-2xl font-bold mb-6">{{ $editando ? 'Editar supermercado' : 'Novo supermercado' }}</h1>

    <form method="POST"
          action="{{ $editando ? route('supermercados.update', $supermercado) : route('supermercados.store') }}"
          class="w-full rounded-2xl bg-white p-6 shadow-sm md:p-8">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="grid items-start gap-8 lg:grid-cols-2">
            {{-- Logo e link à esquerda --}}
            <div class="space-y-5">
                <div>
                    <p class="mb-1 text-sm font-medium text-grafite/70">Logo</p>
                    <div class="flex h-40 w-full items-center justify-center rounded-xl bg-offwhite p-6">
                        <img id="logo_preview" alt="Pré-visualização da logo"
                             src="{{ $previewInicial }}"
                             class="max-h-20 max-w-full object-contain {{ $previewInicial ? '' : 'hidden' }}">
                        <span id="logo_vazio" class="text-xs font-bold text-grafite/50 {{ $previewInicial ? 'hidden' : '' }}">SEM LOGO</span>
                        <span id="logo_erro" class="hidden text-xs font-semibold text-red-500">Não foi possível carregar a imagem deste link</span>
                    </div>
                </div>

                <div>
                    <label for="logo_url" class="block text-sm font-medium text-grafite/70">Imagem (logo) — link</label>
                    <input id="logo_url" name="logo_url" type="url" inputmode="url"
                           value="{{ old('logo_url', $linkAtual) }}" maxlength="500"
                           placeholder="https://i.ibb.co/xxxx/logo.png"
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-grafite/50">Use o link direto da imagem, que termina em .png, .jpg, .webp, .svg ou .gif.</p>
                    @error('logo_url')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Nomes à direita --}}
            <div class="space-y-5">
                <div>
                    <label for="nome_planilha" class="block text-sm font-medium text-grafite/70">Nome para planilhas</label>
                    <input id="nome_planilha" name="nome_planilha" value="{{ old('nome_planilha', $supermercado->nome_planilha) }}" maxlength="120" required
                           placeholder="Ex.: Aconchemax Supermercados"
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-grafite/50">Aparece como CLIENTE no topo das planilhas.</p>
                    @error('nome_planilha')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nome_social" class="block text-sm font-medium text-grafite/70">Nome Social</label>
                    <input id="nome_social" name="nome_social" value="{{ old('nome_social', $supermercado->nome_social) }}" maxlength="120"
                           placeholder="Ex.: Aconchegante Comércio de Alimentos Ltda"
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-grafite/50">Razão social na capa do manual de boas práticas.</p>
                    @error('nome_social')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nome" class="block text-sm font-medium text-grafite/70">Nome Fantasia</label>
                    <input id="nome" name="nome" value="{{ old('nome', $supermercado->nome) }}" maxlength="120" required
                           placeholder="Ex.: Aconchemax"
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-grafite/50">Nome comercial no manual de boas práticas; também identifica o supermercado nas listas.</p>
                    @error('nome')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cnpj" class="block text-sm font-medium text-grafite/70">CNPJ</label>
                    <input id="cnpj" name="cnpj" value="{{ old('cnpj', $supermercado->cnpj) }}" maxlength="18" inputmode="numeric"
                           placeholder="00.000.000/0000-00" data-mascara-cnpj
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                    @error('cnpj')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Endereço: usado na capa do manual de boas práticas --}}
        @php($endereco = $supermercado->endereco)
        <fieldset class="mt-8 border-t border-grafite/10 pt-6">
            <legend class="sr-only">Endereço</legend>
            <p class="mb-4 text-sm font-semibold">Endereço <span class="font-normal text-grafite/50">— aparece na capa do manual de boas práticas</span></p>
            <div class="grid gap-5 md:grid-cols-6">
                <div class="md:col-span-5">
                    <label for="endereco_logradouro" class="block text-sm font-medium text-grafite/70">Logradouro</label>
                    <input id="endereco_logradouro" name="endereco[logradouro]" value="{{ old('endereco.logradouro', $endereco?->logradouro) }}" maxlength="160"
                           placeholder="Ex.: Rua Coronel João Correia Mendes" data-maiusculas
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="endereco_numero" class="block text-sm font-medium text-grafite/70">Nº</label>
                    <input id="endereco_numero" name="endereco[numero]" value="{{ old('endereco.numero', $endereco?->numero) }}" maxlength="20"
                           placeholder="75" data-maiusculas
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="endereco_bairro" class="block text-sm font-medium text-grafite/70">Bairro</label>
                    <input id="endereco_bairro" name="endereco[bairro]" value="{{ old('endereco.bairro', $endereco?->bairro) }}" maxlength="80"
                           placeholder="Ex.: Centro" data-maiusculas
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="endereco_municipio" class="block text-sm font-medium text-grafite/70">Município</label>
                    <input id="endereco_municipio" name="endereco[municipio]" value="{{ old('endereco.municipio', $endereco?->municipio) }}" maxlength="80"
                           placeholder="Ex.: Guaiúba" data-maiusculas
                           class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="endereco_uf" class="block text-sm font-medium text-grafite/70">UF</label>
                    @php($ufAtual = old('endereco.uf', $endereco?->uf))
                    <select id="endereco_uf" name="endereco[uf]" class="mt-1 w-full rounded-xl bg-offwhite px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach (\App\Models\Endereco::UFS as $sigla => $nomeUf)
                            <option value="{{ $sigla }}" @selected($ufAtual === $sigla)>{{ $sigla }} — {{ $nomeUf }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @foreach (['logradouro', 'numero', 'bairro', 'municipio', 'uf'] as $campoEndereco)
                @error('endereco.'.$campoEndereco)
                    <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                @enderror
            @endforeach
        </fieldset>

        <div class="flex items-center justify-end gap-3 pt-2 text-sm">
            <a href="{{ route('supermercados.index') }}" class="font-medium text-grafite/70">Voltar</a>
            <button class="rounded-xl bg-azul px-4 py-2 font-semibold text-white">{{ $editando ? 'Salvar dados' : 'Cadastrar' }}</button>
        </div>
    </form>


    @vite('resources/js/maiusculas.js')
    <script>
        (() => {
            const campo = document.getElementById('logo_url');
            const img = document.getElementById('logo_preview');
            const vazio = document.getElementById('logo_vazio');
            const erro = document.getElementById('logo_erro');

            const mostrar = url => {
                erro.classList.add('hidden');
                if (!url) {
                    img.classList.add('hidden');
                    vazio.classList.remove('hidden');
                    return;
                }
                vazio.classList.add('hidden');
                img.classList.remove('hidden');
                img.src = url;
            };

            img.addEventListener('error', () => {
                if (img.getAttribute('src')) {
                    img.classList.add('hidden');
                    erro.classList.remove('hidden');
                }
            });
            campo.addEventListener('input', () => mostrar(campo.value.trim()));

            // Máscara do CNPJ: 00.000.000/0000-00
            const cnpj = document.querySelector('[data-mascara-cnpj]');
            const mascarar = v => v.replace(/\D/g, '').slice(0, 14)
                .replace(/^(\d{2})(\d)/, '$1.$2')
                .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                .replace(/\.(\d{3})(\d)/, '.$1/$2')
                .replace(/(\d{4})(\d)/, '$1-$2');
            cnpj.value = mascarar(cnpj.value);
            cnpj.addEventListener('input', () => { cnpj.value = mascarar(cnpj.value); });
        })();
    </script>
@endsection
