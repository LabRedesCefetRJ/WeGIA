<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if (session_status() === PHP_SESSION_NONE)
	iniciarSessaoWeb();

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

if (!isset($_SESSION['usuario'])) {
	header("Location: " . WWW . "html/index.php");
	exit;
}else{
	session_regenerate_id();
}

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 23, 3);

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once ROOT . "/html/personalizacao_display.php";
?>

<!doctype html>
<html class="fixed">

<head>
	<!-- Basic -->
	<meta charset="UTF-8">

	<title>Cadastro do Destino</title>

	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<!-- Vendor CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">

	<!-- Theme CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme.css" />

	<!-- Skin CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/skins/default.css" />

	<!-- Theme Custom CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme-custom.css">

	<!-- Head Libs -->
	<script src="<?= WWW ?>assets/vendor/modernizr/modernizr.js"></script>

	<!-- Javascript functions -->

	<script src="<?= WWW ?>assets/vendor/jquery/jquery.min.js"></script>

	<link rel="stylesheet" href="//code.jquery.com/ui/1.11.4/themes/smoothness/jquery-ui.css">
	<script src="https://code.jquery.com/jquery-1.12.4.js"></script>
	<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

	<!-- Functions -->
	<script src="<?= WWW ?>Functions/mascara.js"></script>
	<script src="<?= WWW ?>Functions/onlyNumbers.js"></script>
	<script src="<?= WWW ?>Functions/onlyChars.js"></script>
	<script src="<?= WWW ?>Functions/testaCPF.js"></script>
	<script>
		function validarCPF(strCPF) {
			strCPF = strCPF.trim();

			if (strCPF.length === 0) {
				$('#cpfInvalido').hide();
				document.getElementById("enviar").disabled = false;
				return true;
			}

			if (!testaCPF(strCPF)) {
				$('#cpfInvalido').show();
				document.getElementById("enviar").disabled = true;
				return false;
			}

			$('#cpfInvalido').hide();
			document.getElementById("enviar").disabled = false;
			return true;
		}

		function FormataCnpj(campo, teclapres) {
			var tecla = teclapres.keyCode;
			var vr = campo.value.replace(/\D/g, ''); // Remove todos os caracteres não numéricos
			var tam = vr.length;

			if (tecla != 8) { // Ignora o backspace
				if (tam <= 2) {
					campo.value = vr; // Ex: 12
				} else if (tam <= 5) {
					campo.value = vr.substr(0, 2) + '.' + vr.substr(2); // Ex: 12.345
				} else if (tam <= 8) {
					campo.value = vr.substr(0, 2) + '.' + vr.substr(2, 3) + '.' + vr.substr(5); // Ex: 12.345.678
				} else if (tam <= 12) {
					campo.value = vr.substr(0, 2) + '.' + vr.substr(2, 3) + '.' + vr.substr(5, 3) + '/' + vr.substr(8); // Ex: 12.345.678/9012
				} else {
					campo.value = vr.substr(0, 2) + '.' + vr.substr(2, 3) + '.' + vr.substr(5, 3) + '/' + vr.substr(8, 4) + '-' + vr.substr(12, 2); // Ex: 12.345.678/9012-34
				}
			}
		}

		function validarCNPJ(cnpj) {

			cnpj = cnpj.replace(/[^\d]+/g, '');
			if (cnpj == '') return false;
			if (cnpj.length != 14)
				return false;
			// Elimina CNPJs invalidos conhecidos
			if (cnpj == "00000000000000" ||
				cnpj == "11111111111111" ||
				cnpj == "22222222222222" ||
				cnpj == "33333333333333" ||
				cnpj == "44444444444444" ||
				cnpj == "55555555555555" ||
				cnpj == "66666666666666" ||
				cnpj == "77777777777777" ||
				cnpj == "88888888888888" ||
				cnpj == "99999999999999")
				return false;
			// Valida DVs
			tamanho = cnpj.length - 2
			numeros = cnpj.substring(0, tamanho);
			digitos = cnpj.substring(tamanho);
			soma = 0;
			pos = tamanho - 7;

			for (i = tamanho; i >= 1; i--) {
				soma += numeros.charAt(tamanho - i) * pos--;
				if (pos < 2)
					pos = 9;
			}
			resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;

			if (resultado != digitos.charAt(0))
				return false;

			tamanho = tamanho + 1;
			numeros = cnpj.substring(0, tamanho);
			soma = 0;
			pos = tamanho - 7;
			for (i = tamanho; i >= 1; i--) {
				soma += numeros.charAt(tamanho - i) * pos--;
				if (pos < 2)
					pos = 9;
			}
			resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;

			if (resultado != digitos.charAt(1))
				return false;
			return true;
		}

		function exibirCNPJ(cnpj) {
			cnpj = cnpj.trim();

			if (cnpj.length === 0) {
				$('#cnpjInvalido').hide();
				document.getElementById("enviar").disabled = false;
				return true;
			}

			if (!validarCNPJ(cnpj)) {
				$('#cnpjInvalido').show();
				document.getElementById("enviar").disabled = true;
				return false;
			}

			$('#cnpjInvalido').hide();
			document.getElementById("enviar").disabled = false;
			return true;
		}

		function permitirSomenteCNPJ(e) {
			var tecla = e.key;

			// Permite números (0-9), "/", "-", ".", e teclas de controle como Backspace, Delete, Tab, etc.
			var regex = /^[0-9\/\.\-]$/;

			// Se a tecla não for permitida, cancela o evento
			if (!regex.test(tecla) && !['Backspace', 'Tab', 'ArrowLeft', 'ArrowRight', 'Delete'].includes(tecla)) {
				e.preventDefault();

			}
		}
	</script>
	<script type="text/javascript">
		function validar() {
			/*var cnpj = document.getElementById("cnpj");
			var cpf = document.getElementById("NCPF");
			if (cnpj.value.length == 0 && cpf.value.length == 0) {
				alert("Preencha o campo CNPJ ou o campo CPF");
				return false;
			}*/
			return true;
		}
		$(function() {
			$("#header").load("<?= WWW ?>html/header.php");
			$(".menuu").load("<?= WWW ?>html/menu.php");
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

			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Cadastro</h2>

					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li>
								<a href="<?= WWW ?>html/home.php">
									<i class="fa fa-home"></i>
								</a>
							</li>
							<li><span>Cadastro</span></li>
							<li><span>Destino</span></li>
						</ol>

						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<!-- start: page -->
				<?php if (isset($_SESSION['sucesso_destino'])): ?>
					<div class="alert alert-success" role="alert">
						<?= htmlspecialchars($_SESSION['sucesso_destino'], ENT_QUOTES, 'UTF-8') ?>
					</div>
					<?php unset($_SESSION['sucesso_destino']); ?>
				<?php endif; ?>
				<?php if (isset($_SESSION['erro_destino'])): ?>
					<div class="alert alert-danger" role="alert">
						<?= htmlspecialchars($_SESSION['erro_destino'], ENT_QUOTES, 'UTF-8') ?>
					</div>
					<?php unset($_SESSION['erro_destino']); ?>
				<?php endif; ?>
				<div class="row">
					<div class="col-md-4 col-lg-2" style=" visibility: hidden;"></div>
					<div class="col-md-8 col-lg-8">
						<div class="tabs">
							<ul class="nav nav-tabs tabs-primary">
								<li class="active">
									<a href="#overview" data-toggle="tab">Cadastro de Destino</a>
								</li>
							</ul>
							<div class="tab-content">
								<div id="overview" class="tab-pane active">
									<form class="form-horizontal" method="post" action="<?= WWW ?>controle/control.php">
										<input type="hidden" name="nomeClasse" value="DestinoControle">
										<input type="hidden" name="metodo" value="incluir">
										<fieldset>
											<h4 class="mb-xlg">Destino</h4>
											<div class="form-group">
												<label class="col-md-3 control-label" for="profileFirstName">Nome</label>
												<div class="col-md-6">
													<input type="text" class="form-control" name="nome" id="nome" required>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany">Número do CNPJ</label>
												<div class="col-md-6">
													<input type="text" name="cnpj" id="cnpj" onkeyup="FormataCnpj(this,event)" onkeydown="permitirSomenteCNPJ(event)" onblur="validarCNPJ(this.value)" maxlength="18" class="form-control input-md" ng-model="cadastro.cnpj" placeholder="Ex: 77.777.777/7777-77">
												</div>
											</div>

											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany"></label>
												<div class="col-md-6">
													<p id="cnpjInvalido" style="display: none; color: #b30000">CNPJ INVÁLIDO!</p>
												</div>
											</div>

											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany">Número do CPF</label>
												<div class="col-md-6">
													<input type="text" class="form-control" id="NCPF" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14" onblur="validarCPF(this.value)" onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##',this,event)">
												</div>
											</div>

											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany"></label>
												<div class="col-md-6">
													<p id="cpfInvalido" style="display: none; color: #b30000">CPF INVÁLIDO!</p>
												</div>
											</div>

											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany">Telefone</label>
												<div class="col-md-6">
													<input type="text" class="form-control" minlength="12" name="telefone" id="telefone" placeholder="Ex: (22)99999-9999" onkeypress="return Onlynumbers(event)" onkeyup="mascara('(##)#####-####',this,event)">
												</div>
											</div>

											<div class="row">
												<div class="col-md-9 col-md-offset-3">
													<button id="enviar" class="btn btn-primary" type="submit">Enviar</button>
													<input type="reset" class="btn btn-default">
													<a href="<?= WWW ?>html/matPat/cadastro_saida.php" color: white; text-decoration: none;>
														<button type="button" class="btn btn-info">voltar</button>
													</a>
													<a href="<?= WWW ?>html/matPat/listar_destino.php" style="color: white; text-decoration:none;"><button class="btn btn-success" type="button">Listar destinos</button></a>
												</div>
											</div>
										</fieldset>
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

	<!-- Vendor -->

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
	<script type="text/javascript">
	</script>

	<div align="right">
		<iframe src="https://www.wegia.org/software/footer/matPat.html" width="200" height="60" style="border:none;"></iframe>
	</div>

</body>

</html>