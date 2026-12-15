<?php

require_once __DIR__ . '/../seguranca/security_headers.php';
require_once __DIR__ . '/../../config.php';

session_start();
if (!isset($_SESSION['usuario'])) {
    $idRequisicao = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    $retorno = $idRequisicao ? "?requisicao={$idRequisicao}" : '';
    if ($idRequisicao && !empty($minhasRequisicoes)) {
        $retorno .= '&minha=1';
    }
    header('Location: ../../index.php' . $retorno);
    exit;
}

require_once __DIR__ . '/../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 27, 5);
require_once ROOT . '/html/personalizacao_display.php';
$minhasRequisicoes = $minhasRequisicoes ?? false;
if (!$minhasRequisicoes) {
    require_once ROOT . '/Functions/ehAlmoxarife.php';
    if (!ehAlmoxarife((int) $_SESSION['id_pessoa'])) {
        header('Location: ' . WWW . 'html/matPat/minhasRequisicoes.php');
        exit;
    }
}
$tituloPagina = $minhasRequisicoes ? 'Minhas requisições' : 'Requisições para atendimento';
?>
<!doctype html>
<html lang="pt-BR" class="fixed">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tituloPagina ?></title>
    <link rel="icon" href="<?php display_campo('Logo', 'file'); ?>" type="image/x-icon">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/jquery-datatables-bs3/assets/css/datatables.css">
    <?php if ($minhasRequisicoes): ?>
        <link rel="stylesheet" href="<?= WWW ?>assets/vendor/select2/select2.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/skins/default.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme-custom.css">
    <style>
        #listagem th,
        #listagem td {
            overflow-wrap: anywhere;
            vertical-align: middle;
        }

        #listagem .acoes-requisicao {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }

        #listagem .dataTables_filter input {
            max-width: 100%;
        }
    </style>
    <script src="<?= WWW ?>assets/vendor/modernizr/modernizr.js"></script>
