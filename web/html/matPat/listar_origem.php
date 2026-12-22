<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE)
   iniciarSessaoWeb();

if (!isset($_SESSION['usuario'])) {
   header("Location: ../index.php");
   exit();
} else {
   session_regenerate_id();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';

require_once ROOT . '/service/PermissaoFornecedorService.php';
$permissaoFornecedor = new PermissaoFornecedorService();
if (!$permissaoFornecedor->permite((int) $_SESSION['id_pessoa'], 5)) {
    header('Location: ' . WWW . 'html/home.php?msg_c=' . urlencode(
        'Você não tem permissão para realizar esta ação em origens.'
    ));
    exit;
}
// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once ROOT . "/html/personalizacao_display.php";

require_once ROOT . '/classes/Csrf.php';

if (!isset($_SESSION['origem'])) {
   header('Location: ' . WWW . 'controle/control.php?metodo=listarTodos' . '&nomeClasse=OrigemControle' . '&nextPage=' . WWW . 'html/matPat/listar_origem.php');
   exit;
}

if (!isset($_SESSION['almoxarifado'])) {
   header('Location: ' . WWW . 'controle/control.php?metodo=listarTodos' . '&nomeClasse=AlmoxarifadoControle' . '&nextPage=' . WWW . 'html/matPat/listar_origem.php');
   exit;
}

if(isset($_SESSION['origem']) && isset($_SESSION['almoxarifado'])) {
   $origens = json_decode($_SESSION['origem'], true);
   $almoxarifados = json_decode($_SESSION['almoxarifado'], true);

   unset($_SESSION['origem']);
   unset($_SESSION['almoxarifado']);
}
?>
<!doctype html>
<html class="fixed">

<head>
   <!-- Basic -->
   <meta charset="UTF-8">
   <title>Origens</title>
   <!-- Mobile Metas -->
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <!-- Vendor CSS -->
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css" />
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css" />
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.css" />
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
   <!-- Specific Page Vendor CSS -->
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/select2/select2.css" />
   <link rel="stylesheet" href="<?= WWW ?>assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />
   <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
   <!-- Theme CSS -->
   <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme.css" />
   <!-- Skin CSS -->
   <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/skins/default.css" />
   <!-- Theme Custom CSS -->
   <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme-custom.css">
   <!-- Head Libs -->
   <script src="<?= WWW ?>assets/vendor/modernizr/modernizr.js"></script>
   <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
   <!-- Vendor -->
   <script src="<?= WWW ?>assets/vendor/jquery/jquery.min.js"></script>
   <script src="<?= WWW ?>assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
   <script src="<?= WWW ?>assets/vendor/bootstrap/js/bootstrap.js"></script>
   <script src="<?= WWW ?>assets/vendor/nanoscroller/nanoscroller.js"></script>
   <script src="<?= WWW ?>assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
   <script src="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.js"></script>
   <script src="<?= WWW ?>assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>
   <!-- javascript functions -->
   <script src="<?= WWW ?>Functions/onlyNumbers.js"></script>
   <script src="<?= WWW ?>Functions/onlyChars.js"></script>
   <script src="<?= WWW ?>Functions/enviar_dados.js"></script>
   <script src="<?= WWW ?>Functions/mascara.js"></script>
   <!-- jquery functions -->
   <script>
      var almoxarifados = <?= json_encode($almoxarifados) ?>;
      var origens = <?= json_encode($origens) ?>;

      function excluir(id) {
         if (!confirm('Deseja realmente excluir esta origem?')) {
            return;
         }

         $('#excluir_id_origem').val(id);
         $('#formExcluirOrigem').submit();
      }

      function abrirModalEditarOrigem(index, dados) {
         var origem = dados || origens[index];
         $('#erroEditarOrigem').hide().text('');

         $('#edit_id_origem').val(origem.id_origem);
         $('#edit_nome').val(origem.nome_origem || '');
         $('#edit_cnpj').val(origem.cnpj || '').trigger('input');
         $('#edit_cpf').val(origem.cpf || '').trigger('input');
         $('#edit_telefone').val(origem.telefone || '').trigger('input');
         $('#edit_inscricao_estadual').val(origem.inscricao_estadual || '');
         $('#edit_email').val(origem.email || '');
         $('#edit_cep').val(origem.cep || '').trigger('input');
         $('#edit_logradouro').val(origem.logradouro || '');
         $('#edit_numero').val(origem.numero || '');
         $('#edit_complemento').val(origem.complemento || '');
         $('#edit_bairro').val(origem.bairro || '');
         $('#edit_cidade').val(origem.cidade || '');
         $('#edit_uf').val(origem.uf || '');
         preencherCondicoesPagamento(document.getElementById('formEditarOrigem'), origem);


         exibirErroOrigem(document.getElementById('formEditarOrigem'), null, null);
         $('#edit_almoxarifados').empty();

         var almoxarifadosOrigem = (origem.almoxarifados || []).map(String);

         $.each(almoxarifados, function(i, almoxarifado) {
            var checkbox = $('<input>', {
               type: 'checkbox',
               name: 'almoxarifados[]',
               value: almoxarifado.id_almoxarifado
            }).prop('checked', almoxarifadosOrigem.includes(String(almoxarifado.id_almoxarifado)));
            var descricao = $('<span>').text(' ' + (almoxarifado.descricao_almoxarifado || ''));

            $('#edit_almoxarifados').append(
               $('<div>', {class: 'checkbox'}).append(
                  $('<label>').append(checkbox, descricao)
               )
            );
         });

         $('#modalEditarOrigem').modal('show');
      }

      $(function() {
         $('#formEditarOrigem').on('submit', function(event) {
            event.preventDefault();
            var form = $(this);
            var botao = form.find('button[type="submit"]');
            if (botao.prop('disabled')) return;
            botao.prop('disabled', true);
            $('#erroEditarOrigem').hide().text('');
            exibirErroOrigem(this, null, null);
            $.ajax({
               url: form.attr('action'),
               type: 'POST',
               dataType: 'json',
               data: form.serialize() + '&resposta=json'
            }).done(function(resposta) {
               if (resposta.destino) {
                  window.location.href = resposta.destino;
               } else {
                  $('#erroEditarOrigem').text('Não foi possível salvar. Tente novamente.').show();
               }
            }).fail(function(xhr) {
               var mensagem = xhr.responseJSON && xhr.responseJSON.mensagem;
               var campo = xhr.responseJSON && xhr.responseJSON.campo;
               exibirErroOrigem(form[0], campo, mensagem);
               $('#erroEditarOrigem').text(mensagem || 'Não foi possível salvar. Verifique sua conexão e tente novamente.').show();
            }).always(function() {
               botao.prop('disabled', false);
            });
         });

         $.each(origens, function(i, item) {
            $('#tabela')
               .append($('<tr />')
                  .append($('<td />').text(item.nome_origem || ''))
                  .append($('<td />').text(item.cnpj || ''))
                  .append($('<td />').text(item.cpf || ''))
                  .append($('<td />').text(item.telefone || ''))
                  .append($('<td />')
                     .html(
                        '<i class="fas fa-edit" style="cursor:pointer; margin-right:10px;" onclick="abrirModalEditarOrigem(' + i + ')"></i>' +
                        '<i class="fas fa-trash-alt" style="cursor:pointer;" onclick="excluir(' + item.id_origem + ')"></i>'
                     )
                  )
               );
         });

         $("#header").load("<?= WWW ?>html/header.php");
         $(".menuu").load("<?= WWW ?>html/menu.php");
      });
</script>
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/processo-compra.css">
   <style>
      #datatable-default {
         table-layout: fixed;
         width: 100%;
      }
      #datatable-default td {
         overflow-wrap: anywhere;
         word-wrap: break-word;
      }
   </style>
