// Botões "Marcar como atualizado" e "Marcar no OneDrive" das páginas de pragas e do manual ([data-marcacao]).
// data-marcacao: atualizado | onedrive; data-url: rota PUT que recebe { marcado: true|false };
// data-marcado-em: data já marcada (ou vazio). Higiene e temperatura têm os mesmos botões dentro do App.vue.
const TEXTOS = {
    atualizado: {
        marcar: 'Marcar como atualizado',
        marcado: (data) => `Atualizado em ${data}`,
        dica: 'Destaca este supermercado em verde na lista',
        desmarcar: 'Desmarcar como atualizado?',
        ok: 'Marcado como atualizado.',
    },
    onedrive: {
        marcar: 'Marcar no OneDrive',
        marcado: (data) => `No OneDrive em ${data}`,
        dica: 'Mostra a etiqueta azul "OneDrive" na lista de supermercados',
        desmarcar: 'Desmarcar como enviado ao OneDrive?',
        ok: 'Marcado como enviado ao OneDrive.',
    },
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-marcacao]').forEach((botao) => {
        const textos = TEXTOS[botao.dataset.marcacao];
        const rotulo = botao.querySelector('[data-rotulo]');
        let data = botao.dataset.marcadoEm || null;

        const pintar = () => {
            botao.classList.toggle('esta-marcado', !!data);
            botao.setAttribute('aria-pressed', String(!!data));
            rotulo.textContent = data ? textos.marcado(data) : textos.marcar;
            botao.title = data ? 'Clique para desmarcar' : textos.dica;
        };
        pintar();

        botao.addEventListener('click', async () => {
            const marcar = !data;
            if (!marcar && !window.confirm(textos.desmarcar)) return;
            botao.disabled = true;
            try {
                const resposta = await fetch(botao.dataset.url, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ marcado: marcar }),
                });
                const retorno = await resposta.json().catch(() => ({}));
                if (!resposta.ok) {
                    throw new Error(resposta.status === 401 || resposta.status === 419
                        ? 'Sua sessão expirou. Recarregue a página e entre novamente.'
                        : retorno.message || 'Não foi possível salvar. Tente novamente.');
                }
                data = retorno.marcado_em;
                pintar();
                window.toast?.(marcar ? textos.ok : 'Marcação removida.', 'sucesso');
            } catch (erro) {
                window.toast?.(erro.message, 'erro');
            } finally {
                botao.disabled = false;
            }
        });
    });
});