</head>
<body>
<section class="body">
    <div id="header"></div>
    <div class="inner-wrapper">
        <aside id="sidebar-left" class="sidebar-left menuu"></aside>

        <main class="content-body">
            <header class="page-header">
                <h2><?= $tituloPagina ?></h2>
                <div class="right-wrapper pull-right">
                    <ol class="breadcrumbs">
                        <li><a href="<?= WWW ?>html/home.php" aria-label="Início"><i class="fa fa-home" aria-hidden="true"></i></a></li>
                        <li><span>Material e Patrimônio</span></li>
                        <li><span><?= $tituloPagina ?></span></li>
                    </ol>
                    <a class="sidebar-right-toggle"><i class="fa fa-chevron-left" aria-hidden="true"></i></a>
                </div>
            </header>

            <section class="panel">
                <header class="panel-heading">
                    <h1 class="panel-title"><?= $tituloPagina ?></h1>
                </header>
                <div class="panel-body">
                    <p><a class="btn btn-primary" href="cadastro_requisicao.php"><i class="fa fa-plus-square" aria-hidden="true"></i> Cadastrar requisição</a></p>
                    <?php if ($minhasRequisicoes): ?>
                        <p class="help-block">Você pode editar ou excluir suas requisições enquanto estiverem pendentes.</p>
                    <?php endif; ?>
                    <div id="mensagem" class="alert alert-info" role="status" aria-live="polite">
                        <?= defined('API_BASE_URL') ? 'Carregando requisições…' : 'A URL da API do WeGIA precisa ser configurada para consultar as requisições.' ?>
                    </div>

                    <div class="tabs" id="listagem" hidden>
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="active" role="presentation"><a href="#pendentes" data-toggle="tab" role="tab" aria-controls="pendentes">Pendentes</a></li>
                            <li role="presentation"><a href="#finalizadas" data-toggle="tab" role="tab" aria-controls="finalizadas">Finalizadas</a></li>
                        </ul>
                        <div class="tab-content">
                            <?php foreach (['pendentes', 'finalizadas'] as $aba): ?>
                                <div class="tab-pane<?= $aba === 'pendentes' ? ' active' : '' ?>" id="<?= $aba ?>" role="tabpanel">
                                    <table class="table table-bordered table-striped mb-none" id="requisicoes-<?= $aba ?>" style="width: 100%">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nº</th>
                                                <th scope="col">Almoxarifado de destino</th>
                                                <th scope="col">Almoxarifado de origem</th>
                                                <th scope="col">Solicitante</th>
                                                <th scope="col">Data do pedido</th>
                                                <th scope="col">Entrega desejada</th>
                                                <th scope="col">Status</th>
                                                <th scope="col">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
            <div class="modal fade" id="atendimento" tabindex="-1" role="dialog" aria-labelledby="titulo-atendimento">
                <div class="modal-dialog modal-lg" role="document">
                    <form class="modal-content" id="form-atendimento">
                        <header class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
                            <h2 class="modal-title h4" id="titulo-atendimento">Atender requisição</h2>
                        </header>
                        <div class="modal-body">
                            <div class="alert alert-info" id="mensagem-atendimento" role="status" hidden></div>
                            <fieldset id="campos-atendimento" hidden>
                                <p>Entrega desejada: <span id="data-entrega-atendimento"></span></p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th scope="col">Produto</th>
                                                <th scope="col">Unidade</th>
                                                <th scope="col">Solicitado</th>
                                                <th scope="col">Estoque na origem</th>
                                                <th scope="col">Estoque no destino</th>
                                                <th scope="col">Quantidade entregue</th>
                                            </tr>
                                        </thead>
                                        <tbody id="itens-atendimento"></tbody>
                                    </table>
                                </div>
                                <div class="form-group" id="grupo-tipo-saida">
                                    <label for="tipo-saida">Tipo de saída</label>
                                    <select class="form-control" id="tipo-saida" required></select>
                                </div>
                            </fieldset>
                        </div>
                        <footer class="modal-footer">
                            <button class="btn btn-default" type="button" data-dismiss="modal">Fechar</button>
                            <?php if (!$minhasRequisicoes): ?>
                                <button class="btn btn-primary hide" type="submit" id="entregar" disabled>Confirmar entrega</button>
                            <?php endif; ?>
                        </footer>
                    </form>
                </div>
            </div>
            <?php if ($minhasRequisicoes): ?>
                <div class="modal fade" id="edicao-requisicao" tabindex="-1" role="dialog" aria-labelledby="titulo-edicao">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <header class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
                                <h2 class="modal-title h4" id="titulo-edicao">Editar requisição</h2>
                            </header>
                            <div id="conteudo-edicao"></div>
                        </div>
                    </div>
                </div>
                <template id="formulario-edicao">
                    <?php
                    $editando = $edicaoEmModal = true;
                    require __DIR__ . '/formulario_requisicao.php';
                    ?>
                </template>
            <?php endif; ?>
            <footer class="text-right">
                <iframe src="https://www.wegia.org/software/footer/matPat.html" title="Logos de Material e Patrimônio" width="200" height="60" style="border:none;"></iframe>
            </footer>
        </main>
    </div>
</section>

<script src="<?= WWW ?>assets/vendor/jquery/jquery.min.js"></script>
<script src="<?= WWW ?>assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
<script src="<?= WWW ?>assets/vendor/bootstrap/js/bootstrap.js"></script>
<script src="<?= WWW ?>assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
<script src="<?= WWW ?>assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
<script src="<?= WWW ?>assets/vendor/nanoscroller/nanoscroller.js"></script>
<script src="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.custom.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.init.js"></script>
<script>
    $(function () {
        $('#header').load('<?= WWW ?>html/header.php');
        $('.menuu').load('<?= WWW ?>html/menu.php');
    });
</script>
<?php if (defined('API_BASE_URL')): ?>
<?php require ROOT . '/Functions/authenticatedRequest.php'; ?>
<?php if ($minhasRequisicoes): ?>
    <script src="<?= WWW ?>assets/vendor/select2/select2.js"></script>
    <script src="<?= WWW ?>assets/javascripts/formulario-requisicao.js"></script>
