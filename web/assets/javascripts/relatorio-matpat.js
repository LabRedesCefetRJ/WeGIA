(function () {
    function normalizar(texto) {
        return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    document.querySelectorAll('.relatorio-tela .relatorio-busca').forEach(function (busca) {
        const tela = busca.closest('.relatorio-tela');
        const resultado = tela.querySelector('.relatorio-resultado');
        const categorias = tela.querySelectorAll('.categoria-relatorio');
        const linhas = tela.querySelectorAll('.relatorio-conteudo > table > tbody > tr:not(.table-info)');
        const total = tela.querySelector('.table-info');

        busca.addEventListener('input', function () {
            const termo = normalizar(busca.value);
            let encontrados = 0;
            linhas.forEach(function (linha) {
                linha.hidden = !normalizar(linha.textContent).includes(termo);
                if (!linha.hidden) encontrados++;
            });
            if (total) total.hidden = !!termo;

            categorias.forEach(function (categoria) {
                const painel = categoria.querySelector('.panel-collapse');
                const nome = categoria.querySelector('.panel-title').textContent;
                let visiveis = 0;
                categoria.querySelectorAll('.produto-relatorio').forEach(function (produto) {
                    const descricao = produto.querySelector('.produto-resumo strong').textContent;
                    produto.hidden = !normalizar(nome + ' ' + descricao).includes(termo);
                    if (!produto.hidden) visiveis++;
                });
                encontrados += visiveis;
                categoria.hidden = !visiveis;
                if (termo) {
                    if (!painel.dataset.estadoAnterior) {
                        painel.dataset.estadoAnterior = painel.classList.contains('in') ? 'aberto' : 'fechado';
                    }
                    painel.classList.add('in');
                } else if (painel.dataset.estadoAnterior) {
                    painel.classList.toggle('in', painel.dataset.estadoAnterior === 'aberto');
                    delete painel.dataset.estadoAnterior;
                }
            });
            resultado.textContent = termo && !encontrados ? 'Nenhum resultado encontrado.' : '';
        });
    });

    function limparImpressao() {
        document.querySelectorAll('.relatorio-impressao').forEach(function (elemento) {
            elemento.remove();
        });
        document.body.classList.remove('relatorio-imprimindo');
    }

    window.addEventListener('beforeprint', function () {
        limparImpressao();
        document.querySelectorAll('template.relatorio-template').forEach(function (template) {
            const impressao = document.createElement('div');
            impressao.className = 'relatorio-impressao';
            impressao.appendChild(template.content.cloneNode(true));
            impressao.querySelectorAll('[id]').forEach(function (elemento) {
                elemento.removeAttribute('id');
            });
            template.after(impressao);
        });
        if (document.querySelector('.relatorio-impressao')) {
            document.body.classList.add('relatorio-imprimindo');
        }
    });
    window.addEventListener('afterprint', limparImpressao);
}());
