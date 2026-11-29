import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        resultadosUrl: String,
        detalheUrl: String,
    };

    connect() {
        this.fechar = this.fechar.bind(this);
        this.aoClicar = this.aoClicar.bind(this);
        this.aoFecharDialogo = this.aoFecharDialogo.bind(this);
        this.dialogo = document.getElementById('detalhe');
        this.botaoFechar = document.getElementById('fechar-detalhe');
        this.element.addEventListener('click', this.aoClicar);
        this.botaoFechar?.addEventListener('click', this.fechar);
        this.dialogo?.addEventListener('close', this.aoFecharDialogo);
        this.pedidoLista = 0;
        this.pedidoDetalhe = 0;
    }

    disconnect() {
        this.element.removeEventListener('click', this.aoClicar);
        this.botaoFechar?.removeEventListener('click', this.fechar);
        this.dialogo?.removeEventListener('close', this.aoFecharDialogo);
    }

    async buscar(event) {
        event.preventDefault();
        const termo = document.getElementById('termo').value.trim();
        const situacao = document.getElementById('situacao').value;
        const params = new URLSearchParams({ termo, situacao });
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async limpar(event) {
        event.preventDefault();
        document.getElementById('termo').value = '';
        document.getElementById('situacao').value = 'todas';
        const params = new URLSearchParams({ termo: '', situacao: 'todas' });
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async carregarLista(url, params) {
        const pedido = ++this.pedidoLista;
        const erro = document.getElementById('erro-busca');
        const carregando = document.getElementById('carregando');
        erro.classList.add('d-none');
        carregando.textContent = 'Carregando processos.';
        document.getElementById('resultados')?.setAttribute('aria-busy', 'true');

        try {
            const resposta = await fetch(url, { headers: { Accept: 'text/html' } });
            if (!resposta.ok) {
                throw new Error('falha');
            }
            const html = await resposta.text();
            if (pedido !== this.pedidoLista) {
                return;
            }
            document.getElementById('resultados').outerHTML = html;
            const consulta = params.get('termo') === '' && params.get('situacao') === 'todas'
                ? window.location.pathname
                : `${window.location.pathname}?${params.toString()}`;
            history.replaceState(null, '', consulta);
        } catch (e) {
            if (pedido === this.pedidoLista) {
                erro.classList.remove('d-none');
            }
        } finally {
            if (pedido === this.pedidoLista) {
                carregando.textContent = '';
                document.getElementById('resultados')?.removeAttribute('aria-busy');
            }
        }
    }

    aoClicar(event) {
        const botao = event.target.closest('[data-detalhe-id]');
        if (!botao) {
            return;
        }
        this.abrir(botao.dataset.detalheId, botao);
    }

    async abrir(id, botao) {
        const pedido = ++this.pedidoDetalhe;
        this.ultimoFoco = botao;
        const conteudo = document.getElementById('detalhe-conteudo');
        const carregando = document.getElementById('detalhe-carregando');
        const erro = document.getElementById('detalhe-erro');
        conteudo.replaceChildren();
        erro.classList.add('d-none');
        carregando.classList.remove('d-none');
        this.dialogo.showModal();

        try {
            const resposta = await fetch(`${this.detalheUrlValue}/${id}`, { headers: { Accept: 'text/html' } });
            if (!resposta.ok) {
                throw new Error('falha');
            }
            const html = await resposta.text();
            if (pedido !== this.pedidoDetalhe) {
                return;
            }
            conteudo.innerHTML = html;
            carregando.classList.add('d-none');
            const titulo = conteudo.querySelector('h2');
            if (titulo) {
                titulo.tabIndex = -1;
                titulo.focus();
            }
        } catch (e) {
            if (pedido === this.pedidoDetalhe) {
                carregando.classList.add('d-none');
                erro.classList.remove('d-none');
            }
        }
    }

    fechar() {
        this.dialogo.close();
    }

    aoFecharDialogo() {
        document.getElementById('detalhe-conteudo').replaceChildren();
        document.getElementById('detalhe-erro').classList.add('d-none');
        document.getElementById('detalhe-carregando').classList.add('d-none');
        this.ultimoFoco?.focus();
    }
}