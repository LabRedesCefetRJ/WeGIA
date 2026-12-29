<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: ../index.php");
    exit();
} else {
    session_regenerate_id();
}

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);

if (!$id_pessoa || $id_pessoa < 1) {
    http_response_code(400);
    echo json_encode(['erro' => 'O id do usuário é inválido.']);
    exit();
}


require_once '../permissao/permissao.php';
permissao($id_pessoa, 14, 3);

if (!isset($_GET['id'])) {
    header("Location: processo_aceitacao.php");
    exit();
}

$idProcesso = (int)$_GET['id'];

require_once '../../dao/Conexao.php';
require_once '../../dao/PaEtapaDAO.php';
require_once '../../dao/PaStatusDAO.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once '../../dao/ProcessoAceitacaoDAO.php';
require_once '../../dao/EtapaArquivoDAO.php';
require_once "../personalizacao_display.php";

$pdo         = Conexao::connect();
$etapaDAO    = new PaEtapaDAO($pdo);
$statusDAO   = new PaStatusDAO($pdo);
$procDAO     = new ProcessoAceitacaoDAO($pdo);
$arqEtapaDAO = new EtapaArquivoDAO($pdo);

$etapas    = $etapaDAO->listarPorProcesso($idProcesso);
$statuses  = $statusDAO->listarTodos();
$processo  = $procDAO->buscarResumoPorId($idProcesso);

$nomeCompleto     = $processo ? ($processo['nome'] . ' ' . $processo['sobrenome']) : ('Processo #' . $idProcesso);
$processoStatusId = isset($processo['id_status']) ? (int)$processo['id_status'] : null;

$msg   = $_SESSION['msg'] ?? '';
$error = $_SESSION['mensagem_erro'] ?? '';
unset($_SESSION['msg'], $_SESSION['mensagem_erro']);
?>


<!doctype html>
<html class="fixed">

<head>

    <!-- Basic -->
    <meta charset="UTF-8">

    <title>Etapas do Processo</title>

    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
    <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
    <link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
    <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">

    <!-- Specific Page Vendor CSS -->
    <link rel="stylesheet" href="../../assets/vendor/select2/select2.css" />
    <link rel="stylesheet" href="../../assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />

    <!-- Theme CSS -->
    <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />

    <!-- Skin CSS -->
    <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />

    <!-- Theme Custom CSS -->
    <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">

    <!-- Head Libs -->
    <script src="../../assets/vendor/modernizr/modernizr.js"></script>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">

    <!-- Vendor -->
    <script src="../../assets/vendor/jquery/jquery.min.js"></script>
    <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
    <script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
    <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
    <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
    <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
    <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>

    <!-- Specific Page Vendor -->
    <script src="../../assets/vendor/jquery-autosize/jquery.autosize.js"></script>

    <!-- Theme Base, Components and Settings -->
    <script src="../../assets/javascripts/theme.js"></script>

    <!-- Theme Custom -->
    <script src="../../assets/javascripts/theme.custom.js"></script>

    <!-- Theme Initialization Files -->
    <script src="../../assets/javascripts/theme.init.js"></script>

    <!-- javascript functions -->
    <script src="../../Functions/onlyNumbers.js"></script>
    <script src="../../Functions/onlyChars.js"></script>
    <script src="../../Functions/enviar_dados.js"></script>
    <script src="../../Functions/mascara.js"></script>
    <!-- jquery functions -->
    <script>
        $(function() {
            $("#header").load("../header.php");
            $(".menuu").load("../menu.php");
        });
    </script>

    <style>
        .btn-gray-dark {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: #fff !important;
        }

        .btn-gray-dark:hover {
            background-color: #5a6268 !important;
            border-color: #545b62 !important;
        }
    </style>
</head>

