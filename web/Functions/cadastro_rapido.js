/**
 * Modal de cadastro rápido (cargo, situação, status do processo e listas do módulo Projetos).
 *
 * Abre um modal próprio (sem depender do JS do Bootstrap) para cadastrar um
 * item sem sair da página, então o que já foi digitado no formulário não se
 * perde. Quando aberto de dentro de um modal do Bootstrap, é inserido dentro
 * dele, para não brigar com o controle de foco do Bootstrap.
 *
 * Uso: WegiaCadastroRapido.cargo(), .situacao(), .statusProcesso(botao), .itemProjeto(lista, opcoes)
 */
(function () {
    'use strict';

    var CONTROL = '../../controle/control.php';

    var CSS = '' +
        '.wcr-fundo{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:2050;display:flex;align-items:center;justify-content:center;padding:16px}' +
        '.wcr-caixa{background:#fff;border-radius:8px;box-shadow:0 20px 50px rgba(0,0,0,.3);width:100%;max-width:440px;overflow:hidden;transform:translateY(-12px);transition:transform .15s ease;font-size:14px}' +
        '.wcr-visivel .wcr-caixa{transform:none}' +
        '.wcr-topo{background:#0088cc;color:#fff;padding:16px 20px;display:flex;align-items:center;gap:12px}' +
        '.wcr-icone{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:16px;flex:none}' +
        '.wcr-titulo{margin:0;font-size:18px;font-weight:600;color:#fff;line-height:1.2}' +
        '.wcr-subtitulo{margin:2px 0 0;font-size:12px;opacity:.85}' +
        '.wcr-fechar{margin-left:auto;background:none;border:0;color:#fff;font-size:24px;line-height:1;opacity:.8;cursor:pointer;padding:0 4px}' +
        '.wcr-fechar:hover{opacity:1}' +
        '.wcr-corpo{padding:20px}' +
        '.wcr-rotulo{display:block;font-weight:600;margin-bottom:6px;color:#333}' +
        '.wcr-campo{width:100%;height:42px;color:#333;background:#fff;padding:8px 12px;border:1px solid #ccc;border-radius:4px;font-size:15px;outline:none;transition:border-color .15s,box-shadow .15s}' +
        '.wcr-campo:focus{border-color:#0088cc;box-shadow:0 0 0 3px rgba(0,136,204,.15)}' +
        '.wcr-campo.wcr-invalido{border-color:#d2322d;box-shadow:0 0 0 3px rgba(210,50,45,.12)}' +
        '.wcr-info{display:flex;justify-content:space-between;margin-top:6px;font-size:12px;color:#777;min-height:16px}' +
        '.wcr-erro{color:#d2322d;font-weight:600}' +
        '.wcr-rodape{display:flex;align-items:center;gap:8px;padding:12px 20px;background:#f6f7f9;border-top:1px solid #e5e7eb}' +
        '.wcr-gerenciar,.wcr-gerenciar:visited{margin-right:auto;font-size:13px;color:#0088cc}' +
        '.wcr-gerenciar:hover{color:#005f8f}' +
        // Cores fixas: não dependem da skin do tema estar carregada na página
        '.wcr-rodape .wcr-salvar{background:#0088cc;border-color:#0077b3;color:#fff}' +
        '.wcr-rodape .wcr-salvar:hover,.wcr-rodape .wcr-salvar:focus{background:#0077b3;border-color:#006699;color:#fff}' +
        '.wcr-rodape .wcr-salvar[disabled]{background:#5fb0db;border-color:#5fb0db}' +
        '.wcr-rodape .btn[disabled]{cursor:wait}';

    var elementos = null;
    var opcoesAtuais = null;

    function injetarEstilo() {
        if (document.getElementById('wcr-estilo')) {
            return;
        }
        var estilo = document.createElement('style');
        estilo.id = 'wcr-estilo';
        estilo.textContent = CSS;
        document.head.appendChild(estilo);
    }

    function criarElementos() {
        injetarEstilo();
        var fundo = document.createElement('div');
        fundo.className = 'wcr-fundo';
        fundo.setAttribute('role', 'dialog');
        fundo.setAttribute('aria-modal', 'true');
        fundo.setAttribute('aria-labelledby', 'wcr-titulo');
        fundo.innerHTML = '' +
            '<div class="wcr-caixa">' +
            '  <div class="wcr-topo">' +
            '    <span class="wcr-icone"><i class="fa fa-plus"></i></span>' +
            '    <div><h4 class="wcr-titulo" id="wcr-titulo"></h4><p class="wcr-subtitulo"></p></div>' +
            '    <button type="button" class="wcr-fechar" aria-label="Fechar">&times;</button>' +
            '  </div>' +
            '  <form class="wcr-form" novalidate>' +
            '    <div class="wcr-corpo">' +
            '      <label class="wcr-rotulo" for="wcr-campo"></label>' +
            '      <input type="text" class="wcr-campo" id="wcr-campo" autocomplete="off">' +
            '      <div class="wcr-info"><span class="wcr-erro" role="alert"></span><span class="wcr-contador"></span></div>' +
            '    </div>' +
            '    <div class="wcr-rodape">' +
            '      <a class="wcr-gerenciar" target="_blank" rel="noopener"><i class="fa fa-list"></i> <span></span></a>' +
            '      <button type="button" class="btn btn-default wcr-cancelar">Cancelar</button>' +
            '      <button type="submit" class="btn btn-primary wcr-salvar"><i class="fa fa-check"></i> Salvar</button>' +
            '    </div>' +
            '  </form>' +
            '</div>';

        var el = {
            fundo: fundo,
            titulo: fundo.querySelector('.wcr-titulo'),
            subtitulo: fundo.querySelector('.wcr-subtitulo'),
            rotulo: fundo.querySelector('.wcr-rotulo'),
            campo: fundo.querySelector('.wcr-campo'),
            erro: fundo.querySelector('.wcr-erro'),
            contador: fundo.querySelector('.wcr-contador'),
            gerenciar: fundo.querySelector('.wcr-gerenciar'),
            salvar: fundo.querySelector('.wcr-salvar'),
            form: fundo.querySelector('.wcr-form')
        };

        fundo.querySelector('.wcr-fechar').addEventListener('click', fechar);
        fundo.querySelector('.wcr-cancelar').addEventListener('click', fechar);
        fundo.addEventListener('mousedown', function (e) {
            if (e.target === fundo) {
                fechar();
            }
        });
        fundo.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.stopPropagation(); // não fecha o modal do Bootstrap que estiver por trás
                fechar();
            }
        });
        el.campo.addEventListener('input', function () {
            mostrarErro('');
            atualizarContador();
        });
        el.form.addEventListener('submit', function (e) {
            e.preventDefault();
            salvar();
        });
        return el;
    }

    function atualizarContador() {
        var max = opcoesAtuais.maxlength;
        elementos.contador.textContent = elementos.campo.value.length + '/' + max;
    }

    function mostrarErro(mensagem) {
        elementos.erro.textContent = mensagem;
        elementos.campo.classList.toggle('wcr-invalido', !!mensagem);
    }

    function carregando(sim) {
        elementos.salvar.disabled = sim;
        elementos.campo.disabled = sim;
        elementos.salvar.innerHTML = sim ? '<i class="fa fa-spinner fa-spin"></i> Salvando...' : '<i class="fa fa-check"></i> Salvar';
    }

    function abrir(opcoes) {
        if (!elementos) {
            elementos = criarElementos();
        }
        opcoesAtuais = opcoes;

        elementos.titulo.textContent = opcoes.titulo;
        elementos.subtitulo.textContent = opcoes.subtitulo || '';
        elementos.rotulo.textContent = opcoes.rotulo;
        elementos.campo.placeholder = opcoes.placeholder || '';
        elementos.campo.maxLength = opcoes.maxlength;
        elementos.campo.value = '';
        elementos.gerenciar.href = opcoes.linkGerenciar;
        elementos.gerenciar.querySelector('span').textContent = opcoes.textoGerenciar;
        mostrarErro('');
        carregando(false);
        atualizarContador();

        // Dentro de um modal do Bootstrap aberto, o foco precisa ficar dentro dele
        var modalAberto = document.querySelector('.modal.in, .modal.show');
        (modalAberto || document.body).appendChild(elementos.fundo);

        // Força o layout antes de mostrar, para a transição rodar (sem depender
        // de requestAnimationFrame, que fica pausado em abas em segundo plano)
        void elementos.fundo.offsetWidth;
        elementos.fundo.classList.add('wcr-visivel');
        elementos.campo.focus();
    }

    function fechar() {
        if (!elementos || !elementos.fundo.parentNode) {
            return;
        }
        elementos.fundo.classList.remove('wcr-visivel');
        elementos.fundo.parentNode.removeChild(elementos.fundo);
        if (opcoesAtuais && opcoesAtuais.origem && opcoesAtuais.origem.focus) {
            opcoesAtuais.origem.focus();
        }
    }

    function salvar() {
        var descricao = elementos.campo.value.trim();
        if (!descricao) {
            mostrarErro('Informe a descrição.');
            elementos.campo.focus();
            return;
        }
        if (descricao.length > opcoesAtuais.maxlength) {
            mostrarErro('Use no máximo ' + opcoesAtuais.maxlength + ' caracteres.');
            return;
        }

        carregando(true);
        var corpo = opcoesAtuais.corpo(descricao);

        fetch(CONTROL, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(corpo)
        }).then(function (resposta) {
            return resposta.text().then(function (texto) {
                var dados = null;
                try {
                    dados = JSON.parse(texto);
                } catch (e) {
                    dados = null;
                }
                if (!resposta.ok || dados === null) {
                    throw new Error((dados && (dados.erro || dados.mensagem)) || 'Não foi possível salvar. Tente novamente.');
                }
                return dados;
            });
        }).then(function (dados) {
            var item = opcoesAtuais.extrairItem(dados, descricao);
            opcoesAtuais.aoSalvar(item);
            fechar();
        }).catch(function (erro) {
            carregando(false);
            mostrarErro(erro.message);
            elementos.campo.focus();
        });
    }

    /** Adiciona a opção (se ainda não existir) e opcionalmente a seleciona. */
    function adicionarOpcao(select, item, selecionar) {
        if (!select) {
            return;
        }
        var existente = Array.prototype.find.call(select.options, function (o) {
            return String(o.value) === String(item.id);
        });
        if (!existente) {
            var opcao = document.createElement('option');
            opcao.value = item.id;
            opcao.textContent = item.descricao;
            select.appendChild(opcao);
        }
        if (selecionar) {
            select.value = String(item.id);
            select.dispatchEvent(new Event('change', {bubbles: true}));
        }
    }

    function tokenCsrf() {
        var campo = document.querySelector('input[name="csrf_token"], input#csrf_token');
        return campo ? campo.value : '';
    }

    /** Converte entidades HTML (descrições gravadas com FILTER_SANITIZE_SPECIAL_CHARS) em texto. */
    function decodificarEntidades(texto) {
        var area = document.createElement('textarea');
        area.innerHTML = texto;
        return area.value;
    }

    /** Textos do modal para as listas do módulo Projetos (mesmos tamanhos de CatalogoProjeto.php). */
    var LISTAS_PROJETO = {
        status: {titulo: 'Novo status', subtitulo: 'Status de projeto', rotulo: 'Nome do status', placeholder: 'Ex.: Em andamento', maxlength: 100, gerenciar: 'Gerenciar status'},
        tipo: {titulo: 'Novo tipo', subtitulo: 'Tipo de projeto', rotulo: 'Nome do tipo', placeholder: 'Ex.: Cultural', maxlength: 100, gerenciar: 'Gerenciar tipos'},
        local: {titulo: 'Novo local', subtitulo: 'Local de projeto', rotulo: 'Nome do local', placeholder: 'Ex.: Quadra', maxlength: 150, gerenciar: 'Gerenciar locais'},
        status_atendido: {titulo: 'Novo status', subtitulo: 'Status do atendido no projeto', rotulo: 'Nome do status', placeholder: 'Ex.: Em espera', maxlength: 100, gerenciar: 'Gerenciar status'},
        funcao: {titulo: 'Nova função', subtitulo: 'Função na equipe do projeto', rotulo: 'Nome da função', placeholder: 'Ex.: Coordenador', maxlength: 100, gerenciar: 'Gerenciar funções'}
    };

    window.WegiaCadastroRapido = {
        abrir: abrir,

        cargo: function (opcoes) {
            opcoes = opcoes || {};
            abrir({
                titulo: 'Novo cargo',
                subtitulo: 'Fica disponível para funcionários e voluntários',
                rotulo: 'Nome do cargo',
                placeholder: 'Ex.: Assistente social',
                maxlength: 30,
                linkGerenciar: '../geral/cargos.php',
                textoGerenciar: 'Gerenciar cargos',
                origem: document.activeElement,
                corpo: function (descricao) {
                    return {nomeClasse: 'CargoControle', metodo: 'incluir', cargo: descricao, csrf_token: tokenCsrf()};
                },
                extrairItem: function (dados) {
                    return {id: dados.id_cargo, descricao: dados.cargo};
                },
                aoSalvar: function (item) {
                    adicionarOpcao(document.querySelector(opcoes.select || '#cargo'), item, true);
                }
            });
        },

        situacao: function (opcoes) {
            opcoes = opcoes || {};
            abrir({
                titulo: 'Nova situação',
                subtitulo: 'Fica disponível para funcionários e voluntários',
                rotulo: 'Nome da situação',
                placeholder: 'Ex.: Afastado',
                maxlength: 30,
                linkGerenciar: '../geral/situacoes.php',
                textoGerenciar: 'Gerenciar situações',
                origem: document.activeElement,
                corpo: function (descricao) {
                    return {nomeClasse: 'SituacaoControle', metodo: 'incluir', descricao: descricao, csrf_token: tokenCsrf()};
                },
                extrairItem: function (dados) {
                    return {id: dados.id_situacao, descricao: dados.situacoes};
                },
                aoSalvar: function (item) {
                    adicionarOpcao(document.querySelector(opcoes.select || '#situacao'), item, true);
                }
            });
        },

        /**
         * @param {HTMLElement} botao o "+" clicado; o status novo é selecionado
         *        no campo de status mais próximo dele e adicionado aos demais.
         */
        statusProcesso: function (botao) {
            var grupo = botao ? botao.closest('.form-group, div') : null;
            var selectAlvo = grupo ? grupo.querySelector('.select-status-processo') : null;
            abrir({
                titulo: 'Novo status',
                subtitulo: 'Status do processo de aceitação',
                rotulo: 'Nome do status',
                placeholder: 'Ex.: Em análise',
                maxlength: 512,
                linkGerenciar: 'lista_pa_status.php',
                textoGerenciar: 'Gerenciar status',
                origem: botao,
                corpo: function (descricao) {
                    return {nomeClasse: 'PaStatusControle', metodo: 'incluir', descricao: descricao, csrf_token: tokenCsrf()};
                },
                extrairItem: function (lista, descricao) {
                    // incluir devolve a lista completa; o novo é o de maior id com essa descrição
                    var novos = lista.filter(function (s) {
                        return s.descricao === descricao;
                    });
                    var novo = novos.length ? novos[novos.length - 1] : lista[lista.length - 1];
                    return {id: novo.id, descricao: novo.descricao};
                },
                aoSalvar: function (item) {
                    document.querySelectorAll('.select-status-processo, #status-processo').forEach(function (select) {
                        adicionarOpcao(select, item, select === selectAlvo);
                    });
                }
            });
        },

        /**
         * Listas do módulo Projetos (issue #2180). lista: 'status', 'tipo', 'local', 'status_atendido' ou 'funcao'.
         * opcoes.select: campo em que o item novo é selecionado; opcoes.outros: campos que só ganham a opção.
         */
        itemProjeto: function (lista, opcoes) {
            opcoes = opcoes || {};
            var config = LISTAS_PROJETO[lista];
            var origem = opcoes.origem || document.activeElement;
            abrir({
                titulo: config.titulo,
                subtitulo: config.subtitulo,
                rotulo: config.rotulo,
                placeholder: config.placeholder,
                maxlength: config.maxlength,
                linkGerenciar: 'itens_projeto.php?lista=' + lista,
                textoGerenciar: config.gerenciar,
                origem: origem,
                corpo: function (descricao) {
                    return {nomeClasse: 'ProjetoControle', metodo: 'adicionarItem', lista: lista, descricao: descricao, csrf_token: tokenCsrf()};
                },
                extrairItem: function (dados) {
                    return {id: dados.novo.id, descricao: decodificarEntidades(dados.novo.descricao)};
                },
                aoSalvar: function (item) {
                    adicionarOpcao(document.querySelector(opcoes.select), item, true);
                    (opcoes.outros || []).forEach(function (seletor) {
                        adicionarOpcao(document.querySelector(seletor), item, false);
                    });
                    if (opcoes.aoSalvar) {
                        opcoes.aoSalvar(item);
                    }
                }
            });
        }
    };
})();
