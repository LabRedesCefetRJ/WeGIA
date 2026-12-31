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

//verificar permissão do usuário
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);

require_once "../personalizacao_display.php";
require_once "../../classes/Atendido.php";
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'geral' . DIRECTORY_SEPARATOR . 'msg.php';

try {
	$cpfDigitado = filter_var($_SESSION['cpf_digitado'], FILTER_SANITIZE_SPECIAL_CHARS);

	if ($cpfDigitado && !Util::validarCPF($cpfDigitado)) {
		throw new InvalidArgumentException('O CPF informado não é válido.', 400);
	}

	$pdo = Conexao::connect();

	$intTipo = $pdo->query("SELECT * FROM atendido_tipo");
	$intStatus = $pdo->query("SELECT * FROM atendido_status");
} catch (Exception $e) {
	Util::tratarException($e);
	exit();
}

$dataNascimentoMaxima = Atendido::getDataNascimentoMaxima();
$dataNascimentoMinima = Atendido::getDataNascimentoMinima();

$parentescoPrevio = htmlspecialchars($_SESSION['parentesco_previo'] ?? '');
$oldInput = getSessionFormData();
$fieldErrors = getSessionFormErrors();
?>
<!doctype html>
<html class="fixed">

<head>
	<!-- Basic -->
	<meta charset="UTF-8">

	<title>Cadastro de Familiar</title>

	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<!-- Web Fonts  -->
	<link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">

	<!-- Vendor CSS -->
	<link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
	<link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon">

	<!-- Theme CSS -->
	<link rel="stylesheet" href="../../assets/stylesheets/theme.css" />

	<!-- Skin CSS -->
	<link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />

	<!-- Theme Custom CSS -->
	<link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">

	<!-- Head Libs -->
	<script src="../../assets/vendor/modernizr/modernizr.js"></script>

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
	<script src="../../Functions/lista.js"></script>
	<script src="../../Functions/testaCPF.js"></script>
	<script src="../../Functions/validacoes-cns.js"></script>

	<!-- jquery functions -->
	<script>
		function validarCPF(strCPF) {
			if (strCPF && !testaCPF(strCPF)) {
				$('#cpfInvalido').show();
				document.getElementById("enviar").disabled = true;
			} else {
				$('#cpfInvalido').hide();
				document.getElementById("enviar").disabled = false;
			}
		}

		function desabilitar_cpf() {

			if ($("#nao_cpf").prop("checked")) {
				document.getElementById("cpf").readOnly = true;
				document.getElementById("enviar").disabled = false;
				document.getElementById("imgCpf").style.display = "none";
			} else {
				document.getElementById("cpf").readOnly = false;
				document.getElementById("enviar").disabled = true;
				document.getElementById("imgCpf").style.display = "block";
			}
		}

		function desabilitar_rg() {

			if ($("#nao_rg").prop("checked")) {
				document.getElementById("rg").readOnly = true;
				document.getElementById("enviar").disabled = false;
				document.getElementById("imgRg").style.display = "none";
			} else {
				document.getElementById("rg").readOnly = false;
				document.getElementById("enviar").disabled = true;
				document.getElementById("imgRg").style.display = "block";
			}
		}

		$(function() {
			$("#header").load("../header.php");
			$(".menuu").load("../menu.php");
		});
	</script>
  <link rel="stylesheet" href="../../css/pessoas/erro-telefone.css">
  <script type="module" async src="../../Functions/valida_telefone.js?v=<?= filemtime(__DIR__ . '/../../Functions/valida_telefone.js') ?>"></script>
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
					<h2>Cadastro</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li>
								<a href="../home.php">
									<i class="fa fa-home"></i>
								</a>
							</li>
							<li><span>Cadastro</span></li>
							<li><span>Familiar</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<?php
				if ($_SERVER['REQUEST_METHOD'] == 'POST') {
					if (isset($_FILES['imgperfil'])) {
						$image = file_get_contents($_FILES['imgperfil']['tmp_name']);
						$_SESSION['imagem'] = $image;
						echo '<img src="data:image/gif;base64,' . base64_encode($image) . '" class="rounded img-responsive" alt="John Doe">';
					}
				}
				?>

				<div class="col-md-8 col-lg-12">
					<?php sessionMsg(); ?>
					<div class="tabs">
						<ul class="nav nav-tabs tabs-primary">
							<li class="active">
								<a href="#overview" data-toggle="tab">Cadastro de Membro Familiar</a>

							</li>

						</ul>
						<div class="tab-content">
							<div id="overview" class="tab-pane active">
								<form action='familiar_cadastrar_pessoa_nova.php' method='post' id='funcionarioDepForm'>
									<div class="modal-body" style="padding: 15px 40px">
										<div class="form-group" style="display: grid;">
											<h4 class="mb-xlg">Informações Pessoais</h4>
											<h5 class="obrig">Campos Obrigatórios(*)</h5>
											<div class="form-group">
												<label class="col-md-3 control-label" for="profileFirstName">Nome<sup class="obrig">*</sup></label>
												<div class="col-md-8">
													<input type="text" class="form-control<?= !empty($fieldErrors['nome']) ? ' is-invalid' : '' ?>" name="nome" id="nome" onkeypress="return Onlychars(event)" required value="<?= htmlspecialchars($oldInput['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
													<?php if (!empty($fieldErrors['nome'])): ?>
														<p class="help-block text-danger"><?= htmlspecialchars($fieldErrors['nome'], ENT_QUOTES, 'UTF-8') ?></p>
													<?php endif; ?>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label">Sobrenome<sup class="obrig">*</sup></label>
												<div class="col-md-8">
													<input type="text" class="form-control<?= !empty($fieldErrors['sobrenome']) ? ' is-invalid' : '' ?>" name="sobrenome" id="sobrenome" onkeypress="return Onlychars(event)" required value="<?= htmlspecialchars($oldInput['sobrenome'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
													<?php if (!empty($fieldErrors['sobrenome'])): ?>
														<p class="help-block text-danger"><?= htmlspecialchars($fieldErrors['sobrenome'], ENT_QUOTES, 'UTF-8') ?></p>
													<?php endif; ?>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="profileLastName">Sexo<sup class="obrig">*</sup></label>
												<div class="col-md-8">
													<label><input type="radio" name="sexo" id="radioM" value="m" style="margin-top: 10px; margin-left: 15px;" onclick="return exibir_reservista()" required <?= ($oldInput['sexo'] ?? '') === 'm' ? 'checked' : '' ?>><i class="fa fa-male" style="font-size: 20px;"></i></label>
													<label><input type="radio" name="sexo" id="radioF" value="f" style="margin-top: 10px; margin-left: 15px;" onclick="return esconder_reservista()" <?= ($oldInput['sexo'] ?? '') === 'f' ? 'checked' : '' ?>><i class="fa fa-female" style="font-size: 20px;"></i> </label>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="email">E-mail</label>
												<div class="col-md-6">
													<input
														type="email"
														class="form-control"
														name="email"
														id="email"
														placeholder="Ex: usuario@email.com" >
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="telefone">Telefone</label>
												<div class="col-md-8">
													<input type="tel" maxlength="14" class="form-control" name="telefone" id="telefone" placeholder="Ex: (22)99999-9999" value="<?= htmlspecialchars($oldInput['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
													<?php include __DIR__ . '/../geral/erro_telefone.php'; ?>
												</div>
											</div>
											<div class="form-group">
										<label class="col-md-3 control-label" for="cns">CNS</label>
										<div class="col-md-8">
											<input type="text" class="form-control" maxlength="15" name="cns" id="cns" placeholder="Ex: 123456789012345" onkeypress="return Onlynumbers(event)">
											<small class="form-text text-muted">Cadastro Nacional de Saúde</small>
											</div>
										</div>
											<hr class="dotted short">
											<h4 class="mb-xlg doch4">Documentação</h4>
											<div class="form-group">
												<label class="col-md-3 control-label" for="cpf">Número do CPF</label>
												<div class="col-md-6">
													<input type="text" class="form-control<?= !empty($fieldErrors['cpf']) ? ' is-invalid' : '' ?>" id="cpf" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14" onblur="validarCPF(this.value)" onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##',this,event)" value="<?= htmlspecialchars($oldInput['cpf'] ?? $cpfDigitado, ENT_QUOTES, 'UTF-8') ?>">
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="profileCompany"></label>
												<div class="col-md-6">
													<p id="cpfFamiliarInvalido" style="display: <?= !empty($fieldErrors['cpf']) ? 'block' : 'none' ?>; color: #b30000"><?= !empty($fieldErrors['cpf']) ? htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') : 'CPF INVÁLIDO!' ?></p>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label" for="parentesco">Parentesco<sup class="obrig">*</sup></label>
												<div class="col-md-6" style="display: flex;">
													<select name="id_parentesco" id="parentesco" class="<?= !empty($fieldErrors['id_parentesco']) ? 'is-invalid' : '' ?>">
														<option selected disabled>Selecionar...</option>
														<?php
														foreach ($pdo->query("SELECT * FROM atendido_parentesco ORDER BY parentesco ASC;")->fetchAll(PDO::FETCH_ASSOC) as $item) {
															$parentescoSelecionado = $oldInput['id_parentesco'] ?? $parentescoPrevio;
															if ($item["idatendido_parentesco"]  == $parentescoSelecionado) {
																echo ("<option value='" . $item["idatendido_parentesco"] . "' selected>" . htmlspecialchars($item["parentesco"]) . "</option>");
															} else {
																echo ("<option value='" . $item["idatendido_parentesco"] . "' >" . htmlspecialchars($item["parentesco"]) . "</option>");
															}
														}
														?>
													</select>
													<a onclick="adicionarParentesco()" style="margin: 0 20px;"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
												</div>
											</div>
											<?php if (!empty($fieldErrors['id_parentesco'])): ?>
												<p class="help-block text-danger"><?= htmlspecialchars($fieldErrors['id_parentesco'], ENT_QUOTES, 'UTF-8') ?></p>
											<?php endif; ?>
											<input type="hidden" name="idatendido" value="<?= htmlspecialchars($_GET['idatendido']); ?>" readonly>
											<div class="modal-footer">
												<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
												<input type="submit" id="cadastrarFamiliar" value="Enviar" class="btn btn-primary">
											</div>
										</div>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>
		</div>
		<!-- end: page -->
	</section>
	</div>

	<aside id="sidebar-right" class="sidebar-right">
		<div class="nano">
			<div class="nano-content">
				<a href="#" class="mobile-close visible-xs">Collapse <i class="fa fa-chevron-right"></i></a>
			</div>
		</div>
	</aside>
	</section>
	<!-- Vendor -->

	<script src="../../assets/vendor/jquery/jquery.js"></script>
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
	<style type="text/css">
		.obrig {
			color: rgb(255, 0, 0);
		}
	</style>
	<script>
		// Exibe a imagem selecionada no input file:
		function readURL(input) {
			if (input.files && input.files[0]) {
				var reader = new FileReader();

				reader.onload = function(e) {
					$('#img-selection')
						.attr('src', e.target.result);
				};

				reader.readAsDataURL(input.files[0]);
			}
		}

		$('#form-cadastro').submit(function() {
			let imgForm = document.getElementById("imgform");
			document.getElementById("form-cadastro").append(imgForm);
			return true;
		});

		function validarInterno() {
			var btn = $("#enviar");
			var cpf_cadastrado = ([{
				"cpf": "admin",
				"id": "1"
			}]);
			var cpf = (($("#cpf").val()).replaceAll(".", "")).replaceAll("-", "");
			$.each(cpf_cadastrado, function(i, item) {
				if (item.cpf == cpf) {
					alert("Cadastro não realizado! O CPF informado já está cadastrado no sistema");
					btn.attr('disabled', 'disabled');
					return false;
				}
			})
		}

		function gerarTipo() {
			url = '../../dao/exibir_tipo_atendido.php';
			$.ajax({
				data: '',
				type: "POST",
				url: url,
				async: true,
				success: function(response) {
					var descricao = response;
					$('#intTipo').empty();
					$('#intTipo').append('<option selected disabled>Selecionar</option>');
					$.each(descricao, function(i, item) {
						$('#intTipo').append('<option value="' + item.idatendido_tipo + '">' + item.descricao + '</option>');
					});
				},
				dataType: 'json'
			});
		}

		function adicionar_tipo() {
			url = '../../dao/adicionar_tipo_atendido.php';
			var tipo = window.prompt("Cadastre um Novo Tipo:");
			if (!tipo) {
				return
			}
			tipo = tipo.trim();
			if (tipo == '') {
				return
			}

			data = 'tipo=' + tipo;

			$.ajax({
				type: "POST",
				url: url,
				data: data,
				success: function(response) {
					gerarTipo();
				},
				dataType: 'text'
			})
		}

		function gerarStatus() {
			url = '../../dao/exibir_status_atendido.php';
			$.ajax({
				data: '',
				type: "POST",
				url: url,
				async: true,
				success: function(response) {
					var status = response;
					$('#intStatus').empty();
					$('#intStatus').append('<option selected disabled>Selecionar</option>');
					$.each(status, function(i, item) {
						$('#intStatus').append('<option value="' + item.idatendido_status + '">' + item.status + '</option>');
					});
				},
				dataType: 'json'
			});
		}

		function adicionar_status() {
			url = '../../dao/adicionar_status_atendido.php';
			var status = window.prompt("Cadastre um Novo Status:");
			if (!status) {
				return
			}
			status = status.trim();
			if (status == '') {
				return
			}

			data = 'status=' + status;

			console.log(data);
			$.ajax({
				type: "POST",
				url: url,
				data: data,
				success: function(response) {
					gerarStatus();
				},
				dataType: 'text'
			})
		}
	</script>

	<script src="../../Functions/atendido_parentesco.js"></script>

	<div align="right">
		<iframe src="https://www.wegia.org/software/footer/pessoa.html" width="200" height="60" style="border:none;"></iframe>
	</div>
</body>

</html>