<body>
    <?php // Token usado pelo "+" de status (cadastro_rapido.js) ?>
    <?= Csrf::inputField() ?>
    <section class="body">
        <!-- start: header -->
        <div id="header"></div>
        <!-- end: header -->
        <div class="inner-wrapper">
            <!-- start: sidebar -->
            <aside id="sidebar-left" class="sidebar-left menuu"></aside>

            <!-- end: sidebar -->
            <section role="main" class="content-body">
                <header class="page-header">
                    <h2>Etapas do processo</h2>

                    <div class="right-wrapper pull-right">
                        <ol class="breadcrumbs">
                            <li><a href="../index.php"> <i class="fa fa-home"></i>
                                </a></li>
                            <li><span>Etapas do processo</span></li>
                        </ol>

                        <a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
                    </div>
                </header>

                <!-- start: page -->
                <?php if ($msg): ?>
                    <div class="alert alert-success alert-block">
                        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                        <p><?= htmlspecialchars($msg) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-block">
                        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                        <p><?= htmlspecialchars($error) ?></p>
                    </div>
                <?php endif; ?>


                <div class="d-flex align-items-center" style="margin-bottom: 15px;">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalNovaEtapa">
                        Cadastrar Etapas
                    </button>
                </div>

                <section class="panel panel-primary">
                    <header class="panel-heading">
                        <h2 class="panel-title">Etapas do Processo de <?= htmlspecialchars($nomeCompleto) ?></h2>
                    </header>
                    <div class="panel-body">
                        <?php if (empty($etapas)): ?>
                            <div class="alert alert-warning">
                                Nenhuma etapa cadastrada para este processo.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Data de Início</th>
                                            <th>Data de Conclusão</th>
                                            <th>Status</th>
                                            <th>Titulo</th>
                                            <th>Descrição</th>
                                            <th>Arquivos</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($etapas as $etapa): ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($etapa['data_inicio'])) ?></td>
                                                <td>
                                                    <?php
                                                    if (!empty($etapa['data_fim'])) {
                                                        echo date('d/m/Y', strtotime($etapa['data_fim']));
                                                    } else {
                                                        echo 'Em andamento';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?= htmlspecialchars($etapa['status_nome']) ?></td>
                                                <td><?= htmlspecialchars($etapa['titulo']) ?></td>
                                                <td style="max-width: 150px;"><?= nl2br(htmlspecialchars(html_entity_decode($etapa['descricao'], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8')) ?></td>
                                                <td>
                                                    <button type="button"
                                                        class="btn btn-xs btn-info btn-arquivos-etapa"
                                                        data-toggle="modal"
                                                        data-target="#modalArquivosEtapa"
                                                        data-id_etapa="<?= (int)$etapa['id'] ?>"
                                                        data-id_processo="<?= (int)$idProcesso ?>">
                                                        <i class="fa fa-paperclip"></i> Gerenciar Arquivos
                                                    </button>

                                                    <?php
                                                    try {
                                                        $arquivosEtapa = $etapaDAO->getNomeArquivos($etapa['id']);
                                                        $nomes = [];

                                                        foreach ($arquivosEtapa as $arquivo) {
                                                            $nomes[] = $arquivo['arquivo_nome'];
                                                        }

                                                        $listaArquivos = implode(', ', $nomes);

                                                        $quantidade = is_array($arquivosEtapa) ? count($arquivosEtapa) : 0;

                                                        $quantidadeTexto = $quantidade === 1 ? "$quantidade Item" : "$quantidade Itens";

                                                        echo "<span class=\"badge\" title=\"$listaArquivos\">$quantidadeTexto</span>";
                                                    } catch (Exception $e) {
                                                        echo '<span class="badge">Falha ao buscar informações</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-xs btn-primary btn-editar-etapa"
                                                        data-toggle="modal"
                                                        data-target="#modalEditarEtapa"
                                                        data-id="<?= (int)$etapa['id'] ?>"
                                                        data-titulo="<?= htmlspecialchars($etapa['titulo'], ENT_QUOTES) ?>"
                                                        data-descricao="<?= htmlspecialchars($etapa['descricao'], ENT_QUOTES) ?>"
                                                        data-datafim="<?= htmlspecialchars($etapa['data_fim'] ?? '', ENT_QUOTES) ?>"
                                                        data-status="<?= (int)$etapa['id_status'] ?>">
                                                        <i class="fa fa-edit"></i> Editar
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <div class="modal fade" id="modalNovaEtapa" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <form method="post" action="../../controle/control.php" enctype="multipart/form-data" class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Nova Etapa</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <p>Campos marcados com <span class="obrig">*</span> são obrigatórios.</p>

                                <input type="hidden" name="nomeClasse" value="EtapaProcessoControle">
                                <input type="hidden" name="metodo" value="salvar">
                                <input type="hidden" name="id_processo" value="<?= (int)$idProcesso ?>">

                                <div class="form-group">
                                    <label>Título<span class="obrig">*</span></label>
                                    <input type="text" name="titulo" required class="form-control" placeholder="Insira aqui o título da sua etapa...">
                                </div>

                                <div class="form-group">
                                    <label>Status <span class="obrig">*</span></label>

                                    <button type="button" onclick="adicionar_status(this)" class="btn btn-link p-0">
                                        <i class="fa fa-plus"></i>
                                    </button>

                                    <select name="id_status" class="form-control select-status-processo" required>
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= (int)$st['id'] ?>"><?= htmlspecialchars($st['descricao']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Data de Início <span class="obrig">*</span></label>
                                    <input type="date" name="data_inicio" class="form-control" required value="<?= date('Y-m-d') ?>">
                                </div>

                                <div class="form-group">
                                    <label>Data de Conclusão</label>
                                    <input type="date" name="data_fim" class="form-control">
                                </div>

                                <div class="form-group">
                                    <label>Descrição</label>
                                    <textarea class="form-control" rows="5" name="descricao"></textarea>
                                </div>

                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-success">Salvar Etapa</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="modal fade" id="modalEditarEtapa" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <form method="post" action="../../controle/control.php" class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Editar Etapa</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="nomeClasse" value="EtapaProcessoControle">

                                <input type="hidden" name="id_processo" id="edit_id_processo" value="<?= (int)$idProcesso ?>">
                                <input type="hidden" name="id_etapa" id="edit_id_etapa">

                                <div class="form-group">
                                    <label>Título</label>
                                    <input type="text" name="titulo" id="edit_titulo" required class="form-control" placeholder="Insira aqui o título da sua etapa...">
                                </div>

                                <div class="form-group">
                                    <label>Status</label>

                                    <button type="button" onclick="adicionar_status(this)" class="btn btn-link p-0">
                                        <i class="fa fa-plus"></i>
                                    </button>

                                    <select name="id_status" id="edit_id_status" class="form-control select-status-processo">
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= (int)$st['id'] ?>"><?= htmlspecialchars($st['descricao']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Data de Conclusão</label>
                                    <input type="date" name="data_fim" id="edit_data_fim" class="form-control">
                                </div>

                                <div class="form-group">
                                    <label>Descrição</label>
                                    <textarea class="form-control" rows="5" name="descricao" id="edit_descricao"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">

                                <button type="submit"
                                    name="metodo"
                                    value="excluir"
                                    class="btn btn-danger"
                                    onclick="return confirm('Tem certeza que deseja excluir esta etapa?');">
                                    Excluir
                                </button>

                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>


                                <button type="submit"
                                    name="metodo"
                                    value="atualizar"
                                    class="btn btn-success">
                                    Salvar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>


                <div class="modal fade" id="modalArquivosEtapa" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Arquivos da Etapa</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div id="lista-arquivos-etapa"></div>

                                <hr>
                                <form method="post" action="../../controle/control.php"
                                    enctype="multipart/form-data">
                                    <input type="hidden" name="nomeClasse" value="ArquivoEtapaControle">
                                    <input type="hidden" name="metodo" value="upload">
                                    <input type="hidden" name="alvo" value="etapa">
                                    <input type="hidden" name="id_processo" value="<?= (int)$idProcesso ?>">
                                    <input type="hidden" id="upload_id_etapa" name="id_etapa" value="">
                                    <p>Permitido envio de até <?= ini_get('upload_max_filesize') ?> de tamanho por documento.</p>
                                    <input type="file" name="arquivo" class="form-control-file" />
                                    <button type="submit" class="btn btn-primary" onclick="return verificaTipoProcesso(event)" style="margin-top: 10px;">
                                        <i class="fa fa-upload"></i> Anexar arquivo
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </section>
        </div>
    </section>
    <!-- end: page -->

    <!-- Vendor -->
    <script src="../../assets/vendor/select2/select2.js"></script>
    <script src="../../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
    <script src="../../assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
    <script src="../../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>

    <!-- Theme Base, Components and Settings -->
    <script src="../../assets/javascripts/theme.js"></script>

    <!-- Theme Custom -->
    <script src="../../assets/javascripts/theme.custom.js"></script>

    <!-- Theme Initialization Files -->
    <script src="../../assets/javascripts/theme.init.js"></script>


    <!-- Examples -->
    <script src="../../assets/javascripts/tables/examples.datatables.default.js"></script>
    <script src="../../assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
    <script src="../../assets/javascripts/tables/examples.datatables.tabletools.js"></script>

    <div align="right">
        <iframe src="https://www.wegia.org/software/footer/pessoa.html" width="200" height="60" style="border:none;"></iframe>
    </div>

    <style type="text/css">
        .obrig {
            color: #ff0000;
        }
    </style>

    <script>
        $(function() {
            function decodeHtml(html) {
                return $('<textarea/>').html(html).text();
            }

            $('.btn-editar-etapa').on('click', function() {
                var btn = $(this);
                $('#edit_id_etapa').val(btn.data('id'));
                $('#edit_descricao').val(decodeHtml(btn.data('descricao')));
                $('#edit_data_fim').val(btn.data('datafim'));
                $('#edit_id_status').val(btn.data('status'));
                $('#edit_titulo').val(btn.data('titulo'));
            });

            $('.btn-arquivos-etapa').on('click', function() {
                var idEtapa = $(this).data('id_etapa');
                var idProcesso = $(this).data('id_processo');
                $('#upload_id_etapa').val(idEtapa);
                $('#lista-arquivos-etapa').load('lista_arquivos_etapa.php?id_etapa=' + idEtapa + '&id_processo=' + idProcesso);
            });
        });

        function onlyNumbers(evt) {
            var charCode = (evt.which) ? evt.which : evt.keyCode;
            if (charCode > 31 && (charCode < 48 || charCode > 57)) {
                return false;
            }
            return true;
        }
    </script>

    <script src="../../Functions/pa_status.js"></script>
    <script src="../../Functions/cadastro_rapido.js"></script>
</body>

</html>