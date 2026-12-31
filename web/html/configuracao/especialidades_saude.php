<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if (session_status() === PHP_SESSION_NONE)
	iniciarSessaoWeb();

if (!isset($_SESSION['usuario'])) {
	header("Location: ../../index.php");
	exit();
} else {
	session_regenerate_id();
}

// Inclui display de Campos
require_once "../personalizacao_display.php";

require_once '../permissao/permissao.php';
require_once '../../Functions/permissoes_sessao.php';
require_once '../../classes/Csrf.php';
permissao($_SESSION['id_pessoa'], 9, 5);
$podeGerenciarEspecialidades = usuarioTemRecurso(9, 7);
?>
<!doctype html>
<html class="fixed">

<head>
	<!-- Basic -->
	<meta charset="UTF-8">

	<title>Especialidades de Saúde</title>

	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<!-- Web Fonts  -->
	<link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">

	<!-- Vendor CSS -->
	<link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<link rel="stylesheet" href="../../assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />

	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon">

	<!-- Theme CSS -->
	<link rel="stylesheet" href="../../assets/stylesheets/theme.css" />

	<!-- Skin CSS -->
	<link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />

	<!-- Head Libs -->
	<script src="../../assets/vendor/modernizr/modernizr.js"></script>

	<!-- Vendor -->
	<script src="../../assets/vendor/jquery/jquery.min.js"></script>
	<script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
	<script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
	<script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>

	<style>
		#especialidades { width: 100%; }
		#especialidades th, #especialidades td:first-child {
			white-space: normal;
			overflow-wrap: anywhere;
		}
		@media (min-width: 992px) {
			#especialidades { table-layout: fixed; }
			#especialidades th:nth-child(2) { width: 20%; }
			#especialidades th:nth-child(3) { width: 15%; }
			#especialidades_wrapper .datatables-header {
				display: flex;
				align-items: center;
			}
		}
	</style>
</head>

<body>
	<section class="body">
		<div id="header"><?php include '../header.php'; ?></div>
		<!-- end: header -->
		<div class="inner-wrapper">
			<!-- start: sidebar -->
			<aside id="sidebar-left" class="sidebar-left menuu"><?php include '../menu.php'; ?></aside>
			<!-- end: sidebar -->
			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Especialidades de Saúde</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li>
								<a href="../home.php">
									<i class="fa fa-home"></i>
								</a>
							</li>
							<li><span>Páginas</span></li>
							<li><span>Configurações</span></li>
							<li><span>Especialidades de Saúde</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>
				<div id="feedback-especialidades" role="status" hidden></div>
				<section class="panel">
					<header class="panel-heading clearfix">
						<?php if ($podeGerenciarEspecialidades): ?>
							<button class="btn btn-primary pull-right" id="nova-especialidade" type="button">
								<i class="fa fa-plus" aria-hidden="true"></i> Nova especialidade
							</button>
						<?php endif; ?>
						<h3 class="panel-title">Especialidades cadastradas</h3>
					</header>
					<div class="panel-body">
						<table class="table table-striped table-bordered mb-none" id="especialidades" data-plugin-options='{"searchPlaceholder":"Buscar"}'>
							<thead>
								<tr>
									<th>Especialidade</th>
									<th>Funcionários vinculados</th>
									<?php if ($podeGerenciarEspecialidades): ?><th>Ações</th><?php endif; ?>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</section>
			</section>
		</div>
	</section>

	<?php if ($podeGerenciarEspecialidades): ?>
	<div class="modal fade" id="modal-especialidade" tabindex="-1" role="dialog" aria-labelledby="titulo-especialidade">
		<div class="modal-dialog" role="document">
			<form class="modal-content" id="form-especialidade">
				<?= Csrf::inputField() ?>
				<div class="modal-header">
					<button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
					<h4 class="modal-title" id="titulo-especialidade"></h4>
				</div>
				<div class="modal-body">
					<div id="erro-especialidade" class="alert alert-danger" role="alert" hidden></div>
					<p id="aviso-especialidade"></p>
					<div id="campo-descricao">
						<label for="descricao-especialidade">Descrição <sup class="obrig">*</sup></label>
						<input class="form-control" id="descricao-especialidade" maxlength="128" required placeholder="Informe o nome da especialidade">
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
					<button type="submit" class="btn btn-primary"></button>
				</div>
			</form>
		</div>
	</div>
	<?php endif; ?>
	<script src="../../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
	<script src="../../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
	<script src="../../assets/javascripts/theme.js"></script>
	<script src="../../assets/javascripts/theme.init.js"></script>
	<script src="../../Functions/especialidades_saude.js"></script>
	<script src="../../Functions/gerenciar_especialidades_saude.js"></script>
</body>
</html>
