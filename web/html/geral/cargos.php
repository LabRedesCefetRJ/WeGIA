<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION['usuario'])) {
	header("Location: ../../index.php");
	exit(401);
} else {
	session_regenerate_id();
}

// Ver a tela: Permissões (como antes). Cadastrar, renomear e excluir: gravação em Funcionário (CargoControle)
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 91, 1);

require_once ROOT . '/dao/CargoDAO.php';
require_once ROOT . '/controle/CargoControle.php';
require_once ROOT . '/classes/Util.php';
require_once ROOT . '/classes/Csrf.php';
require_once ROOT . '/html/personalizacao_display.php';
require_once ROOT . '/html/geral/msg.php';

try {
	$listaCargos = (new CargoDAO())->listarComUso();
} catch (Exception $e) {
	Util::tratarException($e);
	header("Location: ../home.php");
	exit();
}

$error = $_SESSION['mensagem_erro'] ?? '';
unset($_SESSION['mensagem_erro']);
$csrfToken = htmlspecialchars(Csrf::generateToken(), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html class="fixed">

<head>
	<meta charset="UTF-8">
	<title>Cargos</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
	<link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
	<link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
	<link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<script src="../../assets/vendor/modernizr/modernizr.js"></script>

	<script src="../../assets/vendor/jquery/jquery.min.js"></script>
	<script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
	<script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
	<script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
	<script src="../../assets/javascripts/theme.js"></script>
	<script src="../../assets/javascripts/theme.custom.js"></script>
	<script src="../../assets/javascripts/theme.init.js"></script>
	<script>
		$(function() {
			$("#header").load("../header.php");
			$(".menuu").load("../menu.php");
		});
	</script>
	<style>
		.tabela-cargos td { vertical-align: middle !important; }
		.tabela-cargos .acoes { white-space: nowrap; width: 1%; }
		.tabela-cargos .form-renomear { display: flex; gap: 6px; }
		.tabela-cargos .form-renomear input { min-width: 180px; }
	</style>
</head>

<body>
	<section class="body">
		<div id="header"></div>
		<div class="inner-wrapper">
			<aside id="sidebar-left" class="sidebar-left menuu"></aside>

			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Cargos</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li><a href="../home.php"><i class="fa fa-home"></i></a></li>
							<li><span>Configurações</span></li>
							<li><span>Cargos</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<?php sessionMsg(); ?>

				<?php if ($error): ?>
					<div class="alert alert-danger alert-block">
						<a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
						<p><?= htmlspecialchars($error) ?></p>
					</div>
				<?php endif; ?>

				<div id="erro-novo-cargo" class="alert alert-danger" style="display: none;"></div>

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Novo cargo</h2>
					</header>
					<div class="panel-body">
						<form id="formNovoCargo" class="form-inline">
							<div class="form-group">
								<label for="novo_cargo" class="sr-only">Descrição</label>
								<input type="text" id="novo_cargo" class="form-control" maxlength="30" placeholder="Descrição do cargo" required style="min-width: 260px;">
							</div>
							<button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Adicionar</button>
						</form>
					</div>
				</section>

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Cargos cadastrados</h2>
					</header>
					<div class="panel-body">
						<p class="text-muted">
							Cargos de funcionários e voluntários. O que cada cargo pode acessar é definido em
							<a href="cadastrar_permissoes.php">Permissões</a>. Os cargos padrão do sistema não podem ser
							alterados nem excluídos. Um cargo só pode ser excluído quando nenhum funcionário ou voluntário
							estiver nele; as permissões dele são excluídas junto.
						</p>
						<div class="table-responsive">
							<table class="table table-bordered table-striped tabela-cargos">
								<thead>
									<tr>
										<th>Descrição</th>
										<th>Em uso</th>
										<th>Permissões</th>
										<th class="acoes">Ações</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($listaCargos as $cargo):
										$id = (int)$cargo['id_cargo'];
										$descricao = htmlspecialchars($cargo['cargo'] ?? '', ENT_QUOTES, 'UTF-8');
										$qtdFuncionarios = (int)$cargo['qtd_funcionarios'];
										$qtdVoluntarios = (int)$cargo['qtd_voluntarios'];
										$qtdPermissoes = (int)$cargo['qtd_permissoes'];
										$emUso = $qtdFuncionarios + $qtdVoluntarios;
										$padrao = in_array($id, CargoControle::CARGOS_SISTEMA, true);
									?>
										<tr>
											<td>
												<?php if ($padrao): ?>
													<?= $descricao ?> <span class="label label-default">Padrão do sistema</span>
												<?php else: ?>
													<form method="post" action="../../controle/control.php" class="form-renomear">
														<input type="hidden" name="nomeClasse" value="CargoControle">
														<input type="hidden" name="metodo" value="atualizar">
														<input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
														<input type="hidden" name="id" value="<?= $id ?>">
														<input type="text" name="descricao" class="form-control input-sm" value="<?= $descricao ?>" maxlength="30" required aria-label="Descrição do cargo">
														<button type="submit" class="btn btn-sm btn-primary" title="Salvar a nova descrição"><i class="fa fa-save"></i> Salvar</button>
													</form>
												<?php endif; ?>
											</td>
											<td>
												<?php if ($emUso === 0): ?>
													<span class="text-muted">Não</span>
												<?php else: ?>
													<?= $qtdFuncionarios ?> funcionário(s)<?= $qtdVoluntarios ? ', ' . $qtdVoluntarios . ' voluntário(s)' : '' ?>
												<?php endif; ?>
											</td>
											<td>
												<?= $qtdPermissoes ? $qtdPermissoes . ' recurso(s)' : '<span class="text-muted">Nenhuma</span>' ?>
											</td>
											<td class="acoes">
												<?php if (!$padrao): ?>
													<form method="post" action="../../controle/control.php" class="form-excluir" data-descricao="<?= $descricao ?>" data-permissoes="<?= $qtdPermissoes ?>">
														<input type="hidden" name="nomeClasse" value="CargoControle">
														<input type="hidden" name="metodo" value="excluir">
														<input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
														<input type="hidden" name="id" value="<?= $id ?>">
														<button type="submit" class="btn btn-sm btn-danger" <?= $emUso ? 'disabled title="Em uso: altere o cargo dos funcionários/voluntários antes de excluir"' : 'title="Excluir cargo"' ?>>
															<i class="fa fa-trash"></i> Excluir
														</button>
													</form>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</section>
			</section>
		</div>
	</section>

	<script>
		// Exclusão: pede confirmação mostrando o nome do cargo
		document.querySelectorAll('.form-excluir').forEach(function(form) {
			form.addEventListener('submit', function(e) {
				var permissoes = parseInt(form.dataset.permissoes, 10);
				var aviso = permissoes ? ' As ' + permissoes + ' permissão(ões) dele também serão excluídas.' : '';
				if (!confirm('Deseja excluir o cargo "' + form.dataset.descricao + '"?' + aviso + ' Essa ação não pode ser desfeita.')) {
					e.preventDefault();
				}
			});
		});

		// Novo cargo
		document.getElementById('formNovoCargo').addEventListener('submit', function(e) {
			e.preventDefault();
			var campo = document.getElementById('novo_cargo');
			var erro = document.getElementById('erro-novo-cargo');
			var descricao = campo.value.trim();
			erro.style.display = 'none';
			if (!descricao) {
				return;
			}
			fetch('../../controle/control.php', {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify({
					nomeClasse: 'CargoControle',
					metodo: 'incluir',
					cargo: descricao,
					csrf_token: '<?= $csrfToken ?>'
				})
			}).then(function(resposta) {
				if (!resposta.ok) {
					return resposta.json().catch(function() { return {}; }).then(function(corpo) {
						throw new Error(corpo.erro || corpo.mensagem || 'Não foi possível cadastrar o cargo.');
					});
				}
				window.location.reload();
			}).catch(function(err) {
				erro.textContent = err.message;
				erro.style.display = 'block';
			});
		});
	</script>
</body>

</html>
