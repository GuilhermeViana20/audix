// Manual de boas práticas: texto editável, rodapé de assinaturas (com recorte da imagem) e
// paginação em folhas A4 (capa, sumário automático, texto e página de revisão) para imprimir/gerar PDF.

const BLOCOS = new Set(['P', 'H2', 'H3', 'H4', 'UL', 'OL']);
const TITULOS = new Set(['H2', 'H3', 'H4']);
const PERMITIDAS = new Set(['P', 'H2', 'H3', 'H4', 'UL', 'OL', 'LI', 'B', 'STRONG', 'I', 'EM', 'U', 'BR']);
const RECUAVEIS = new Set(['P', 'UL', 'OL']);
const LARGURA_FOLHA = 794;
const ACCP = '<b>ACCP Alimentos &amp; Tecnologia</b><br>Av. Humberto Monte, 2929, Sl. 501, Torre Sul - Pici - Fortaleza-CE,<br>operacional@accpconsultoria.com.br';

const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const temConteudo = (el) => el.textContent.trim() !== '';

/* ------------------------------------------------------------------ */
/* Limpeza do HTML do editor: só blocos simples, sem atributos         */
/* ------------------------------------------------------------------ */

function limparFilhos(el) {
    for (const no of [...el.childNodes]) {
        if (no.nodeType === Node.TEXT_NODE) continue;
        if (no.nodeType !== Node.ELEMENT_NODE) { no.remove(); continue; }
        if (no.tagName === 'SCRIPT' || no.tagName === 'STYLE') { no.remove(); continue; }
        limparFilhos(no);
        if (no.tagName === 'DIV') {
            // Linhas criadas pelo navegador como <div> viram parágrafos
            if ([...no.children].some((c) => BLOCOS.has(c.tagName))) no.replaceWith(...no.childNodes);
            else { const p = document.createElement('p'); p.append(...no.childNodes); no.replaceWith(p); }
            continue;
        }
        if (!PERMITIDAS.has(no.tagName)) { no.replaceWith(...no.childNodes); continue; }
        // O único atributo aceito é a marcação "sem recuo" em parágrafos e listas
        const semRecuo = RECUAVEIS.has(no.tagName) && no.classList.contains('sem-recuo');
        for (const atributo of [...no.attributes]) no.removeAttribute(atributo.name);
        if (semRecuo) no.className = 'sem-recuo';
    }
}

/**
 * Numeração dos títulos: tópico principal com ponto ("1 Objetivo" → "1. Objetivo") e
 * subníveis sem ponto no fim ("5.1. Programas" / "5.2.Higiene" → "5.1 Programas" / "5.2 Higiene").
 */
export function numeracaoTitulo(titulo) {
    const caminho = document.createTreeWalker(titulo, NodeFilter.SHOW_TEXT);
    let texto = caminho.nextNode();
    while (texto && !texto.textContent.trim()) texto = caminho.nextNode();
    if (!texto) return;
    texto.textContent = texto.textContent.replace(/^\s*(\d+(?:\.\d+)*)\.?\s*(?=\D)/, (_, numero) => (numero.includes('.') ? `${numero} ` : `${numero}. `));
}

export function normalizarHtml(html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    limparFilhos(tmp);

    // Texto solto no primeiro nível vai para dentro de parágrafos
    const saida = document.createElement('div');
    let paragrafo = null;
    for (const no of [...tmp.childNodes]) {
        if (no.nodeType === Node.ELEMENT_NODE && BLOCOS.has(no.tagName)) { paragrafo = null; saida.appendChild(no); continue; }
        if (no.nodeType === Node.ELEMENT_NODE && no.tagName === 'BR') { paragrafo = null; continue; }
        if (!paragrafo && no.nodeType === Node.TEXT_NODE && !no.textContent.trim()) continue;
        if (!paragrafo) { paragrafo = document.createElement('p'); saida.appendChild(paragrafo); }
        paragrafo.appendChild(no);
    }
    saida.querySelectorAll('p, h2, h3, h4, li').forEach((el) => { if (!temConteudo(el)) el.remove(); });
    saida.querySelectorAll('h2, h3, h4').forEach(numeracaoTitulo);
    saida.querySelectorAll('ul, ol').forEach((lista) => { if (!lista.querySelector('li')) lista.remove(); });

    return saida.innerHTML;
}

