function iniciarFormularioRequisicao(container, idEdicao, aoSalvar) {
    const idRequisicaoEdicao = idEdicao === null ? null : Number(idEdicao);
    const url = apiServer + 'matpat/requisicoes';
    const urlEdicao = url + '/minhas/' + encodeURIComponent(idRequisicaoEdicao);
    const form = container.querySelector('#requisicao');
    const mensagem = container.querySelector('#mensagem-requisicao');
    const campos = container.querySelector('#campos');
    const cadastrar = container.querySelector('#cadastrar');
    const destino = container.querySelector('#destino');
    const almoxarifado = container.querySelector('#almoxarifado');
    const dataEntregaDesejada = container.querySelector('#data-entrega-desejada');
    const itens = container.querySelector('#itens');
    const template = container.querySelector('#linha-produto');
    const usarPadrao = container.querySelector('#usar-padrao');
    const salvarPadrao = container.querySelector('#salvar-padrao');
    const mensagemPadrao = container.querySelector('#mensagem-padrao');
    const idSolicitante = form.dataset.solicitante;
    const chaveRascunho = `wegia:${url}:requisicao:rascunho:${idSolicitante}`;
    const categoriaProduto = container.querySelector('#categoria-produto');
    const produto = $(container.querySelector('#produto')).select2({
        width: '100%',
        minimumResultsForSearch: 0,
        formatNoMatches: () => 'Nenhum produto encontrado'
    });
    const situacaoEstoqueDestino = container.querySelector('#situacao-estoque-destino');
    const situacaoEstoque = container.querySelector('#situacao-estoque');
    const listaItens = container.querySelector('#lista-itens');
    let produtos = [];
    let consultaEstoque = 0;
    let consultaEstoqueDestino = 0;
    let estoqueDestino = null;
    let padraoProdutos = [];
    let encerrado = false;
    let salvando = false;

    function exibirMensagem(texto, tipo = 'info') {
        mensagem.className = 'alert alert-' + tipo;
        mensagem.textContent = texto;
        mensagem.hidden = texto === '';
    }

    function bloquearFormulario(bloquear) {
        campos.disabled = bloquear;
        atualizarProdutos();
    }

    function preencher(select, registros, valor, rotulo) {
        select.add(new Option('Selecione', ''));
        registros.forEach(registro => select.add(new Option(rotulo(registro), registro[valor])));
    }

    function rotuloProduto(item) {
        const descricao = item.descricao || `Produto ${item.id_produto}`;
        return item.codigo ? `${descricao} (${item.codigo})` : descricao;
    }

    function idCategoria(item) {
        return String(item.id_categoria_produto ?? 0);
    }

    function chavePadrao(idOrigem) {
        return `wegia:${url}:requisicao:padrao:${idSolicitante}:${idOrigem}`;
    }

    function salvarRascunho() {
        if (idRequisicaoEdicao !== null || campos.disabled) {
            return;
        }

        const rascunho = {
            origem: almoxarifado.value,
            destino: destino.value,
            entrega: dataEntregaDesejada.value,
            categoria: categoriaProduto.value,
            itens: Array.from(itens.children, linha => ({
                id_produto: linha.dataset.produto,
                descricao: linha.querySelector('.produto').textContent,
                descricao_unidade: linha.querySelector('.unidade').textContent,
                qtd_solicitada: linha.querySelector('.quantidade').value
            }))
        };
        try {
            sessionStorage.setItem(chaveRascunho, JSON.stringify(rascunho));
        } catch {
            // O formulário continua disponível se o navegador bloquear o armazenamento.
        }
    }

    async function restaurarRascunho() {
        let rascunho;
        try {
            rascunho = JSON.parse(sessionStorage.getItem(chaveRascunho));
        } catch {
            return;
        }
        if (!rascunho || !Array.isArray(rascunho.itens)) {
            return;
        }

        almoxarifado.value = rascunho.origem;
        destino.value = rascunho.destino;
        dataEntregaDesejada.value = rascunho.entrega;
        await Promise.all([carregarEstoque(), carregarEstoqueDestino()]);
        if (encerrado) {
            return;
        }

        const disponiveis = new Map(produtos.map(item => [String(item.id_produto), item]));
        for (const item of rascunho.itens) {
            const disponivel = disponiveis.get(item.id_produto);
            adicionarProduto(disponivel ?? {...item, qtd_disponivel: 0}, item.qtd_solicitada);
        }
        categoriaProduto.value = rascunho.categoria;
    }

    function informarPadrao(texto) {
        mensagemPadrao.textContent = texto;
        mensagemPadrao.hidden = !texto;
    }

    function carregarPadrao() {
        padraoProdutos = [];
        const idOrigem = almoxarifado.value;
        if (!idOrigem) {
            return;
        }
        try {
            const salvo = JSON.parse(localStorage.getItem(chavePadrao(idOrigem)));
            // Os padrões antigos já tinham os IDs da pessoa e da origem na chave.
            const ids = Array.isArray(salvo) ? salvo : salvo?.produtos;
            if (!Array.isArray(salvo) && (salvo?.idPessoa !== idSolicitante
                || (salvo.idAlmoxarifado != null && salvo.idAlmoxarifado !== idOrigem))) {
                return;
            }
            if (Array.isArray(ids)) {
                padraoProdutos = ids.filter(id => {
                    const numero = Number(id);
                    return Number.isSafeInteger(numero) && numero > 0 && String(numero) === id;
                });
            }
        } catch {
            informarPadrao('Não foi possível ler o padrão salvo neste navegador.');
        }
    }

    function atualizarCategorias() {
        categoriaProduto.replaceChildren(new Option('Selecione uma categoria', ''));
        const categorias = new Map(produtos.map(item => [
            idCategoria(item), item.descricao_categoria || 'Sem categoria'
        ]));
        for (const [id, descricao] of categorias) {
            categoriaProduto.add(new Option(descricao, id));
        }
    }

    function saldoDestino(idProduto) {
        return estoqueDestino === null ? '—' : (estoqueDestino[idProduto] ?? 0);
    }

    function atualizarProdutos() {
        const adicionados = new Set(Array.from(itens.children, linha => linha.dataset.produto));
        const categoria = categoriaProduto.value;
        const disponiveis = produtos.filter(item =>
            idCategoria(item) === categoria && !adicionados.has(String(item.id_produto))
        );
        const select = produto[0];
        select.replaceChildren();
        select.add(new Option('Selecione um produto', ''));
        disponiveis.forEach(item => {
            const unidade = item.descricao_unidade ? ' ' + item.descricao_unidade : '';
            const saldo = estoqueDestino === null ? '' : ` | Destino: ${saldoDestino(item.id_produto)}${unidade}`;
            select.add(new Option(`${rotuloProduto(item)} — Origem: ${item.qtd_disponivel}${unidade}${saldo}`, item.id_produto));
        });
        categoriaProduto.disabled = campos.disabled || produtos.length === 0;
        if (produtos.length) {
            situacaoEstoque.textContent = categoria
                ? (disponiveis.length ? 'Pesquise pelo nome ou código do produto.' : 'Todos os produtos disponíveis desta categoria já foram adicionados.')
                : 'Selecione uma categoria para listar os produtos.';
        }
        produto.select2('val', '');
        produto.select2('enable', !campos.disabled && disponiveis.length > 0);
        listaItens.hidden = itens.children.length === 0;
        cadastrar.disabled = campos.disabled || listaItens.hidden;
        salvarPadrao.disabled = campos.disabled || !almoxarifado.value || listaItens.hidden;
        salvarPadrao.textContent = padraoProdutos.length ? 'Atualizar padrão da origem' : 'Salvar padrão da origem';
        usarPadrao.hidden = !padraoProdutos.length;
        usarPadrao.disabled = campos.disabled || !padraoProdutos.length || !produtos.length;
        const nomeOrigem = almoxarifado.selectedOptions[0]?.textContent ?? '';
        usarPadrao.title = padraoProdutos.length ? `Padrão salvo para ${nomeOrigem}` : '';
    }

    function adicionarProduto(item, quantidadeInicial = 1) {
        const linha = template.content.firstElementChild.cloneNode(true);
        const nome = rotuloProduto(item);
        linha.dataset.produto = item.id_produto;
        linha.querySelector('.produto').textContent = nome;
        linha.querySelector('.unidade').textContent = item.descricao_unidade || '—';
        linha.querySelector('.estoque').textContent = item.qtd_disponivel;
        linha.querySelector('.estoque-destino').textContent = saldoDestino(item.id_produto);
        const quantidade = linha.querySelector('.quantidade');
        quantidade.max = item.qtd_disponivel;
        quantidade.value = quantidadeInicial;
        const unidade = item.descricao_unidade ? ` em ${item.descricao_unidade}` : '';
        quantidade.setAttribute('aria-label', `Quantidade de ${nome}${unidade}`);
        linha.querySelector('.remover').addEventListener('click', () => {
            linha.remove();
            atualizarProdutos();
            salvarRascunho();
            produto.select2('focus');
        });
        itens.append(linha);
    }

    async function buscarOpcoes(sufixo = '') {
        const resposta = await authenticatedRequest(() => fetch(url + '/opcoes' + sufixo, {
            credentials: 'include'
        }));
        const corpo = await resposta.json();
        if (!resposta.ok) {
            throw new Error(corpo.error || 'Erro ao carregar opções de cadastro.');
        }

        return corpo.data;
    }

    async function carregarEstoqueDestino() {
        const consulta = ++consultaEstoqueDestino;
        estoqueDestino = null;
        atualizarSaldosDestino();
        situacaoEstoqueDestino.hidden = !destino.value;
        if (!destino.value) {
            return;
        }

        situacaoEstoqueDestino.textContent = 'Consultando estoque do destino…';
        try {
            const dados = await buscarOpcoes('?id_almoxarifado_destino=' + encodeURIComponent(destino.value));
            if (!encerrado && consulta === consultaEstoqueDestino) {
                estoqueDestino = dados.estoque_destino;
                atualizarSaldosDestino();
                situacaoEstoqueDestino.hidden = true;
            }
        } catch {
            if (!encerrado && consulta === consultaEstoqueDestino) {
                situacaoEstoqueDestino.textContent = 'Não foi possível consultar o estoque do destino.';
            }
        }
    }

    function atualizarSaldosDestino() {
        for (const linha of itens.children) {
            linha.querySelector('.estoque-destino').textContent = saldoDestino(linha.dataset.produto);
        }
        atualizarProdutos();
    }

    async function carregarEstoque() {
        const consulta = ++consultaEstoque;
        if (destino.value && destino.value === almoxarifado.value) {
            destino.value = '';
            carregarEstoqueDestino();
        }
        for (const opcao of destino.options) {
            opcao.disabled = opcao.value !== '' && opcao.value === almoxarifado.value;
        }
        produtos = [];
        itens.replaceChildren();
        informarPadrao('');
        carregarPadrao();
        atualizarCategorias();
        atualizarProdutos();
        if (!almoxarifado.value) {
            situacaoEstoque.textContent = 'Selecione um almoxarifado para consultar o estoque.';
            return;
        }

        situacaoEstoque.textContent = 'Consultando estoque…';
        try {
            const dados = await buscarOpcoes('?id_almoxarifado=' + encodeURIComponent(almoxarifado.value));
            if (encerrado || consulta !== consultaEstoque) {
                return;
            }
            produtos = dados.produtos;
            atualizarCategorias();
            atualizarProdutos();
            if (!produtos.length) {
                situacaoEstoque.textContent = 'Nenhum produto com estoque neste almoxarifado.';
            }
        } catch {
            if (!encerrado && consulta === consultaEstoque) {
                situacaoEstoque.textContent = 'Não foi possível consultar o estoque. Selecione o almoxarifado novamente.';
            }
        }
    }

    async function carregarEdicao() {
        if (!Number.isSafeInteger(idRequisicaoEdicao) || idRequisicaoEdicao <= 0) {
            throw new Error('Número da requisição inválido.');
        }

        const resposta = await authenticatedRequest(() => fetch(urlEdicao, {credentials: 'include'}));
        const corpo = await resposta.json();
        if (!resposta.ok) {
            throw new Error(corpo.error || 'Não foi possível abrir a requisição.');
        }

        if (encerrado) {
            return;
        }

        const requisicao = corpo.data;
        if (requisicao.status !== 'pendente') {
            throw new Error('Somente requisições pendentes podem ser editadas.');
        }

        almoxarifado.value = requisicao.id_almoxarifado;
        dataEntregaDesejada.min = requisicao.dataHora.slice(0, 10);
        dataEntregaDesejada.value = requisicao.data_entrega_desejada ?? '';
        await carregarEstoque();
        if (encerrado) {
            return;
        }
        destino.value = requisicao.id_almoxarifado_destino ?? '';
        await carregarEstoqueDestino();
        if (encerrado) {
            return;
        }

        for (const item of requisicao.itens) {
            const disponivel = produtos.find(produto => Number(produto.id_produto) === Number(item.id_produto));
            adicionarProduto(disponivel ?? {...item, qtd_disponivel: 0}, item.qtd_solicitada);
        }
    }

    async function carregarOpcoes() {
        try {
            const dados = await buscarOpcoes();
            if (encerrado) {
                return;
            }
            if (dados.almoxarifados.length < 2) {
                exibirMensagem('Cadastre pelo menos dois almoxarifados ativos para continuar.', 'warning');
                return;
            }

            preencher(destino, dados.almoxarifados, 'id_almoxarifado', item => item.descricao_almoxarifado);
            preencher(almoxarifado, dados.almoxarifados, 'id_almoxarifado', item => item.descricao_almoxarifado);
            if (idRequisicaoEdicao !== null) {
                await carregarEdicao();
            } else {
                await restaurarRascunho();
            }
            if (!encerrado) {
                bloquearFormulario(false);
                exibirMensagem('');
            }
        } catch (erro) {
            exibirMensagem(erro.message || 'Não foi possível carregar as opções. Confira sua sessão e tente novamente.', 'danger');
        }
    }

    almoxarifado.addEventListener('change', () => {
        carregarEstoque();
        salvarRascunho();
    });
    destino.addEventListener('change', () => {
        carregarEstoqueDestino();
        salvarRascunho();
    });
    form.addEventListener('input', event => {
        if (event.target === dataEntregaDesejada || event.target.matches('.quantidade')) {
            salvarRascunho();
        }
    });
    salvarPadrao.addEventListener('click', () => {
        const idOrigem = almoxarifado.value;
        const ids = Array.from(itens.children, linha => linha.dataset.produto);
        if (!idOrigem || !ids.length) {
            return;
        }
        try {
            localStorage.setItem(chavePadrao(idOrigem), JSON.stringify({
                idPessoa: idSolicitante,
                idAlmoxarifado: idOrigem,
                produtos: ids
            }));
            padraoProdutos = ids;
            atualizarProdutos();
            informarPadrao(`Padrão salvo para ${almoxarifado.selectedOptions[0].textContent}.`);
        } catch {
            informarPadrao('Não foi possível salvar o padrão neste navegador.');
        }
    });
    usarPadrao.addEventListener('click', () => {
        const disponiveis = new Map(produtos.map(item => [String(item.id_produto), item]));
        const adicionados = new Set(Array.from(itens.children, linha => linha.dataset.produto));
        let primeiraQuantidade;
        let indisponiveis = 0;
        for (const id of padraoProdutos) {
            if (adicionados.has(id)) {
                continue;
            }
            const item = disponiveis.get(id);
            if (!item) {
                indisponiveis++;
                continue;
            }
            adicionarProduto(item, '');
            adicionados.add(id);
            primeiraQuantidade ??= itens.lastElementChild.querySelector('.quantidade');
        }
        atualizarProdutos();
        salvarRascunho();
        const avisos = [];
        if (primeiraQuantidade) {
            avisos.push('Informe as quantidades dos produtos adicionados.');
        }
        if (indisponiveis) {
            avisos.push(`Produtos do padrão indisponíveis no estoque: ${indisponiveis}.`);
        }
        informarPadrao(avisos.join(' ') || 'Os produtos do padrão já estão na requisição.');
        primeiraQuantidade?.focus();
    });
    categoriaProduto.addEventListener('change', () => {
        atualizarProdutos();
        salvarRascunho();
    });
    produto.on('change', () => {
        const item = produtos.find(item => String(item.id_produto) === produto.val());
        if (item) {
            adicionarProduto(item);
            atualizarProdutos();
            salvarRascunho();
            itens.lastElementChild.querySelector('.quantidade').focus();
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (salvando || !itens.children.length) {
            return;
        }
        const dados = {
            id_almoxarifado_destino: Number(destino.value),
            id_almoxarifado: Number(almoxarifado.value),
            data_entrega_desejada: dataEntregaDesejada.value || null,
            itens: Array.from(itens.children, linha => ({
                id_produto: Number(linha.dataset.produto),
                qtd_solicitada: Number(linha.querySelector('.quantidade').value)
            }))
        };

        salvando = true;
        bloquearFormulario(true);
        exibirMensagem('Salvando requisição…');
        try {
            const resposta = await authenticatedRequest(() => fetch(idRequisicaoEdicao === null ? url : urlEdicao, {
                method: idRequisicaoEdicao === null ? 'POST' : 'PUT',
                credentials: 'include',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(dados)
            }));
            const corpo = await resposta.json();
            if (!resposta.ok) {
                exibirMensagem(corpo.error || 'Erro ao salvar requisição.', 'danger');
                return;
            }

            if (idRequisicaoEdicao !== null) {
                salvando = false;
                aoSalvar(idRequisicaoEdicao);
                return;
            }

            try {
                sessionStorage.removeItem(chaveRascunho);
            } catch {
                // O cadastro já foi confirmado pela API.
            }
            form.reset();
            await Promise.all([carregarEstoque(), carregarEstoqueDestino()]);
            exibirMensagem(corpo.message || 'Requisição cadastrada com sucesso.', 'success');
        } catch {
            exibirMensagem('Não foi possível confirmar o salvamento. Consulte a listagem antes de tentar novamente.', 'danger');
        } finally {
            salvando = false;
            if (!encerrado) {
                bloquearFormulario(false);
            }
        }
    });

    carregarOpcoes();

    return {
        salvando: () => salvando,
        encerrar() {
            encerrado = true;
            produto.select2('destroy');
        }
    };
}