<?php endif; ?>
<script>
    const mensagem = document.getElementById('mensagem');
    const listagem = document.getElementById('listagem');
    const tabelas = new Map();
    const mensagensVazias = {
        pendentes: 'Nenhuma requisição pendente.',
        finalizadas: 'Nenhuma requisição finalizada.'
    };
    const statusRequisicao = {
        pendente: 'Pendente',
        concluida: 'Concluída',
        parcial: 'Parcial'
    };

    const urlRequisicoes = apiServer + 'matpat/requisicoes';
    const modal = $('#atendimento');
    const aviso = document.getElementById('mensagem-atendimento');
    const campos = document.getElementById('campos-atendimento');
    const itens = document.getElementById('itens-atendimento');
    const tipoSaida = document.getElementById('tipo-saida');
    const minhas = <?= $minhasRequisicoes ? 'true' : 'false' ?>;
    const caminhoMinhas = '/minhas';
    const entregar = document.getElementById('entregar');
    let idAberto = null;
    let consulta = 0;
    let abrirEdicao;

    if (minhas) {
        const modalEdicao = $('#edicao-requisicao').modal({show: false});
        const conteudoEdicao = document.getElementById('conteudo-edicao');
        const formularioEdicao = document.getElementById('formulario-edicao');
        let formularioAtual;
        let botaoEdicao;

        // O Select2 3 insere a busca fora do modal.
        modalEdicao.data('bs.modal').enforceFocus = () => {
            $(document).off('focusin.bs.modal').on('focusin.bs.modal', event => {
                if (!modalEdicao[0].contains(event.target) && !$(event.target).closest('#select2-drop').length) {
                    modalEdicao.trigger('focus');
                }
            });
        };

        modalEdicao.on('hide.bs.modal', event => {
            if (formularioAtual?.salvando()) {
                event.preventDefault();
            }
        });
        modalEdicao.on('hidden.bs.modal', () => {
            formularioAtual?.encerrar();
            formularioAtual = undefined;
            conteudoEdicao.replaceChildren();
            botaoEdicao?.focus();
        });

        abrirEdicao = (idRequisicao, botao) => {
            botaoEdicao = botao;
            document.getElementById('titulo-edicao').textContent = `Editar requisição #${idRequisicao}`;
            conteudoEdicao.replaceChildren(formularioEdicao.content.cloneNode(true));
            modalEdicao.modal('show');
            formularioAtual = iniciarFormularioRequisicao(conteudoEdicao, idRequisicao, async () => {
                modalEdicao.modal('hide');
                if (await carregarRequisicoes()) {
                    mensagem.className = 'alert alert-success';
                    mensagem.textContent = 'Requisição atualizada.';
                    mensagem.hidden = false;
                }
            });
        };
    }

    async function consultarRequisicoes(caminho = '', opcoes = {}) {
        const resposta = await authenticatedRequest(() => fetch(urlRequisicoes + caminho, {
            credentials: 'include',
            ...opcoes
        }));
        const corpo = await resposta.json();
        if (!resposta.ok) {
            throw new Error(corpo.error || 'Não foi possível concluir a operação.');
        }
        return corpo.data;
    }

    function exibirAviso(texto, tipo = 'info') {
        aviso.className = 'alert alert-' + tipo;
        aviso.textContent = texto;
        aviso.hidden = !texto;
    }

    function formatarDataEntrega(data) {
        return data ? data.split('-').reverse().join('/') : 'Não informada';
    }

    function formatarDataPedido(dataHora) {
        const partes = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}):\d{2}$/.exec(dataHora);
        return partes ? `${formatarDataEntrega(partes[1])} às ${partes[2]}` : dataHora;
    }

    async function abrirAtendimento(idRequisicao) {
        const atual = ++consulta;
        idAberto = idRequisicao;
        document.getElementById('titulo-atendimento').textContent = `Requisição #${idRequisicao}`;
        campos.hidden = true;
        entregar?.classList.add('hide');
        exibirAviso('Carregando produtos…');
        modal.modal('show');

        try {
            const dados = await consultarRequisicoes((minhas ? caminhoMinhas : '') + '/' + idRequisicao);
            if (atual !== consulta) {
                return;
            }

            const aberta = !minhas && dados.status === 'pendente';
            document.getElementById('data-entrega-atendimento').textContent = formatarDataEntrega(dados.data_entrega_desejada);
            itens.replaceChildren();
            for (const item of dados.itens) {
                const linha = itens.insertRow();
                linha.insertCell().textContent = item.descricao;
                linha.insertCell().textContent = item.descricao_unidade || '—';
                linha.insertCell().textContent = item.qtd_solicitada;
                const saldo = Math.max(0, Number(item.qtd_disponivel));
                linha.insertCell().textContent = saldo;
                linha.insertCell().textContent = item.qtd_estoque_destino ?? '—';
                const celula = linha.insertCell();
                if (aberta) {
                    const quantidade = document.createElement('input');
                    quantidade.type = 'number';
                    quantidade.className = 'form-control';
                    quantidade.required = true;
                    quantidade.min = 0;
                    quantidade.max = Math.min(saldo, Number(item.qtd_solicitada));
                    quantidade.value = quantidade.max;
                    quantidade.dataset.item = item.id_item_requisicao;
                    quantidade.setAttribute('aria-label', 'Quantidade entregue de ' + item.descricao);
                    celula.append(quantidade);
                } else {
                    celula.textContent = item.qtd_entregue ?? '—';
                }
            }

            tipoSaida.replaceChildren(new Option('Selecione', ''));
            (dados.tipos_saida ?? []).forEach(tipo => tipoSaida.add(new Option(tipo.descricao, tipo.id_tipo)));
            const escolherTipoSaida = aberta && dados.id_almoxarifado_destino == null;
            document.getElementById('grupo-tipo-saida').hidden = !escolherTipoSaida;
            tipoSaida.disabled = !escolherTipoSaida;
            campos.hidden = false;
            if (entregar) {
                entregar.classList.toggle('hide', !aberta);
                entregar.disabled = !aberta || campos.disabled;
            }
            exibirAviso('');
        } catch (erro) {
            if (atual === consulta) {
                exibirAviso(erro.message, 'danger');
            }
        }
    }

    async function enviarAtendimento(dados) {
        const atual = consulta;
        campos.disabled = entregar.disabled = true;
        exibirAviso('Salvando atendimento…');
        try {
            const resultado = await consultarRequisicoes(`/${idAberto}/atendimento`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(dados)
            });
            if (atual === consulta) {
                modal.modal('hide');
            }
            $('#header').load('<?= WWW ?>html/header.php');
            await carregarRequisicoes();
            mensagem.className = 'alert alert-success';
            const entrada = resultado.id_entrada ? ` Entrada nº ${resultado.id_entrada}.` : '';
            mensagem.textContent = `Entrega registrada. Saída nº ${resultado.id_saida}.${entrada} Status ${statusRequisicao[resultado.status]}.`;
            mensagem.hidden = false;
        } catch (erro) {
            if (atual === consulta) {
                exibirAviso(erro.message, 'danger');
            }
        } finally {
            campos.disabled = false;
            entregar.disabled = entregar.classList.contains('hide');
        }
    }

    document.getElementById('form-atendimento').addEventListener('submit', event => {
        event.preventDefault();
        if (!entregar || entregar.classList.contains('hide') || entregar.disabled) {
            return;
        }
        const quantidades = {};
        itens.querySelectorAll('[data-item]').forEach(input => quantidades[input.dataset.item] = Number(input.value));
        const dados = {acao: 'entregar', quantidades};
        if (!tipoSaida.disabled) {
            dados.id_tipo_saida = tipoSaida.value;
        }
        enviarAtendimento(dados);
    });
    modal.on('hidden.bs.modal', () => ++consulta);

    async function excluirRequisicao(idRequisicao, botao) {
        if (!window.confirm(`Excluir a requisição #${idRequisicao}?`)) {
            return;
        }

        botao.disabled = true;
        try {
            const resposta = await authenticatedRequest(() => fetch(urlRequisicoes + caminhoMinhas + '/' + idRequisicao, {
                method: 'DELETE',
                credentials: 'include'
            }));
            if (!resposta.ok) {
                const corpo = await resposta.json();
                throw new Error(corpo.error || 'Não foi possível excluir a requisição.');
            }

            await carregarRequisicoes();
            mensagem.className = 'alert alert-success';
            mensagem.textContent = 'Requisição excluída.';
            mensagem.hidden = false;
        } catch (erro) {
            mensagem.className = 'alert alert-danger';
            mensagem.textContent = erro.message;
            mensagem.hidden = false;
            botao.disabled = false;
        }
    }

    async function carregarRequisicoes() {
        try {
            const dados = await consultarRequisicoes(minhas ? caminhoMinhas : '');
            const linhas = {pendentes: [], finalizadas: []};
            for (const requisicao of dados) {
                const pendente = requisicao.status === 'pendente';
                const idRequisicao = requisicao.id_requisicao;
                const linha = document.createElement('tr');
                linhas[pendente ? 'pendentes' : 'finalizadas'].push(linha);
                const valores = [
                    `#${idRequisicao}`,
                    requisicao.nome_destino,
                    requisicao.descricao_almoxarifado,
                    requisicao.nome_solicitante || `Pessoa nº ${requisicao.id_solicitante}`,
                    requisicao.dataHora,
                    requisicao.data_entrega_desejada ?? '',
                    statusRequisicao[requisicao.status] || requisicao.status
                ];
                valores.forEach(valor => linha.insertCell().textContent = valor);
                const botao = document.createElement('button');
                botao.type = 'button';
                botao.className = 'btn btn-default btn-sm';
                botao.textContent = !minhas && pendente ? 'Atender' : 'Ver itens';
                botao.addEventListener('click', () => abrirAtendimento(idRequisicao));
                const acoes = document.createElement('div');
                acoes.className = 'acoes-requisicao';
                linha.insertCell().append(acoes);
                acoes.append(botao);
                if (minhas && requisicao.status === 'pendente') {
                    const editar = document.createElement('button');
                    editar.type = 'button';
                    editar.className = 'btn btn-default btn-sm';
                    editar.textContent = 'Editar';
                    editar.addEventListener('click', () => {
                        abrirEdicao(idRequisicao, editar);
                    });
                    const excluir = document.createElement('button');
                    excluir.type = 'button';
                    excluir.className = 'btn btn-danger btn-sm';
                    excluir.textContent = 'Excluir';
                    excluir.addEventListener('click', () => excluirRequisicao(idRequisicao, excluir));
                    acoes.append(editar, excluir);
                }
            }

            listagem.hidden = false;
            for (const [aba, registros] of Object.entries(linhas)) {
                if (!tabelas.has(aba)) {
                    tabelas.set(aba, $('#requisicoes-' + aba).DataTable({
                        pageLength: 10,
                        autoWidth: false,
                        dom: "<'row'<'col-sm-6'l><'col-sm-6'f>>rt<'row'<'col-sm-6'i><'col-sm-6'p>>",
                        order: [],
                        columnDefs: [
                            {
                                targets: 0,
                                type: 'num',
                                render: (data, tipo) => tipo === 'sort' ? Number(data.slice(1)) : data
                            },
                            {targets: 4, render: (data, tipo) => tipo === 'display' || tipo === 'filter' ? formatarDataPedido(data) : data},
                            {targets: 5, render: (data, tipo) => tipo === 'display' || tipo === 'filter' ? formatarDataEntrega(data) : data},
                            {targets: -1, orderable: false, searchable: false}
                        ],
                        language: {
                            emptyTable: mensagensVazias[aba],
                            zeroRecords: 'Nenhuma requisição encontrada.',
                            info: 'Exibindo _START_ a _END_ de _TOTAL_ requisições',
                            infoEmpty: 'Nenhuma requisição para exibir.',
                            infoFiltered: '(de _MAX_ no total)',
                            lengthMenu: 'Exibir _MENU_ por página',
                            search: 'Buscar'
                        }
                    }));
                }
                tabelas.get(aba).clear().rows.add(registros).draw();
            }
            mensagem.hidden = true;
            return true;
        } catch (erro) {
            listagem.hidden = true;
            mensagem.className = 'alert alert-danger';
            mensagem.textContent = erro.message;
            mensagem.hidden = false;
            return false;
        }
    }

    $(listagem).on('shown.bs.tab', 'a[data-toggle="tab"]', event => {
        tabelas.get(event.target.hash.slice(1))?.columns.adjust();
    });

    carregarRequisicoes();
    const idNotificado = new URLSearchParams(window.location.search).get('id');
    if (/^[1-9][0-9]{0,9}$/.test(idNotificado ?? '')) {
        abrirAtendimento(idNotificado);
    }
</script>
<?php endif; ?>
</body>
</html>