/* ------------------------------------------------------------------ */
/* Paginação                                                          */
/* ------------------------------------------------------------------ */

/** Função que diz se o conteúdo do corpo ainda cabe na folha. */
function medidorDe(corpo) {
    const limite = corpo.getBoundingClientRect().bottom + 0.5;
    return () => {
        const ultimo = corpo.lastElementChild;
        return !ultimo || ultimo.getBoundingClientRect().bottom <= limite;
    };
}

/**
 * Move para `destino` o máximo de conteúdo de `origem` que couber, dividindo textos por palavras
 * e elementos (itens de lista, negrito…) pelo meio. Retorna true se moveu tudo.
 */
function preencher(destino, origem, cabe) {
    while (origem.firstChild) {
        const no = origem.firstChild;
        destino.appendChild(no);
        if (cabe()) continue;
        origem.insertBefore(no, origem.firstChild);

        if (no.nodeType === Node.TEXT_NODE) {
            const partes = no.textContent.split(/(?<=\s)/);
            const texto = document.createTextNode('');
            destino.appendChild(texto);
            let min = 0;
            let max = partes.length - 1;
            while (min < max) {
                const meio = Math.ceil((min + max) / 2);
                texto.textContent = partes.slice(0, meio).join('');
                if (cabe()) min = meio; else max = meio - 1;
            }
            if (min === 0) texto.remove();
            else {
                texto.textContent = partes.slice(0, min).join('');
                no.textContent = partes.slice(min).join('');
            }
        } else if (no.nodeType === Node.ELEMENT_NODE && no.firstChild) {
            const copia = no.cloneNode(false);
            destino.appendChild(copia);
            preencher(copia, no, cabe);
            if (temConteudo(copia)) no.classList.add('continua');
            else copia.remove();
        }
        return false;
    }
    return true;
}

/** Distribui os blocos pelas folhas. Títulos e blocos marcados com data-inteiro não são divididos. */
function paginar(blocos, novaFolha) {
    let folha = novaFolha();
    let cabe = medidorDe(folha.corpo);
    const folhas = [folha];
    const proxima = () => {
        folha = novaFolha();
        folhas.push(folha);
        cabe = medidorDe(folha.corpo);
    };

    let i = 0;
    while (i < blocos.length) {
        const bloco = blocos[i];
        const corpo = folha.corpo;
        const vazio = !corpo.firstElementChild;

        if (TITULOS.has(bloco.tagName) || bloco.hasAttribute('data-inteiro')) {
            corpo.appendChild(bloco);
            if (cabe() || vazio) { i++; continue; }
            bloco.remove();
            proxima();
            continue;
        }

        const parte = bloco.cloneNode(false);
        corpo.appendChild(parte);
        if (preencher(parte, bloco, cabe)) { i++; continue; }

        if (!temConteudo(parte)) {
            parte.remove();
            if (vazio) { corpo.appendChild(bloco); i++; continue; } // não cabe nem numa folha vazia
            // Título não fica sozinho no fim da folha: desce junto com o texto
            const ultimo = corpo.lastElementChild;
            const levarTitulo = ultimo && TITULOS.has(ultimo.tagName) && corpo.childElementCount > 1;
            proxima();
            if (levarTitulo) folha.corpo.appendChild(ultimo);
            continue;
        }

        bloco.classList.add('continua');
        proxima();
    }
    return folhas;
}

/* ------------------------------------------------------------------ */
/* Tela                                                               */
/* ------------------------------------------------------------------ */

