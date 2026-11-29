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
        this.aoTecla = this.aoTecla.bind(this);
        this.dialogo = document.getElementById('detalhe');
        this.botaoFechar = document.getElementById('fechar-detalhe');
        this.menu = document.getElementById('menu-lateral');
        this.menuFundo = this.element.querySelector('.menu-fundo');
        this.menuAbrir = this.element.querySelector('.menu-abrir');
        this.usuarioMenu = this.element.querySelector('.usuario-menu');
        this.usuarioPainel = document.getElementById('menu-usuario');
        this.usuarioAbrir = this.element.querySelector('.usuario-abrir');
        this.element.addEventListener('click', this.aoClicar);
        this.botaoFechar?.addEventListener('click', this.fechar);
        this.dialogo?.addEventListener('close', this.aoFecharDialogo);
        document.addEventListener('keydown', this.aoTecla);
        this.pedidoLista = 0;
        this.pedidoDetalhe = 0;
        this.marcarEstrelas();
        this.aplicarFavoritos();
    }

    disconnect() {
        this.element.removeEventListener('click', this.aoClicar);
        this.botaoFechar?.removeEventListener('click', this.fechar);
        this.dialogo?.removeEventListener('close', this.aoFecharDialogo);
        document.removeEventListener('keydown', this.aoTecla);
    }

    parametros(pagina = '1') {
        const params = new URLSearchParams({
            numero: document.getElementById('numero').value.trim(),
            parte: document.getElementById('parte').value.trim(),
            situacao: document.getElementById('situacao').value,
            ordenar: document.getElementById('ordenar')?.value || 'ultima',
            pagina: String(pagina),
        });

        if (new URLSearchParams(window.location.search).get('favoritos') === '1') {
            params.set('favoritos', '1');
        }

        return params;
    }

    async buscar(event) {
        event.preventDefault();
        const params = this.parametros('1');
        params.delete('favoritos');
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async limpar(event) {
        event.preventDefault();
        document.getElementById('numero').value = '';
        document.getElementById('parte').value = '';
        document.getElementById('situacao').value = 'todas';
        const ordenar = document.getElementById('ordenar');
        if (ordenar) {
            ordenar.value = 'ultima';
        }
        const params = this.parametros('1');
        params.delete('favoritos');
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async ordenar(event) {
        const params = this.parametros('1');
        params.set('ordenar', event.target.value);
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async paginar(event) {
        event.preventDefault();
        const params = this.parametros(event.currentTarget.dataset.pagina);
        await this.carregarLista(`${this.resultadosUrlValue}?${params.toString()}`, params);
    }

    async carregarLista(url, params) {
        const pedido = ++this.pedidoLista;
        const erro = document.getElementById('erro-busca');
        const carregando = document.getElementById('carregando');
        erro.classList.add('d-none');
        carregando.textContent = 'Carregando processos.';
        carregando.classList.remove('d-none');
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
            history.replaceState(null, '', this.urlConsulta(params));
            this.marcarEstrelas();
            this.aplicarFavoritos();
        } catch (e) {
            if (pedido === this.pedidoLista) {
                erro.classList.remove('d-none');
            }
        } finally {
            if (pedido === this.pedidoLista) {
                carregando.textContent = '';
                carregando.classList.add('d-none');
                document.getElementById('resultados')?.removeAttribute('aria-busy');
            }
        }
    }

    abrirMenu(event) {
        event.preventDefault();
        this.fecharUsuario();
        this.menu.classList.add('aberto');
        this.menuFundo.hidden = false;
        this.menu.setAttribute('aria-hidden', 'false');
        this.menuAbrir.setAttribute('aria-expanded', 'true');
        document.body.classList.add('menu-aberto');
        this.menu.querySelector('.menu-fechar')?.focus();
    }

    fecharMenu(event) {
        event?.preventDefault();
        if (!this.menu.classList.contains('aberto')) {
            return;
        }

        this.menu.classList.remove('aberto');
        this.menuFundo.hidden = true;
        this.menu.setAttribute('aria-hidden', 'true');
        this.menuAbrir.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('menu-aberto');
        this.menuAbrir.focus();
    }

    alternarUsuario(event) {
        event.preventDefault();
        if (this.usuarioPainel.hidden) {
            this.usuarioPainel.hidden = false;
            this.usuarioAbrir.setAttribute('aria-expanded', 'true');
            return;
        }

        this.fecharUsuario();
    }

    fecharUsuario() {
        if (!this.usuarioPainel || this.usuarioPainel.hidden) {
            return;
        }

        this.usuarioPainel.hidden = true;
        this.usuarioAbrir.setAttribute('aria-expanded', 'false');
    }

    aoTecla(event) {
        if (event.key !== 'Escape') {
            return;
        }

        if (this.menu.classList.contains('aberto')) {
            this.fecharMenu();
            return;
        }

        if (this.dialogo?.open || this.usuarioPainel?.hidden) {
            return;
        }

        this.fecharUsuario();
        this.usuarioAbrir.focus();
    }

    aoClicar(event) {
        if (this.usuarioPainel && !this.usuarioPainel.hidden && !event.target.closest('.usuario-menu')) {
            this.fecharUsuario();
        }

        const estrela = event.target.closest('[data-favorito]');
        if (estrela) {
            event.preventDefault();
            this.alternarFavorito(estrela);
            return;
        }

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
            this.marcarEstrelas();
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

    urlConsulta(params) {
        const limpos = new URLSearchParams();
        params.forEach((valor, chave) => {
            if (valor === '' || (chave === 'situacao' && valor === 'todas') || (chave === 'ordenar' && valor === 'ultima') || (chave === 'pagina' && valor === '1')) {
                return;
            }
            limpos.set(chave, valor);
        });
        const consulta = limpos.toString();

        return consulta === '' ? window.location.pathname : `${window.location.pathname}?${consulta}`;
    }

    idsFavoritos() {
        try {
            const ids = JSON.parse(sessionStorage.getItem('processos-favoritos') || '[]');

            return Array.isArray(ids) ? ids.map(String) : [];
        } catch (e) {
            return [];
        }
    }

    alternarFavorito(botao) {
        const ids = new Set(this.idsFavoritos());
        const id = botao.dataset.favorito;
        if (ids.has(id)) {
            ids.delete(id);
        } else {
            ids.add(id);
        }
        sessionStorage.setItem('processos-favoritos', JSON.stringify([...ids]));
        this.marcarEstrelas();
        this.aplicarFavoritos();
    }

    marcarEstrelas() {
        const ids = new Set(this.idsFavoritos());
        document.querySelectorAll('[data-favorito]').forEach((botao) => {
            const ativo = ids.has(botao.dataset.favorito);
            botao.setAttribute('aria-pressed', ativo ? 'true' : 'false');
            botao.setAttribute('aria-label', ativo ? 'Remover dos favoritos' : 'Marcar como favorito');
            const icone = botao.querySelector('i');
            if (icone) {
                icone.className = ativo ? 'bi bi-star-fill' : 'bi bi-star';
            }
        });
    }

    aplicarFavoritos() {
        document.querySelectorAll('#resultados [data-processo-id]').forEach((item) => {
            item.classList.remove('d-none');
        });
        const aviso = document.getElementById('vazio-favoritos');
        if (new URLSearchParams(window.location.search).get('favoritos') !== '1') {
            aviso?.classList.add('d-none');

            return;
        }

        const ids = new Set(this.idsFavoritos());
        let visiveis = 0;
        document.querySelectorAll('#resultados tr[data-processo-id]').forEach((item) => {
            const mostrar = ids.has(item.dataset.processoId);
            item.classList.toggle('d-none', !mostrar);
            if (mostrar) {
                visiveis += 1;
            }
        });
        document.querySelectorAll('#resultados article[data-processo-id]').forEach((item) => {
            item.classList.toggle('d-none', !ids.has(item.dataset.processoId));
        });
        aviso?.classList.toggle('d-none', visiveis > 0);
        const contagem = document.getElementById('contagem-resultados');
        if (contagem) {
            contagem.textContent = `${visiveis} ${visiveis === 1 ? 'processo' : 'processos'}`;
        }
    }
}