<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE) {
	iniciarSessaoWeb();
}

if (!isset($_SESSION['usuario'])) {
	header("Location: ../index.php");
	exit();
} else {
	session_regenerate_id();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';

permissao($_SESSION['id_pessoa'], 21, 5);

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once ROOT . "/html/personalizacao_display.php";

?>

<!doctype html>
<html class="fixed">

<head>
	<?php
	include_once ROOT . '/dao/Conexao.php';
	include_once ROOT . '/dao/AlmoxarifadoDAO.php';

	$tipo = $_GET['tipo'] ?? 'ativo';
	$tipo = in_array($tipo, ['ativo', 'arquivado'], true) ? $tipo : 'ativo';

	if (!isset($_SESSION['almoxarifado'])) {
		if ($tipo === 'arquivado') {
			header('Location: ' . WWW . 'controle/control.php?metodo=listarArquivados&nomeClasse=AlmoxarifadoControle');
		} else {
			header('Location: ' . WWW . 'controle/control.php?metodo=listarTodos&nomeClasse=AlmoxarifadoControle&nextPage=' . WWW . 'html/matPat/listar_almox.php');
		}

		exit;
	}
	
	if (isset($_SESSION['almoxarifado'])) {
		$almoxarifado = $_SESSION['almoxarifado'];
		unset($_SESSION['almoxarifado']);
	}
	?>
	<!-- Basic -->
	<meta charset="UTF-8">

	<title>Informações</title>

	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<!-- Vendor CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">

	<!-- Specific Page Vendor CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/select2/select2.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />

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

	<!-- Specific Page Vendor -->
	<script src="<?= WWW ?>assets/vendor/jquery-autosize/jquery.autosize.js"></script>

	<!-- Theme Base, Components and Settings -->
	<script src="<?= WWW ?>assets/javascripts/theme.js"></script>

	<!-- Theme Custom -->
	<script src="<?= WWW ?>assets/javascripts/theme.custom.js"></script>

	<!-- Theme Initialization Files -->
	<script src="<?= WWW ?>assets/javascripts/theme.init.js"></script>

	<!-- javascript functions -->
	<script src="<?= WWW ?>Functions/onlyNumbers.js"></script>
	<script src="<?= WWW ?>Functions/onlyChars.js"></script>
	<script src="<?= WWW ?>Functions/enviar_dados.js"></script>
	<script src="<?= WWW ?>Functions/mascara.js"></script>

	<!-- jquery functions -->
	<script>
		$(function() {
			$("#header").load("../header.php");
			$(".menuu").load("../menu.php");
		});

		$(function() {
			$(document).on('click', '.btn-edit-almox', function() {
				var id = $(this).data('id');
				var descricao = $(this).data('descricao');

				$('#modal-id-almoxarifado').val(id);
				$('#modal-descricao-almoxarifado').val(descricao);
				$('#modalEditarAlmoxarifado').modal('show');
			});
		});
	</script>

</head>

<body>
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
							<li><span>Informações Almoxarifado</span></li>
						</ol>

						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<!-- start: page -->
				<?php if (isset($_SESSION['sucesso_almoxarifado'])): ?>
					<div class="alert alert-success" role="alert">
						<?= htmlspecialchars($_SESSION['sucesso_almoxarifado'], ENT_QUOTES, 'UTF-8') ?>
					</div>
					<?php unset($_SESSION['sucesso_almoxarifado']); ?>
				<?php endif; ?>

				<section class="panel">
					<header class="panel-heading">

						<h2 class="panel-title">Almoxarifado</h2>
					</header>
					<div class="panel-body">
						<div style="margin-bottom: 15px;">
							<a href="listar_almox.php?tipo=ativo"
								class="btn btn-default <?= $tipo === 'ativo' ? 'active' : ''?>">
								Ativos
							</a>

							<a href="listar_almox.php?tipo=arquivado"
								class="btn btn-default <?= $tipo === 'arquivado' ? 'active' : ''?>">
								Arquivados
							</a>
						</div>
						<?php if(isset($_SESSION['erro'])): ?>
							<div style="
								background:#fff3cd;
								border:1px solid #ffeeba;
								padding:15px;
								margin-bottom:15px;
								border-radius:5px;">
								<strong>Atenção:</strong><br>
								<?= $_SESSION['erro'] ?><br><br>

								<form method="POST" action="<?= WWW ?>controle/control.php" style="display:inline;">
									<input type="hidden" name="metodo" value="arquivar">
        							<input type="hidden" name="nomeClasse" value="AlmoxarifadoControle">
        							<input type="hidden" name="id_almoxarifado" value="<?= $_SESSION['id_arquivar'] ?>">
									<?= Csrf::inputField() ?>

									<button style="background:#007bff;color:white;border:none;padding:5px 10px;">
										Arquivar
									</button>
								</form>

								<form method="GET" action="listar_almox.php" style="display:inline;">
									<button style="background:#6c757d;color:white;border:none;padding:5px 10px;">
										Cancelar
									</button>
								</form>
							</div>
						<?php unset($_SESSION['erro']);
						unset($_SESSION['id_arquivar']);
						endif?>
						<table class="table table-bordered table-striped mb-none" id="datatable-default">
							<thead>
								<tr>
									<th>nome</th>
									<th>ação</th>
								</tr>
							</thead>
							<tbody id="tabela">
								<?php foreach(json_decode($almoxarifado, true) as $item):?>
									<tr>
										<td><?= htmlspecialchars($item['descricao_almoxarifado']) ?></td>
										<td>
											<?php if ($tipo==='ativo'):?>
												<form method="POST" action="<?= WWW ?>controle/control.php" style="display:inline;" onsubmit="return confirm('Deseja excluir este almoxarifado?');">
        											<input type="hidden" name="metodo" value="excluir">
        											<input type="hidden" name="nomeClasse" value="AlmoxarifadoControle">
        											<input type="hidden" name="id_almoxarifado" value="<?= (int)$item['id_almoxarifado'] ?>">
        											<?= Csrf::inputField() ?>
        											<button type="submit" style="border:none;background:none;cursor:pointer;" title="Excluir">
            											<i class="fas fa-trash-alt"></i>
        											</button>
    											</form>

												<form method="POST" action="<?= WWW ?>controle/control.php" style="display:inline;" onsubmit="return confirm('Deseja arquivar este almoxarifado?');">
													<input type="hidden" name="metodo" value="arquivar">
        											<input type="hidden" name="nomeClasse" value="AlmoxarifadoControle">
        											<input type="hidden" name="id_almoxarifado" value="<?= (int)$item['id_almoxarifado'] ?>">
													<?= Csrf::inputField() ?>
													<button title="Arquivar" style="border:none;background:none;cursor:pointer;"><i class="fa-solid fa-folder"></i></button>
												</form>

    											<button
													type="button"
        											class="btn-edit-almox" data-id="<?= (int)$item['id_almoxarifado'] ?>" data-descricao="<?= htmlspecialchars($item['descricao_almoxarifado'], ENT_QUOTES) ?>"
        											style="border:none;background:none;cursor:pointer;"
        											title="Editar"
    											>
        											<i class="fas fa-pencil-alt"></i>
    											</button>

												<a href="<?= WWW ?>controle/control.php?nomeClasse=EstoqueControle&metodo=listarProdutosPorAlmoxarifadoComLimite&id_almoxarifado=<?= (int)$item['id_almoxarifado']?>"
													title="Limites de estoque"
													style="margin-left:8px;">
													<button type="button" style="border:none;background:none;cursor:pointer;">
														<i class="fas fa-boxes" style="color: rgb(110,110,110);"></i>
													</button>
												</a>

											<?php else: ?>
												<form method="POST" action="<?= WWW ?>controle/control.php" style="display:inline;">
													<input type="hidden" name="metodo" value="desarquivar">
													<input type="hidden" name="nomeClasse" value="AlmoxarifadoControle">
													<input type="hidden" name="id_almoxarifado" value="<?= (int)$item['id_almoxarifado'] ?>">
													<?= Csrf::inputField() ?>
													<button title="Restaurar" style="border:none;background:none;cursor:pointer;"><i class="fa-solid fa-folder-open"></i></button>
												</form>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>

                        <div class="modal fade" id="modalEditarAlmoxarifado" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <form method="POST" action="<?= WWW ?>controle/control.php" class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Editar Almoxarifado</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="nomeClasse" value="AlmoxarifadoControle">
                                        <input type="hidden" name="metodo" value="alterarAlmoxarifado">
                                        <input type="hidden" name="id_almoxarifado" id="modal-id-almoxarifado">

                                        <div class="form-group">
                                            <label for="modal-descricao-almoxarifado">Nome do Almoxarifado</label>
                                            <input type="text" class="form-control" name="descricao_almoxarifado" id="modal-descricao-almoxarifado" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-primary">Salvar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
				</section>
				<!-- end: page -->

				<!-- Vendor -->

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
				<div align="right">
					<iframe src="https://www.wegia.org/software/footer/matPat.html" width="200" height="60" style="border:none;"></iframe>
				</div>
</body>

</html>