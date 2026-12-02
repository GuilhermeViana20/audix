@php
    $endereco = $supermercado->endereco;
    // Dados da capa, preenchidos com o cadastro do supermercado
    $capa = [
        'razao_social' => mb_strtoupper((string) $supermercado->nome_social),
        'nome_comercial' => mb_strtoupper((string) $supermercado->nome),
        'cnpj' => (string) $supermercado->cnpj,
        'logradouro' => mb_strtoupper((string) $endereco?->logradouro),
        'numero' => mb_strtoupper((string) $endereco?->numero),
        'bairro' => mb_strtoupper((string) $endereco?->bairro),
        'municipio' => mb_strtoupper((string) $endereco?->municipio),
        'uf' => mb_strtoupper((string) $endereco?->uf_nome),
    ];
    $rotulos = [
        'razao_social' => 'Razão social', 'nome_comercial' => 'Nome comercial', 'cnpj' => 'CNPJ',
        'logradouro' => 'Endereço', 'numero' => 'Nº', 'bairro' => 'Bairro', 'municipio' => 'Município', 'uf' => 'UF',
    ];
    $faltando = collect($capa)->filter(fn ($v) => $v === '')->keys()->map(fn ($k) => $rotulos[$k]);
    $valor = fn (string $campo) => $capa[$campo] !== '' ? e($capa[$campo]) : '<span class="mbp-falta">não informado</span>';
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/audix-favicon.png">
    <script>
        (function () {
            var tema = null;
            try { tema = localStorage.getItem('audix-tema'); } catch (e) {}
            if (!tema) tema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'escuro' : 'claro';
            document.documentElement.classList.toggle('dark', tema === 'escuro');
        })();
    </script>
    {{-- O título vira o nome sugerido do PDF --}}
    <title>{{ $dados['nomeArquivo'] }}</title>
    <script>document.documentElement.classList.add('js');</script>
    <script>
        window.AUDIX_MANUAL = @json($dados + ['logoUrl' => $supermercado->logo_url]);
    </script>
    @vite(['resources/css/app.css', 'resources/js/carregando.js', 'resources/js/toast.js', 'resources/js/manualBoasPraticas.js', 'resources/js/marcarAtualizado.js'])
    <style>
        /* ---------- Folha A4 retrato (210 x 297 mm a 96 dpi = 794 x 1123 px) ---------- */
        .mbp-pagina { position: relative; width: 794px; height: 1123px; box-sizing: border-box; padding: 30px 50px 16px;
                      background: #fff; color: #000; font-family: 'Times New Roman', Times, serif; display: flex;
                      flex-direction: column; overflow: hidden; box-shadow: 0 2px 10px rgba(0, 0, 0, .12); }
        .mbp-pagina > * { position: relative; z-index: 1; }
        .mbp-pagina .mbp-marca { position: absolute; z-index: 0; inset: 0; display: flex; align-items: center; justify-content: center;
                                 pointer-events: none; user-select: none; }
        .mbp-pagina .mbp-marca span { transform: rotate(-55deg); font-size: 300px; font-weight: bold; letter-spacing: 12px;
                                      color: rgba(0, 0, 0, .07); line-height: 1; }

        .mbp-cab { width: 100%; border-collapse: collapse; table-layout: fixed; flex-shrink: 0; }
        .mbp-cab td { border: 1px solid #000; padding: 2px 6px; vertical-align: middle; }
        .mbp-cab .logo { width: 150px; height: 72px; text-align: center; }
        /* O Tailwind deixa <img> como bloco: margin auto centraliza a logo na célula */
        .mbp-cab .logo img { display: block; margin: 0 auto; max-height: 58px; max-width: 136px; object-fit: contain; }
        .mbp-cab .titulo { text-align: center; font-family: Cambria, 'Times New Roman', serif; font-weight: bold; font-size: 21px; }
        .mbp-cab .info { width: 130px; height: 24px; font-family: Cambria, 'Times New Roman', serif; font-weight: bold; font-size: 15px; }

        .mbp-corpo { flex: 1 1 auto; min-height: 0; overflow: hidden; margin-top: 16px; }

        /* Texto do manual: o mesmo estilo na folha e no editor */
        .mbp-texto { font-family: 'Times New Roman', Times, serif; font-size: 16px; line-height: 1.5; color: #000; }
        /* Títulos: mesmo corpo do texto, alinhados à esquerda, todos em negrito e sem caixa alta.
           Numeração: "1. Objetivo" no tópico principal; "5.1 Programas de Saúde" nos subníveis. */
        .mbp-texto h2, .mbp-texto h3, .mbp-texto h4 { font-size: 16px; line-height: 1.5; text-align: left; margin: 24px 0 12px; }
        .mbp-texto h2, .mbp-texto h3, .mbp-texto h4 { font-weight: bold; }
        /* Como no manual modelo: 1ª linha do parágrafo com recuo de 2 cm (75px); nas listas o traço fica
           a 2 cm e as linhas seguintes alinham com o texto do item. "sem-recuo" encosta na margem. */
        .mbp-texto p { margin: 0 0 8px; text-align: justify; text-indent: 75px; }
        .mbp-texto p.sem-recuo, .mbp-texto p.continua { text-indent: 0; }
        .mbp-texto ul, .mbp-texto ol { margin: 0 0 8px; padding-left: 94px; }
        .mbp-texto ul.sem-recuo, .mbp-texto ol.sem-recuo { padding-left: 19px; }
        .mbp-texto ul { list-style: none; }
        .mbp-texto ol { list-style: decimal; }
        .mbp-texto li { position: relative; text-align: justify; margin-bottom: 2px; }
        .mbp-texto ul > li::before { content: '-'; position: absolute; left: -19px; }
        .mbp-texto li.continua::before { content: none; }
        .mbp-texto ol > li.continua { list-style: none; }
        .mbp-corpo > :first-child { margin-top: 0; }

        /* Sumário (NBR 6027): título centralizado; cada item com a mesma grafia do título no texto,
           numeração alinhada à esquerda e página à direita. Cada item leva ao título. */
        .mbp-sum-titulo { text-align: center; font-family: Cambria, 'Times New Roman', serif; font-size: 20px; font-weight: bold; margin: 0 0 18px; }
        .mbp-sum { display: flex; align-items: baseline; gap: 4px; font-size: 15px; line-height: 1.5; font-weight: bold; color: #000; text-decoration: none; }
        .mbp-sum .pontos { flex: 1; border-bottom: 1px dotted #000; transform: translateY(-4px); min-width: 20px; }
        @media screen { .mbp-sum:hover { color: #3152dc; } }

        .mbp-revisao { font-size: 16px; font-weight: bold; margin: 0 0 6px; }
        .mbp-linha { height: 30px; border-bottom: 1px solid #000; }

        .mbp-rodape { flex-shrink: 0; margin-top: 10px; }
        .mbp-assinaturas { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .mbp-assinaturas td { border: 1px solid #000; padding: 4px 6px 3px; vertical-align: top; text-align: center; }
        .mbp-assinaturas .tit { text-align: center; font-weight: bold; font-size: 12px; }
        .mbp-assinaturas .assin { display: flex; align-items: flex-end; justify-content: center; overflow: hidden; }
        .mbp-assinaturas .assin img { max-height: 100%; max-width: 100%; object-fit: contain; }
        .mbp-assinaturas .nome, .mbp-assinaturas .cargo { font-weight: bold; font-size: 12px; line-height: 1.25; min-height: 15px; }
        .mbp-assinaturas .registro { font-size: 11.5px; line-height: 1.25; }
        .mbp-accp { margin-top: 2px; text-align: center; font-size: 10.5px; line-height: 1.3; color: #8a8a8a; }
        .mbp-accp b { color: #7a7a7a; }

        /* Capa */
        .mbp-capa { padding: 50px 64px 16px; }
        .mbp-capa-logo { height: 270px; display: flex; align-items: center; justify-content: center; margin-top: 20px; }
        .mbp-capa-logo img { max-height: 270px; max-width: 460px; object-fit: contain; }
        .mbp-capa-logo .vazio { width: 360px; height: 200px; border: 1px dashed #888; display: grid; place-items: center; font-size: 13px; color: #666; }
        .mbp-capa-titulo { margin: 46px 0 0; text-align: center; font-size: 32px; line-height: 1.25; font-weight: bold; }
        .mbp-capa-dados { margin-top: 70px; font-size: 14px; line-height: 1.85; }
        .mbp-capa-dados p { margin: 0; }
        .mbp-capa-dados .sep { display: inline-block; width: 28px; }
        .mbp-capa-datas { margin-top: auto; margin-bottom: 70px; text-align: right; font-size: 15px; font-weight: bold; line-height: 1.9; }
        .mbp-capa-datas p { margin: 0; }
        .mbp-falta { color: #c2410c; font-style: italic; font-size: 12px; }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            .nao-imprimir, .mbp-falta { display: none !important; }
            html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; height: auto !important; overflow: visible !important; }
            .mbp-layout, .mbp-area, #mbp-paginas { display: block !important; padding: 0 !important; margin: 0 !important; overflow: visible !important; height: auto !important; }
            .mbp-pagina { zoom: 1 !important; margin: 0 !important; box-shadow: none !important; width: 210mm; height: 297mm;
                          break-after: page; page-break-after: always; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .mbp-pagina:last-child { break-after: auto; page-break-after: auto; }
        }

        /* ---------- Tela ---------- */
        @media screen {
            #mbp-medidor { position: absolute; left: -20000px; top: 0; visibility: hidden; pointer-events: none; }
            .mbp-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; padding: 24px 32px 40px; align-items: start; }
            .mbp-painel { min-width: 0; display: flex; flex-direction: column; gap: 16px; }
            .mbp-card { border-radius: 16px; background: #fff; padding: 20px; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); outline: 1px solid rgba(15, 23, 42, .05); }
            .mbp-card h2 { font-size: 15px; font-weight: 650; margin: 0; }
            .mbp-card .sub { margin-top: 2px; font-size: 12px; color: #697386; }
            .mbp-dados { margin-top: 14px; display: grid; grid-template-columns: auto 1fr; gap: 6px 12px; font-size: 12.5px; }
            .mbp-dados dt { color: #697386; }
            .mbp-dados dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
            .mbp-aviso { margin-top: 14px; border-radius: 10px; background: #fff7ed; color: #9a3412; padding: 10px 12px; font-size: 12px; line-height: 1.5; }
            .mbp-aviso a, .mbp-link { color: #3152dc; font-weight: 600; text-decoration: underline; }
            .mbp-campos { margin-top: 14px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
            .mbp-campo label { display: block; font-size: 11px; font-weight: 600; color: #697386; margin-bottom: 4px; }
            .mbp-campo input[type=text] { width: 100%; min-width: 0; border-radius: 10px; background: #f5f7fa; padding: 8px 10px; font-size: 13px;
                                          border: 1px solid transparent; color: #151922; }
            .mbp-campo input[type=text]:focus { outline: none; border-color: #4063ff; background: #fff; }
            .mbp-colunas { margin-top: 14px; display: grid; gap: 12px; }
            .mbp-coluna { border: 1px solid #e4e9f2; border-radius: 14px; padding: 14px; background: #f9faff; display: grid; gap: 10px; }
            .mbp-coluna-topo { display: flex; align-items: center; justify-content: space-between; font-size: 11px; font-weight: 700; color: #3152dc; letter-spacing: .08em; text-transform: uppercase; }
            .mbp-assin-previa { height: 74px; border-radius: 10px; display: grid; place-items: center; overflow: hidden; border: 1px dashed #b9c3d5;
                                background-color: #fff; background-image: linear-gradient(45deg, #eef1f6 25%, transparent 25%, transparent 75%, #eef1f6 75%),
                                linear-gradient(45deg, #eef1f6 25%, transparent 25%, transparent 75%, #eef1f6 75%);
                                background-size: 14px 14px; background-position: 0 0, 7px 7px; }
            .mbp-assin-previa img { max-height: 66px; max-width: 95%; object-fit: contain; }
            .mbp-assin-previa span { font-size: 11px; color: #697386; background: #fff; padding: 2px 6px; border-radius: 6px; }
            .mbp-botoes { display: flex; flex-wrap: wrap; gap: 6px; }
            .mbp-botoes button, .mbp-btn { border: 1px solid #cbd5e1; border-radius: 9px; padding: 6px 10px; font-size: 12px; font-weight: 600; background: #fff; color: #151922; cursor: pointer; }
            .mbp-botoes button:hover:not(:disabled), .mbp-btn:hover:not(:disabled) { border-color: #4063ff; color: #3152dc; }
            .mbp-botoes button:disabled { opacity: .45; cursor: not-allowed; }
            .mbp-botoes .perigo { color: #b42336; }
            .mbp-faixa { display: flex; align-items: center; gap: 8px; font-size: 11px; color: #697386; }
            .mbp-faixa input { flex: 1; accent-color: #4063ff; }

            .mbp-area { min-width: 0; display: flex; flex-direction: column; gap: 14px; }
            .mbp-abas { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
            .mbp-seg { display: inline-flex; border-radius: 999px; background: #fff; padding: 4px; outline: 1px solid rgba(15, 23, 42, .08); }
            .mbp-seg button { border: 0; border-radius: 999px; padding: 7px 16px; font-size: 13px; font-weight: 600; color: #697386; background: transparent; cursor: pointer; }
            .mbp-seg button[aria-pressed=true] { background: #4063ff; color: #fff; }
            .mbp-info { font-size: 12px; color: #697386; }
            #mbp-paginas { display: flex; flex-direction: column; align-items: flex-start; gap: 24px; }
            #mbp-paginas .mbp-pagina { zoom: var(--mbp-zoom, 1); flex-shrink: 0; }
            #mbp-paginas[hidden] { display: none; }

            .mbp-editor-caixa { border-radius: 16px; background: #fff; box-shadow: 0 2px 10px rgba(0, 0, 0, .08); overflow: hidden; }
            .mbp-ferramentas { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 12px; border-bottom: 1px solid #e4e9f2; background: #f9faff; }
            .mbp-ferramentas button { border: 1px solid #d5dce8; border-radius: 8px; padding: 5px 9px; min-width: 32px; font-size: 12px; font-weight: 600; background: #fff; color: #151922; cursor: pointer; }
            .mbp-ferramentas button:hover { border-color: #4063ff; color: #3152dc; }
            .mbp-ferramentas .div { width: 1px; background: #d5dce8; margin: 2px 4px; }
            #mbp-editor { max-width: 794px; margin: 0 auto; padding: 32px 50px 60px; min-height: 600px; outline: none; background: #fff; }
            #mbp-editor h2, #mbp-editor h3, #mbp-editor h4 { color: #1f3a8a; }

            dialog.mbp-dialogo { border: 0; border-radius: 18px; padding: 0; width: min(720px, calc(100vw - 32px)); box-shadow: 0 20px 60px rgba(15, 23, 42, .35); color: #151922; }
            dialog.mbp-dialogo::backdrop { background: rgba(15, 23, 42, .55); }
            .mbp-dialogo-corpo { padding: 20px; display: grid; gap: 14px; }
            .mbp-dialogo h2 { margin: 0; font-size: 16px; font-weight: 700; }
            .mbp-dialogo p.dica { margin: 0; font-size: 12px; color: #697386; }
            .mbp-tela-recorte { display: grid; place-items: center; min-height: 200px; border-radius: 12px; padding: 10px;
                                background-color: #fff; background-image: linear-gradient(45deg, #eef1f6 25%, transparent 25%, transparent 75%, #eef1f6 75%),
                                linear-gradient(45deg, #eef1f6 25%, transparent 25%, transparent 75%, #eef1f6 75%);
                                background-size: 16px 16px; background-position: 0 0, 8px 8px; border: 1px solid #e4e9f2; }
            .mbp-tela-recorte canvas { max-width: 100%; cursor: crosshair; touch-action: none; }
            .mbp-dialogo-acoes { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; padding: 14px 20px; border-top: 1px solid #e4e9f2; background: #f9faff; }
            .mbp-dialogo-acoes .primario { background: #4063ff; border-color: #4063ff; color: #fff; }
            .mbp-dialogo-acoes .primario:hover { color: #fff; opacity: .9; }

            .dark .mbp-card { background: #111827; outline-color: #2c3548; }
            .dark .mbp-card .sub, .dark .mbp-dados dt, .dark .mbp-campo label, .dark .mbp-info, .dark .mbp-faixa { color: #a5afc2; }
            .dark .mbp-campo input[type=text] { background: #0b1220; color: #edf1fa; }
            .dark .mbp-coluna { background: #0f172a; border-color: #2c3548; }
            .dark .mbp-botoes button, .dark .mbp-btn { background: #111827; color: #edf1fa; border-color: #46516a; }
            .dark .mbp-seg { background: #111827; outline-color: #2c3548; }
            .dark .mbp-aviso { background: #431407; color: #fed7aa; }
            .dark .mbp-aviso a, .dark .mbp-link { color: #a5b5ff; }

            @media (min-width: 1280px) {
                body.audix-shell { height: 100vh; height: 100dvh; overflow: hidden; display: flex; flex-direction: column; }
                .mbp-layout { flex: 1; min-height: 0; overflow: hidden; grid-template-columns: clamp(340px, 28vw, 440px) minmax(0, 1fr); align-items: stretch; padding: 24px 32px; }
                .mbp-painel, .mbp-area { height: 100%; min-height: 0; overflow-y: auto; overflow-x: hidden; padding-right: 12px; padding-bottom: 24px; scrollbar-width: thin; }
            }
            @media (max-width: 767px) {
                .mbp-layout { padding: 20px 16px 32px; }
                .mbp-campos { grid-template-columns: 1fr; }
            }
        }
    </style>
</head>

<body class="audix-shell bg-offwhite text-grafite">
    <div class="planilha-topo nao-imprimir shrink-0 border-b border-grafite/10 bg-white">
        @include('partials.cabecalho')
        <div class="planilha-breadcrumb flex flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-8">
            <div class="flex min-w-0 items-center gap-3 [&>nav]:mb-0">
                @include('partials.breadcrumb', ['itens' => [
                    ['nome' => 'Início', 'url' => route('inicio')],
                    ['nome' => 'Manual de Boas Práticas', 'url' => route('planilhas.supermercados', 'manual')],
                    ['nome' => $supermercado->nome],
                ]])
            </div>
            <div class="min-w-0 flex-1 text-center">
                <p class="truncate text-base font-bold">Manual de Boas Práticas</p>
            </div>
            <div class="flex items-center gap-2">
                <span data-status class="hidden text-xs font-semibold text-amber-600 sm:inline"></span>
                <button type="button" class="botao-atualizado" data-marcacao="atualizado"
                        data-url="{{ $dados['marcacoes']['atualizado']['url'] }}"
                        data-marcado-em="{{ $dados['marcacoes']['atualizado']['em'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/></svg><span data-rotulo>Marcar como atualizado</span></button>
                <button type="button" class="botao-atualizado botao-onedrive" data-marcacao="onedrive"
                        data-url="{{ $dados['marcacoes']['onedrive']['url'] }}"
                        data-marcado-em="{{ $dados['marcacoes']['onedrive']['em'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.5 19H7a5 5 0 1 1 1.1-9.88A6 6 0 0 1 19.5 11a4 4 0 0 1-2 8Z"/><path d="M12 17v-6m-2.5 2.5L12 11l2.5 2.5"/></svg><span data-rotulo>Marcar no OneDrive</span></button>
                <button type="button" id="mbp-salvar"
                        class="inline-flex items-center gap-2 rounded-full bg-azul px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-90 disabled:opacity-40"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg><span data-rotulo>Salvar</span></button>
                <button type="button" id="mbp-imprimir"
                        class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-emerald-600/30 transition hover:bg-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z"/></svg>Imprimir / PDF</button>
            </div>
        </div>
    </div>

    <div class="mbp-layout">
        <div class="mbp-painel nao-imprimir">
            {{-- Capa: dados que vêm do cadastro --}}
            <section class="mbp-card">
                <h2>Capa</h2>
                <p class="sub">Preenchida com o cadastro do supermercado.</p>
                <dl class="mbp-dados">
                    @foreach ($rotulos as $campo => $rotulo)
                        <dt>{{ $rotulo }}</dt>
                        <dd>{!! $valor($campo) !!}</dd>
                    @endforeach
                    <dt>Elaborado em</dt><dd>{{ $dados['elaborado'] }}</dd>
                    <dt>Validade em</dt><dd>{{ $dados['validade'] }}</dd>
                </dl>
                @if ($faltando->isNotEmpty())
                    <p class="mbp-aviso">Faltam no cadastro: <b>{{ $faltando->implode(', ') }}</b>.
                        <a href="{{ route('supermercados.editar', $supermercado) }}">Completar cadastro</a></p>
                @else
                    <p class="mt-3 text-xs"><a class="mbp-link" href="{{ route('supermercados.editar', $supermercado) }}">Editar cadastro do supermercado</a></p>
                @endif
            </section>

            <section class="mbp-card">
                <h2>Identificação do documento</h2>
                <p class="sub">Aparece no cabeçalho de todas as páginas, com a marca d'água de {{ $dados['ano'] }}.</p>
                <div class="mbp-campos">
                    <div class="mbp-campo">
                        <label for="mbp-codigo">Código</label>
                        <input type="text" id="mbp-codigo" maxlength="20" autocomplete="off">
                    </div>
                    <div class="mbp-campo">
                        <label for="mbp-revisao">Revisão</label>
                        <input type="text" id="mbp-revisao" maxlength="10" autocomplete="off">
                    </div>
                </div>
            </section>

            {{-- Rodapé: três colunas de assinatura --}}
            <section class="mbp-card">
                <h2>Rodapé — assinaturas</h2>
                <p class="sub">Importe a imagem da assinatura e recorte só a parte que interessa.</p>
                <div class="mbp-colunas">
                    @foreach ($dados['rodape'] as $i => $coluna)
                        <div class="mbp-coluna" data-coluna="{{ $i }}">
                            <div class="mbp-coluna-topo"><span>Coluna {{ $i + 1 }}</span></div>
                            <div class="mbp-campo">
                                <label for="mbp-rodape-titulo-{{ $i }}">Título</label>
                                <input type="text" id="mbp-rodape-titulo-{{ $i }}" data-campo="titulo" maxlength="60" autocomplete="off">
                            </div>
                            <div class="mbp-campos" style="margin-top:0">
                                <div class="mbp-campo">
                                    <label for="mbp-nome-{{ $i }}">Nome</label>
                                    <input type="text" id="mbp-nome-{{ $i }}" data-campo="nome" maxlength="120" autocomplete="off">
                                </div>
                                <div class="mbp-campo">
                                    <label for="mbp-cargo-{{ $i }}">Cargo</label>
                                    <input type="text" id="mbp-cargo-{{ $i }}" data-campo="cargo" maxlength="120" autocomplete="off">
                                </div>
                            </div>
                            <div class="mbp-campo">
                                <label for="mbp-registro-{{ $i }}">CRMV / CRN <span style="font-weight:400">(opcional — em branco, não aparece)</span></label>
                                <input type="text" id="mbp-registro-{{ $i }}" data-campo="registro" maxlength="60" autocomplete="off" placeholder="Ex.: CRMV-CE 1234">
                            </div>
                            <div class="mbp-assin-previa" data-assin-previa></div>
                            <div class="mbp-botoes">
                                <button type="button" data-acao="importar">Importar assinatura</button>
                                <button type="button" data-acao="recortar">Recortar / ajustar</button>
                                <button type="button" data-acao="remover" class="perigo">Remover</button>
                                <input type="file" accept="image/png,image/jpeg,image/webp" data-arquivo hidden>
                            </div>
                            <label class="mbp-faixa">Tamanho na folha
                                <input type="range" min="20" max="90" step="2" data-campo="altura">
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="mbp-card">
                <p class="text-sm text-grafite/70">Para gerar o PDF, escolha <b>A4</b>, <b>Retrato</b>, margens <b>Nenhuma</b> e marque <b>Gráficos de segundo plano</b> na janela de impressão.</p>
            </section>
        </div>

        <div class="mbp-area">
            <div class="mbp-abas nao-imprimir">
                <div class="mbp-seg" role="group" aria-label="Modo de visualização">
                    <button type="button" data-modo="previa" aria-pressed="true">Pré-visualização</button>
                    <button type="button" data-modo="editar" aria-pressed="false">Editar texto</button>
                </div>
                <span class="mbp-info" data-info></span>
            </div>

            <div id="mbp-editor-area" class="mbp-editor-caixa nao-imprimir" hidden>
                <div class="mbp-ferramentas" role="toolbar" aria-label="Formatação do texto">
                    <button type="button" data-cmd="formatBlock" data-valor="h2" title="Tópico (entra no sumário)">Tópico</button>
                    <button type="button" data-cmd="formatBlock" data-valor="h3" title="Subtópico (entra no sumário)">Subtópico</button>
                    <button type="button" data-cmd="formatBlock" data-valor="h4" title="Item (entra no sumário)">Item</button>
                    <button type="button" data-cmd="formatBlock" data-valor="p" title="Parágrafo comum">Parágrafo</button>
                    <span class="div"></span>
                    <button type="button" data-cmd="bold" title="Negrito (Ctrl+B)"><b>N</b></button>
                    <button type="button" data-cmd="italic" title="Itálico (Ctrl+I)"><i>I</i></button>
                    <button type="button" data-cmd="underline" title="Sublinhado (Ctrl+U)"><u>S</u></button>
                    <span class="div"></span>
                    <button type="button" data-cmd="insertUnorderedList" title="Lista com traços">– Lista</button>
                    <button type="button" data-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
                    <button type="button" id="mbp-sem-recuo" title="Tira (ou devolve) o recuo de 2 cm do parágrafo ou da lista selecionada">Sem recuo</button>
                    <span class="div"></span>
                    <button type="button" data-cmd="undo" title="Desfazer (Ctrl+Z)">↶</button>
                    <button type="button" data-cmd="redo" title="Refazer (Ctrl+Y)">↷</button>
                    <span class="div"></span>
                    <button type="button" id="mbp-restaurar" title="Volta ao texto padrão do manual">Restaurar texto padrão</button>
                </div>
                <div id="mbp-editor" class="mbp-texto" contenteditable="true" spellcheck="true" aria-label="Texto do manual"></div>
            </div>

            <main id="mbp-paginas" aria-label="Páginas do manual"></main>
        </div>
    </div>

    {{-- Área fora da tela onde as páginas são montadas e medidas --}}
    <div id="mbp-medidor" aria-hidden="true"></div>

    {{-- Capa --}}
    <template id="mbp-modelo-capa">
        <section class="mbp-pagina mbp-capa">
            <div class="mbp-capa-logo">
                @if ($supermercado->logo_url)
                    <img src="{{ $supermercado->logo_url }}" alt="Logo {{ $supermercado->nome }}">
                @else
                    <div class="vazio">LOGO DO SUPERMERCADO</div>
                @endif
            </div>
            <h1 class="mbp-capa-titulo">MANUAL DE BOAS PRÁTICAS<br>{{ $capa['nome_comercial'] }}</h1>
            <div class="mbp-capa-dados">
                <p><b>RAZÃO SOCIAL:</b> {!! $valor('razao_social') !!}</p>
                <p><b>NOME COMERCIAL:</b> {!! $valor('nome_comercial') !!}</p>
                <p><b>CNPJ:</b> {!! $valor('cnpj') !!}</p>
                <p><b>ENDEREÇO:</b> {!! $valor('logradouro') !!}<span class="sep"></span><b>Nº:</b> {!! $valor('numero') !!}</p>
                <p><b>BAIRRO:</b> {!! $valor('bairro') !!}<span class="sep"></span><b>MUNICÍPIO:</b> {!! $valor('municipio') !!}<span class="sep"></span><b>UF:</b> {!! $valor('uf') !!}</p>
            </div>
            <div class="mbp-capa-datas">
                <p>Elaborado em {{ $dados['elaborado'] }}</p>
                <p>Validade em {{ $dados['validade'] }}</p>
            </div>
            <div class="mbp-accp" data-accp></div>
        </section>
    </template>

    {{-- Recorte da assinatura --}}
    <dialog id="mbp-recorte" class="mbp-dialogo nao-imprimir" aria-labelledby="mbp-recorte-titulo">
        <div class="mbp-dialogo-corpo">
            <h2 id="mbp-recorte-titulo">Ajustar assinatura</h2>
            <p class="dica">Arraste sobre a imagem para marcar a área da assinatura. Sem marcação, a imagem inteira é usada.</p>
            <div class="mbp-tela-recorte"><canvas></canvas></div>
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <button type="button" class="mbp-btn" data-girar="-90" title="Girar para a esquerda">↺ Girar</button>
                <button type="button" class="mbp-btn" data-girar="90" title="Girar para a direita">↻ Girar</button>
                <button type="button" class="mbp-btn" data-limpar-selecao>Usar imagem inteira</button>
                <label class="inline-flex items-center gap-2 text-xs font-semibold"><input type="checkbox" data-fundo> Remover fundo branco</label>
                <label class="mbp-faixa" style="min-width:180px">Intensidade <input type="range" min="150" max="250" value="215" data-limiar disabled></label>
            </div>
        </div>
        <div class="mbp-dialogo-acoes">
            <button type="button" class="mbp-btn" data-fechar>Cancelar</button>
            <button type="button" class="mbp-btn primario" data-aplicar>Aplicar</button>
        </div>
    </dialog>

    <script>
        function alternarTema() {
            var escuro = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('audix-tema', escuro ? 'escuro' : 'claro'); } catch (e) {}
        }
    </script>
</body>
</html>