</head>

<body class="processo-compra">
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
               <h2>Informações</h2>
               <div class="right-wrapper pull-right">
                  <ol class="breadcrumbs">
                     <li>
                        <a href="<?= WWW ?>html/home.php">
                           <i class="fa fa-home"></i>
                        </a>
                     </li>
                     <li><span>Informações de origens</span></li>
                  </ol>
                  <a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
               </div>
            </header>
            <!-- start: page -->
            <section class="panel">
               <header class="panel-heading">
                  <div class="panel-actions">
                     <a href="#" class="fa fa-caret-down"></a>
                  </div>
                  <h2 class="panel-title">Origens</h2>
               </header>
               <div class="panel-body">
                  <?php if (isset($_SESSION['msg'])): ?>
                     <div class="alert <?= ($_SESSION['flag'] ?? '') === 'error' ? 'alert-danger' : 'alert-success' ?>" role="alert">
                        <?= htmlspecialchars($_SESSION['msg'], ENT_QUOTES, 'UTF-8') ?>
                     </div>
                     <?php unset($_SESSION['msg'], $_SESSION['flag']); ?>
                  <?php endif; ?>
                  <div style="margin-bottom: 15px;">
                     <a
                           href="<?= WWW ?>html/matPat/cadastro_doador.php?origem=lista_origem"
                           class="btn btn-primary"
                     >
                           <i class="fa fa-plus"></i>
                           Cadastrar origem
                     </a>
                  </div>
                  <div class="tabela-compras">
                     <table class="table table-bordered table-striped mb-none" id="datatable-default">
                     <thead>
                        <tr>
                           <th>Pessoa/Empresa</th>
                           <th>CNPJ</th>
                           <th>CPF</th>
                           <th>Telefone</th>
                           <th>Ação</th>
                        </tr>
                     </thead>
                     <tbody id="tabela">
                     </tbody>
                  </table>
                            </div>
               </div>
               <br>
            </section>
         </section>

         <form
            id="formExcluirOrigem"
            method="post"
            action="<?= WWW ?>controle/control.php"
            style="display: none;"
         >
            <input type="hidden" name="nomeClasse" value="OrigemControle">
            <input type="hidden" name="metodo" value="excluir">
            <input type="hidden" name="id_origem" id="excluir_id_origem">

            <?= Csrf::inputField() ?>
         </form>

         <div class="modal fade" id="modalEditarOrigem" tabindex="-1" role="dialog" aria-labelledby="modalEditarOrigemLabel">
            <div class="modal-dialog" role="document">
               <div class="modal-content">
                  <form id="formEditarOrigem" method="post" action="<?= WWW ?>controle/control.php">
                     <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                           <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="modalEditarOrigemLabel">Editar origem</h4>
                     </div>

                     <div class="modal-body">
                        <div id="erroEditarOrigem" class="alert alert-danger" role="alert" style="display: none;"></div>
                        <input type="hidden" name="nomeClasse" value="OrigemControle">
                        <input type="hidden" name="metodo" value="alterar">
                        <input type="hidden" name="id_origem" id="edit_id_origem">

                        <?= Csrf::inputField() ?>

                        <div class="form-group">
                           <label>CNPJ</label>
                           <p class="help-block">Comece pelo CNPJ para preencher os campos vazios automaticamente.</p>
                           <input maxlength="18" type="text" class="form-control" name="cnpj" id="edit_cnpj" aria-describedby="edit-cnpj-status">
                           <small id="edit-cnpj-status" role="status" aria-live="polite"></small>
                        </div>

                        <div class="form-group">
                           <label>CPF</label>
                           <input maxlength="14" type="text" class="form-control" name="cpf" id="edit_cpf">
                        </div>

                        <div class="form-group">
                           <label>Nome / Razão social</label>
                           <input type="text" class="form-control" name="nome" id="edit_nome" maxlength="100" required>
                        </div>

                        <div class="form-group">
                           <label>Telefone</label>
                           <input maxlength="16" type="text" class="form-control" name="telefone" id="edit_telefone">
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="row">
                                    <div class="col-sm-4">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_inscricao_estadual">Inscrição estadual</label>
                                            <input type="text" class="form-control" name="inscricao_estadual" id="edit_inscricao_estadual" maxlength="30">
                                        </div>
                                    </div>
                                    <div class="col-sm-8">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_email">E-mail</label>
                                            <input type="email" class="form-control" name="email" id="edit_email" maxlength="254">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-3">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_cep">CEP</label>
                                            <input type="text" class="form-control" name="cep" id="edit_cep" maxlength="9" placeholder="00000-000" pattern="[0-9]{5}-?[0-9]{3}" inputmode="numeric">
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_logradouro">Logradouro</label>
                                            <input type="text" class="form-control" name="logradouro" id="edit_logradouro" maxlength="255">
                                        </div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_numero">Número</label>
                                            <input type="text" class="form-control" name="numero" inputmode="numeric" pattern="[0-9]+" title="Informe apenas números." oninput="this.value = this.value.replace(/[^0-9]/g, '')" id="edit_numero" maxlength="20">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_complemento">Complemento</label>
                                            <input type="text" class="form-control" name="complemento" id="edit_complemento" maxlength="100">
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_bairro">Bairro</label>
                                            <input type="text" class="form-control" name="bairro" id="edit_bairro" maxlength="100">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-9">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_cidade">Cidade</label>
                                            <input type="text" class="form-control" name="cidade" id="edit_cidade" maxlength="100">
                                        </div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                            <label for="edit_uf">UF</label>
                                            <input type="text" class="form-control" name="uf" id="edit_uf" maxlength="2" pattern="AC|AL|AP|AM|BA|CE|DF|ES|GO|MA|MT|MS|MG|PA|PB|PR|PE|PI|RJ|RN|RS|RO|RR|SC|SP|SE|TO" title="Informe uma UF válida, por exemplo: SP, RJ ou MG.">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php
                        $prefixoPagamento = 'edit_';
                        $dadosPagamento = [];
                        require __DIR__ . '/condicoes_pagamento.php';
                        ?>
                        <div class="form-group">
                           <label>Almoxarifados relacionados</label>
                           <div id="edit_almoxarifados"></div>
                        </div>
                     </div>

                     <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar alterações</button>
                     </div>
                  </form>
               </div>
            </div>
         </div>

         <!-- end: page -->
         <!-- Specific Page Vendor -->
         <script src="<?= WWW ?>assets/vendor/select2/select2.js"></script>
         <script src="<?= WWW ?>assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
         <script src="<?= WWW ?>assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
         <script src="<?= WWW ?>assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
         <!-- Theme Base, Components and Settings -->
         <script src="<?= WWW ?>assets/javascripts/theme.js"></script>
         <!-- Theme Custom -->
         <script src="<?= WWW ?>assets/javascripts/theme.custom.js"></script>
         <!-- Theme Initialization Files -->
         <script src="<?= WWW ?>assets/javascripts/theme.init.js"></script>
         <!-- Examples -->
         <script src="<?= WWW ?>assets/javascripts/tables/examples.datatables.default.js"></script>
         <script src="<?= WWW ?>assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
         <script src="<?= WWW ?>assets/javascripts/tables/examples.datatables.tabletools.js"></script>
         <script>
            $(function () {
               const tabela = $('#datatable-default');

               if (
                  tabela.length &&
                  !tabela.parent().hasClass('tabela-scroll')
               ) {
                     tabela.wrap(
                        '<div class="tabela-scroll" ' +
                        'role="region" ' +
                        'aria-label="Lista de origens" ' +
                        'tabindex="0"></div>'
                     );
               }
            });
</script>
    <script src="<?= WWW ?>Functions/origem_autopreenchimento.js"></script>
    <script>
        configurarAutopreenchimento({
            prefixo: 'edit_',
            statusCnpj: 'edit-cnpj-status',
            modal: '#modalEditarOrigem'
        });
    </script>
         <div align="right">
            <iframe src="https://www.wegia.org/software/footer/matPat.html" width="200" height="60" style="border:none;"></iframe>
         </div>
</body>

</html>