document.addEventListener('DOMContentLoaded', () => {
    const dados = window.AUDIX_MANUAL;
    if (!dados) return;

    const estado = {
        codigo: dados.codigo,
        revisao: dados.revisao,
        conteudo: dados.conteudo,
        rodape: dados.rodape.map((coluna) => ({ ...coluna })),
        modo: 'previa',
        sujo: false,
    };

    const $ = (seletor, raiz = document) => raiz.querySelector(seletor);
    const previa = $('#mbp-paginas');
    const medidor = $('#mbp-medidor');
    const editorArea = $('#mbp-editor-area');
    const editor = $('#mbp-editor');
    const info = $('[data-info]');
    const status = $('[data-status]');
    const botaoSalvar = $('#mbp-salvar');

    /* ---------- Estado "não salvo" ---------- */

    const marcarSujo = () => {
        estado.sujo = true;
        status.textContent = 'Alterações não salvas';
        status.classList.remove('hidden', 'text-emerald-600');
        status.classList.add('text-amber-600');
    };
    window.addEventListener('beforeunload', (evento) => {
        if (!estado.sujo) return;
        evento.preventDefault();
        evento.returnValue = '';
    });

    /* ---------- Montagem das folhas ---------- */

    const rodapeHtml = () => `
        <div class="mbp-rodape">
            <table class="mbp-assinaturas"><tr>${estado.rodape.map((c) => `
                <td>
                    <div class="tit">${esc(c.titulo)}</div>
                    <div class="assin" style="height:${Number(c.altura) || 40}px">${c.assinatura ? `<img src="${esc(c.assinatura)}" alt="">` : ''}</div>
                    <div class="nome">${esc(c.nome)}</div>
                    <div class="cargo">${esc(c.cargo)}</div>
                    ${c.registro?.trim() ? `<div class="registro">${esc(c.registro.trim())}</div>` : ''}
                </td>`).join('')}
            </tr></table>
            <div class="mbp-accp">${ACCP}</div>
        </div>`;

    const cabecalhoHtml = () => `
        <table class="mbp-cab">
            <tr>
                <td class="logo" rowspan="3">${dados.logoUrl ? `<img src="${esc(dados.logoUrl)}" alt="">` : ''}</td>
                <td class="titulo" rowspan="3">MANUAL DE BOAS PRÁTICAS</td>
                <td class="info">Cód. ${esc(estado.codigo)}</td>
            </tr>
            <tr><td class="info">Rev. ${esc(estado.revisao)}</td></tr>
            <tr><td class="info">Pág. <span data-pag></span> de <span data-total></span></td></tr>
        </table>`;

    const novaFolha = (classeCorpo = 'mbp-texto') => {
        const pagina = document.createElement('section');
        pagina.className = 'mbp-pagina';
        pagina.innerHTML = `<div class="mbp-marca" aria-hidden="true"><span>${esc(dados.ano)}</span></div>
            ${cabecalhoHtml()}<div class="mbp-corpo ${classeCorpo}"></div>${rodapeHtml()}`;
        medidor.appendChild(pagina);
        return { pagina, corpo: pagina.querySelector('.mbp-corpo') };
    };

    let ultimaRenderizacao = 0;
    const renderizar = async () => {
        const id = ++ultimaRenderizacao;
        await document.fonts?.ready;
        if (id !== ultimaRenderizacao) return;
        medidor.replaceChildren();

        // Texto (títulos com a numeração padronizada e um id para o sumário apontar)
        const fonte = document.createElement('div');
        fonte.innerHTML = estado.conteudo;
        fonte.querySelectorAll('h2, h3, h4').forEach((titulo, n) => {
            numeracaoTitulo(titulo);
            titulo.id = `secao-${n + 1}`;
        });
        const folhasTexto = paginar([...fonte.children], () => novaFolha());

        // Sumário: títulos do texto com a folha em que cada um começa
        const itens = [];
        folhasTexto.forEach((folha, indice) => {
            folha.corpo.querySelectorAll('h2, h3, h4').forEach((titulo) => {
                itens.push({ nivel: titulo.tagName.toLowerCase(), texto: titulo.textContent.trim(), alvo: titulo.id, indice });
            });
        });
        const blocosSumario = [Object.assign(document.createElement('h1'), { className: 'mbp-sum-titulo', textContent: 'Sumário' })];
        blocosSumario[0].setAttribute('data-inteiro', '');
        for (const item of itens) {
            const linha = document.createElement('a');
            linha.className = `mbp-sum ${item.nivel}`;
            linha.href = `#${item.alvo}`;
            linha.setAttribute('data-inteiro', '');
            linha.innerHTML = `<span>${esc(item.texto)}</span><span class="pontos"></span><span data-num>00</span>`;
            blocosSumario.push(linha);
        }
        const folhasSumario = paginar(blocosSumario, () => novaFolha(''));
        const inicioTexto = 1 + folhasSumario.length; // capa + sumário
        const numeros = [...folhasSumario.flatMap((f) => [...f.corpo.querySelectorAll('[data-num]')])];
        numeros.forEach((el, n) => { el.textContent = inicioTexto + itens[n].indice + 1; });

        // Revisão
        const revisao = novaFolha('');
        revisao.corpo.innerHTML = '<p class="mbp-revisao">Revisão:</p>' + '<div class="mbp-linha"></div>'.repeat(30);

        // Capa
        const capa = $('#mbp-modelo-capa').content.firstElementChild.cloneNode(true);
        capa.querySelector('[data-accp]').innerHTML = ACCP;

        const ordem = [capa, ...folhasSumario.map((f) => f.pagina), ...folhasTexto.map((f) => f.pagina), revisao.pagina];
        ordem.forEach((pagina, n) => {
            pagina.querySelectorAll('[data-pag]').forEach((el) => { el.textContent = n + 1; });
            pagina.querySelectorAll('[data-total]').forEach((el) => { el.textContent = ordem.length; });
        });

        // Espera logo e assinaturas decodificarem: sem isso, imprimir logo após montar sai sem as imagens
        const imagens = ordem.flatMap((pagina) => [...pagina.querySelectorAll('img')]);
        await Promise.all(imagens.map((img) => img.decode().catch(() => {})));
        if (id !== ultimaRenderizacao) return;

        previa.replaceChildren(...ordem);
        medidor.replaceChildren();
        info.textContent = `${ordem.length} páginas · A4 retrato`;
        ajustarZoom();
    };

    // Na tela, o sumário rola até o título sem mexer no endereço da página (no PDF, vira link interno)
    previa.addEventListener('click', (evento) => {
        const link = evento.target.closest('a.mbp-sum');
        if (!link) return;
        evento.preventDefault();
        document.getElementById(link.getAttribute('href').slice(1))?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    let agendamento = null;
    const agendarRenderizacao = () => {
        clearTimeout(agendamento);
        agendamento = setTimeout(() => { if (estado.modo === 'previa') renderizar(); }, 300);
    };

    // A prévia acompanha a largura da coluna (a folha mede 794 px)
    let larguraAnterior = 0;
    const ajustarZoom = () => {
        if (window.matchMedia('print').matches) return;
        const largura = previa.clientWidth;
        if (!largura || largura === larguraAnterior) return;
        larguraAnterior = largura;
        previa.style.setProperty('--mbp-zoom', Math.min(1.25, largura / LARGURA_FOLHA));
    };
    new ResizeObserver(ajustarZoom).observe(previa);

    /* ---------- Modo: prévia x edição do texto ---------- */

    const trocarModo = async (modo) => {
        if (modo === estado.modo) return;
        document.querySelectorAll('[data-modo]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.modo === modo)));
        if (modo === 'editar') {
            editor.innerHTML = estado.conteudo;
            estado.modo = 'editar';
            previa.hidden = true;
            editorArea.hidden = false;
            info.textContent = 'Títulos de tópico, subtópico e item entram no sumário';
            editor.focus();
            return;
        }
        estado.conteudo = normalizarHtml(editor.innerHTML);
        estado.modo = 'previa';
        editorArea.hidden = true;
        previa.hidden = false;
        larguraAnterior = 0;
        await renderizar();
    };
    document.querySelectorAll('[data-modo]').forEach((b) => b.addEventListener('click', () => trocarModo(b.dataset.modo)));

    /* ---------- Editor de texto ---------- */

    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* navegador sem suporte */ }
    editor.addEventListener('input', marcarSujo);
    // Colar sempre como texto simples (sem fontes e cores de outros programas)
    editor.addEventListener('paste', (evento) => {
        evento.preventDefault();
        const texto = evento.clipboardData?.getData('text/plain') ?? '';
        document.execCommand('insertText', false, texto);
    });
    document.querySelectorAll('[data-cmd]').forEach((botao) => {
        botao.addEventListener('mousedown', (evento) => evento.preventDefault()); // mantém a seleção no texto
        botao.addEventListener('click', () => {
            editor.focus();
            const valor = botao.dataset.valor ? `<${botao.dataset.valor}>` : null;
            document.execCommand(botao.dataset.cmd, false, valor);
            marcarSujo();
        });
    });
    // Liga/desliga o recuo de 2 cm dos parágrafos e listas tocados pela seleção
    const botaoSemRecuo = $('#mbp-sem-recuo');
    botaoSemRecuo.addEventListener('mousedown', (evento) => evento.preventDefault());
    botaoSemRecuo.addEventListener('click', () => {
        const selecao = window.getSelection();
        if (!selecao.rangeCount || !editor.contains(selecao.anchorNode)) return;
        const intervalo = selecao.getRangeAt(0);
        const blocos = [...editor.children].filter((b) => RECUAVEIS.has(b.tagName) && intervalo.intersectsNode(b));
        if (!blocos.length) return;
        const tirar = !blocos.every((b) => b.classList.contains('sem-recuo'));
        blocos.forEach((b) => b.classList.toggle('sem-recuo', tirar));
        marcarSujo();
    });

    $('#mbp-restaurar').addEventListener('click', () => {
        if (!confirm('Substituir o texto atual pelo texto padrão do manual?')) return;
        estado.conteudo = dados.conteudoPadrao;
        editor.innerHTML = estado.conteudo;
        marcarSujo();
    });

    /* ---------- Código e revisão ---------- */

    for (const campo of ['codigo', 'revisao']) {
        const input = $(`#mbp-${campo}`);
        input.value = estado[campo];
        input.addEventListener('input', () => {
            estado[campo] = input.value;
            marcarSujo();
            agendarRenderizacao();
        });
    }

    /* ---------- Rodapé ---------- */

    const colunas = [...document.querySelectorAll('[data-coluna]')];
    const atualizarAssinatura = (i) => {
        const caixa = colunas[i];
        const assinatura = estado.rodape[i].assinatura;
        $('[data-assin-previa]', caixa).innerHTML = assinatura ? `<img src="${esc(assinatura)}" alt="Assinatura">` : '<span>Sem assinatura</span>';
        $('[data-acao="recortar"]', caixa).disabled = !assinatura;
        $('[data-acao="remover"]', caixa).disabled = !assinatura;
    };

    colunas.forEach((caixa, i) => {
        caixa.querySelectorAll('[data-campo]').forEach((input) => {
            const campo = input.dataset.campo;
            input.value = estado.rodape[i][campo] ?? '';
            input.addEventListener('input', () => {
                estado.rodape[i][campo] = campo === 'altura' ? Number(input.value) : input.value;
                marcarSujo();
                agendarRenderizacao();
            });
        });

        const arquivo = $('[data-arquivo]', caixa);
        $('[data-acao="importar"]', caixa).addEventListener('click', () => arquivo.click());
        arquivo.addEventListener('change', () => {
            const escolhido = arquivo.files?.[0];
            arquivo.value = '';
            if (!escolhido) return;
            if (!escolhido.type.startsWith('image/')) { window.toast?.('Escolha uma imagem PNG ou JPG.', 'erro'); return; }
            const leitor = new FileReader();
            leitor.onload = () => abrirRecorte(i, leitor.result);
            leitor.readAsDataURL(escolhido);
        });
        $('[data-acao="recortar"]', caixa).addEventListener('click', () => {
            if (estado.rodape[i].assinatura) abrirRecorte(i, estado.rodape[i].assinatura);
        });
        $('[data-acao="remover"]', caixa).addEventListener('click', () => {
            estado.rodape[i].assinatura = null;
            atualizarAssinatura(i);
            marcarSujo();
            agendarRenderizacao();
        });
        atualizarAssinatura(i);
    });

    /* ---------- Recorte da assinatura ---------- */

    const dialogo = $('#mbp-recorte');
    const tela = $('canvas', dialogo);
    const checkFundo = $('[data-fundo]', dialogo);
    const faixaLimiar = $('[data-limiar]', dialogo);
    let recorte = null;

    const abrirRecorte = (coluna, src) => {
        const imagem = new Image();
        imagem.onload = () => {
            recorte = { coluna, imagem, giro: 0, fundo: false, limiar: Number(faixaLimiar.value), selecao: null };
            checkFundo.checked = false;
            faixaLimiar.disabled = true;
            dialogo.showModal();
            prepararBase();
        };
        imagem.onerror = () => window.toast?.('Não consegui abrir essa imagem.', 'erro');
        imagem.src = src;
    };

    // Imagem já girada (e reduzida, se for muito grande)
    const prepararBase = () => {
        const { imagem, giro } = recorte;
        const fator = Math.min(1, 1600 / Math.max(imagem.naturalWidth, imagem.naturalHeight));
        const w = Math.max(1, Math.round(imagem.naturalWidth * fator));
        const h = Math.max(1, Math.round(imagem.naturalHeight * fator));
        const deitada = giro % 180 !== 0;
        const base = document.createElement('canvas');
        base.width = deitada ? h : w;
        base.height = deitada ? w : h;
        const ctx = base.getContext('2d');
        ctx.translate(base.width / 2, base.height / 2);
        ctx.rotate((giro * Math.PI) / 180);
        ctx.drawImage(imagem, -w / 2, -h / 2, w, h);
        recorte.base = base;
        recorte.selecao = null;
        processar();
    };

    // Remove o fundo claro (tudo acima do limiar de brilho fica transparente)
    const processar = () => {
        const { base } = recorte;
        const saida = document.createElement('canvas');
        saida.width = base.width;
        saida.height = base.height;
        const ctx = saida.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(base, 0, 0);
        if (recorte.fundo) {
            const imagem = ctx.getImageData(0, 0, saida.width, saida.height);
            const px = imagem.data;
            for (let p = 0; p < px.length; p += 4) {
                if (0.299 * px[p] + 0.587 * px[p + 1] + 0.114 * px[p + 2] >= recorte.limiar) px[p + 3] = 0;
            }
            ctx.putImageData(imagem, 0, 0);
        }
        recorte.processada = saida;
        desenhar();
    };

    const normalizar = (s) => ({ x: Math.min(s.x0, s.x1), y: Math.min(s.y0, s.y1), w: Math.abs(s.x1 - s.x0), h: Math.abs(s.y1 - s.y0) });

    const desenhar = () => {
        const { processada } = recorte;
        const larguraMax = Math.max(200, (tela.parentElement.clientWidth || 660) - 22);
        const escala = Math.min(larguraMax / processada.width, 380 / processada.height, 2);
        tela.width = Math.max(1, Math.round(processada.width * escala));
        tela.height = Math.max(1, Math.round(processada.height * escala));
        recorte.escala = escala;
        const ctx = tela.getContext('2d');
        ctx.clearRect(0, 0, tela.width, tela.height);
        ctx.drawImage(processada, 0, 0, tela.width, tela.height);
        if (recorte.selecao) {
            const s = normalizar(recorte.selecao);
            ctx.save();
            ctx.fillStyle = 'rgba(15, 23, 42, .45)';
            ctx.beginPath();
            ctx.rect(0, 0, tela.width, tela.height);
            ctx.rect(s.x, s.y, s.w, s.h);
            ctx.fill('evenodd');
            ctx.strokeStyle = '#4063ff';
            ctx.lineWidth = 2;
            ctx.setLineDash([6, 4]);
            ctx.strokeRect(s.x, s.y, s.w, s.h);
            ctx.restore();
        }
    };

    const ponto = (evento) => {
        const r = tela.getBoundingClientRect();
        const x = ((evento.clientX - r.left) * tela.width) / r.width;
        const y = ((evento.clientY - r.top) * tela.height) / r.height;
        return { x: Math.max(0, Math.min(tela.width, x)), y: Math.max(0, Math.min(tela.height, y)) };
    };
    let arrastando = false;
    tela.addEventListener('pointerdown', (evento) => {
        if (!recorte) return;
        arrastando = true;
        try { tela.setPointerCapture(evento.pointerId); } catch (e) { /* ponteiro já liberado */ }
        const { x, y } = ponto(evento);
        recorte.selecao = { x0: x, y0: y, x1: x, y1: y };
        desenhar();
    });
    tela.addEventListener('pointermove', (evento) => {
        if (!arrastando) return;
        const { x, y } = ponto(evento);
        Object.assign(recorte.selecao, { x1: x, y1: y });
        desenhar();
    });
    tela.addEventListener('pointerup', () => { arrastando = false; });

    dialogo.querySelectorAll('[data-girar]').forEach((b) => b.addEventListener('click', () => {
        if (!recorte) return;
        recorte.giro = (recorte.giro + Number(b.dataset.girar) + 360) % 360;
        prepararBase();
    }));
    $('[data-limpar-selecao]', dialogo).addEventListener('click', () => {
        if (!recorte) return;
        recorte.selecao = null;
        desenhar();
    });
    checkFundo.addEventListener('change', () => {
        faixaLimiar.disabled = !checkFundo.checked;
        if (!recorte) return;
        recorte.fundo = checkFundo.checked;
        processar();
    });
    let quadro = null;
    faixaLimiar.addEventListener('input', () => {
        if (!recorte) return;
        recorte.limiar = Number(faixaLimiar.value);
        cancelAnimationFrame(quadro);
        quadro = requestAnimationFrame(() => { if (recorte) processar(); });
    });
    $('[data-fechar]', dialogo).addEventListener('click', () => dialogo.close());
    dialogo.addEventListener('close', () => { recorte = null; });

    $('[data-aplicar]', dialogo).addEventListener('click', () => {
        if (!recorte) return;
        const { processada, escala, coluna } = recorte;
        let s = recorte.selecao ? normalizar(recorte.selecao) : null;
        if (!s || s.w < 6 || s.h < 6) s = { x: 0, y: 0, w: tela.width, h: tela.height };
        const sx = s.x / escala;
        const sy = s.y / escala;
        const sw = s.w / escala;
        const sh = s.h / escala;
        // Tamanho suficiente para a impressão, sem pesar no salvamento
        const fator = Math.min(1, 700 / sw, 260 / sh);
        const saida = document.createElement('canvas');
        saida.width = Math.max(1, Math.round(sw * fator));
        saida.height = Math.max(1, Math.round(sh * fator));
        saida.getContext('2d').drawImage(processada, sx, sy, sw, sh, 0, 0, saida.width, saida.height);

        estado.rodape[coluna].assinatura = saida.toDataURL('image/png');
        atualizarAssinatura(coluna);
        marcarSujo();
        agendarRenderizacao();
        dialogo.close();
    });

    /* ---------- Salvar ---------- */

    const salvar = async () => {
        if (botaoSalvar.disabled) return;
        if (estado.modo === 'editar') estado.conteudo = normalizarHtml(editor.innerHTML);
        if (!estado.conteudo.trim()) { window.toast?.('O texto do manual está vazio.', 'erro'); return; }

        const rotulo = $('[data-rotulo]', botaoSalvar);
        botaoSalvar.disabled = true;
        rotulo.textContent = 'Salvando…';
        try {
            const resposta = await fetch(dados.urlSalvar, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    codigo: estado.codigo,
                    revisao: estado.revisao,
                    conteudo: estado.conteudo,
                    rodape: estado.rodape,
                }),
            });
            const retorno = await resposta.json().catch(() => ({}));
            if (!resposta.ok) {
                if (resposta.status === 401 || resposta.status === 419) throw new Error('Sua sessão expirou. Recarregue a página e entre novamente.');
                if (resposta.status === 413) throw new Error('As imagens das assinaturas ficaram grandes demais. Recorte áreas menores.');
                const primeiroErro = retorno.errors ? Object.values(retorno.errors)[0]?.[0] : null;
                throw new Error(primeiroErro || retorno.message || 'Não foi possível salvar. Tente novamente.');
            }
            estado.sujo = false;
            status.textContent = `Salvo em ${retorno.atualizado_em}`;
            status.classList.remove('hidden', 'text-amber-600');
            status.classList.add('text-emerald-600');
            window.toast?.('Manual salvo.', 'sucesso');
        } catch (erro) {
            window.toast?.(erro.message, 'erro');
        } finally {
            botaoSalvar.disabled = false;
            rotulo.textContent = 'Salvar';
        }
    };
    botaoSalvar.addEventListener('click', salvar);
    document.addEventListener('keydown', (evento) => {
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 's') {
            evento.preventDefault();
            salvar();
        }
    });

    /* ---------- Imprimir ---------- */

    $('#mbp-imprimir').addEventListener('click', async () => {
        if (estado.modo === 'editar') await trocarModo('previa');
        else { clearTimeout(agendamento); await renderizar(); }
        window.print();
    });
    window.addEventListener('afterprint', () => { larguraAnterior = 0; ajustarZoom(); });

    renderizar();
});
