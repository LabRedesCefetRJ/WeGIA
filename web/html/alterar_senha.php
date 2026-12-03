<?php
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE) {
	iniciarSessaoWeb();
}

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';

if (!isset($_SESSION['usuario'])) {
	header("Location: " . WWW . "index.php");
	exit();
} else {
	session_regenerate_id();
}

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once "personalizacao_display.php";
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
?>
<!doctype html>
<html class="fixed">

<head>

	<!-- Basic -->
	<meta charset="UTF-8">
	<title>Alterar senha</title>
	<meta name="keywords" content="HTML5 Admin Template" />
	<meta name="description" content="Porto Admin - Responsive HTML5 Template">
	<meta name="author" content="okler.net">
	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
	<!-- Web Fonts  -->
	<link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">
	<!-- Vendor CSS -->
	<link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="../assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<link rel="stylesheet" href="../assets/vendor/magnific-popup/magnific-popup.css" />
	<link rel="stylesheet" href="../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
	<link rel="stylesheet" href="../css/error.css" />
	<?php if (function_exists('display_campo')): ?>
		<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
	<?php endif; ?>
	<script src="../assets/vendor/jquery/jquery.min.js"></script>
	<script src="../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
	<script src="../assets/vendor/bootstrap/js/bootstrap.js"></script>
	<script src="../assets/vendor/nanoscroller/nanoscroller.js"></script>
	<script src="../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
	<script src="../assets/vendor/magnific-popup/magnific-popup.js"></script>
	<script src="../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>

	<!-- Theme CSS -->
	<link rel="stylesheet" href="../assets/stylesheets/theme.css" />
	<!-- Skin CSS -->
	<link rel="stylesheet" href="../assets/stylesheets/skins/default.css" />
	<!-- Theme Custom CSS -->
	<link rel="stylesheet" href="../assets/stylesheets/theme-custom.css">
	<link rel="stylesheet" href="../css/profile-theme.css" />
	<!-- Head Libs -->
	<script src="../assets/vendor/modernizr/modernizr.js"></script>
	<script src="../Functions/onlyNumbers.js"></script>
	<script src="../Functions/onlyChars.js"></script>
	<script src="../Functions/enviar_dados.js"></script>
	<script src="../Functions/mascara.js"></script>
	<script src="../Functions/lista.js"></script>
	<script>
		$(function() {
		const verificacao = '<?= isset($_GET['verificacao']) ? htmlspecialchars($_GET['verificacao']) : '0' ?>';

		switch (verificacao) {
			case '0':
				break;
			case '1':
				alert("Campos obrigatórios ausentes ou inválidos");
				break;
			case '2':
				alert("Nova senha e confirmação não conferem");
				break;
			case '3':
				alert("Senha atual informada está incorreta");
				break;
			case '4':
				alert('Senha alterada com sucesso!');
				break;
			case '5':
				alert('Senha alterada com sucesso!');
				break;
				case '6':
				alert('Operação negada: Administradores não podem alterar a própria senha pelo painel de configuração de senhas. Por favor, utilize a opção de alteração de senha no menu do usuário.');
				break;
			default:
				alert("O valor informado para a verificação não é válido.");
		}
	});
	</script>
	<script type="text/javascript">
		$(function() {
			$("#header").load("header.php");
			$(".menuu").load("menu.php");
		});
	</script>
</head>

<body>
	<section class="body">
		<!-- start: header -->
		<div class="header" id="header">

		</div>
		<!-- end: header -->

		<div class="inner-wrapper">
			<!-- start: sidebar -->
			<aside id="sidebar-left" class="sidebar-left menuu">

			</aside>

			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Cadastro</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li>
								<a href="home.php">
									<i class="fa fa-home"></i>
								</a>
							</li>
							<li><span>Páginas</span></li>
							<li><span>Alterar senha</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<!-- start: page -->
				<div class="row">
					<div class="col-md-4 col-lg-3">
						<section class="panel"></section>
					</div>
					<div class="col-md-8 col-lg-8">
						<div class="tabs">
							<ul class="nav nav-tabs tabs-primary">
								<li class="active">
									<a href="#overview" data-toggle="tab">Alterar senha</a>
								</li>
							</ul>
							<div class="tab-content">
								<div id="overview" class="tab-pane active">
									<div>
										<h3 id="erro"></h3>
									</div>
									<form class="form-horizontal" id="password-form" method="post" action="../controle/control.php">
										<fieldset>
											<div class="form-group">
												<label class="col-md-3 control-label">Senha antiga:
												</label>
												<div class="col-md-6">
													<div class="input-group">
														<input type="password" id="senha_antiga" name="senha_antiga" class="form-control" required>

														<span class="input-group-btn">
															<button type="button" id="toggleSenhaAntiga" class="btn btn-default">
																<i class="fa fa-eye"></i>
															</button>
														</span>
													</div>
													<br />
													</label>

												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label">Nova senha:
												</label>
												<div class="col-md-6">
													<div class="input-group">
														<input type="password" id="nova_senha" name="nova_senha" class="form-control" required>

														<span class="input-group-btn">
															<button type="button" id="toggleNovaSenha" class="btn btn-default">
																<i class="fa fa-eye"></i>
															</button>
														</span>
													</div>
													<br />
													<div id="password-div"></div>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label">Confirmar senha:
												</label>
												<div class="col-md-6">
													<div class="input-group">
														<input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control" required>

														<span class="input-group-btn">
															<button type="button" id="toggleConfirmarSenha" class="btn btn-default">
																<i class="fa fa-eye"></i>
															</button>
														</span>
													</div>
													<br />
												</div>
											</div>
										</fieldset>
										<!-- Csrf -->
										<?= Csrf::inputField() ?>
										<input type="hidden" name="nomeClasse" value="FuncionarioControle">
										<input type="hidden" name="metodo" value="alterarSenha">
										<input type="hidden" name="redir" value="logout.php">
										<input type="hidden" name="id_pessoa" value=<?php echo $_SESSION['id_pessoa'] ?>>
										<input type="submit" name="alterar" value="Alterar" class="btn btn-primary">
									</form>
								</div>
							</div>
						</div>
					</div>
				</div>
				<!-- end: page -->
			</section>
		</div>
	</section>

	<script>
	$(document).ready(function() {
		configurarOlhoSenha("#toggleSenhaAntiga", "#senha_antiga");
		configurarOlhoSenha("#toggleNovaSenha", "#nova_senha");
		configurarOlhoSenha("#toggleConfirmarSenha", "#confirmar_senha");
	});
	</script>

	<!-- Vendor -->
	<script src="../assets/vendor/select2/select2.js"></script>
	<script src="../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
	<script src="../assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
	<script src="../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>

	<!-- Theme Base, Components and Settings -->
	<script src="../assets/javascripts/theme.js"></script>

	<!-- Theme Custom -->
	<script src="../assets/javascripts/theme.custom.js"></script>

	<!-- Theme Initialization Files -->
	<script src="../assets/javascripts/theme.init.js"></script>


	<!-- Examples -->
	<script src="../assets/javascripts/tables/examples.datatables.default.js"></script>
	<script src="../assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
	<script src="../assets/javascripts/tables/examples.datatables.tabletools.js"></script>

	<script src="../Functions/password_policy.js"></script>

	<script src="../Functions/togglePassword.js"></script>
</body>

</html>