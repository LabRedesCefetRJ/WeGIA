<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION['usuario'])) {
	header("Location: ../index.php");
	exit(401);
} else {
	session_regenerate_id();
}

// Gerenciar status exige permissão de gravação em Processo de Aceitação
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 14, 7);

require_once '../../dao/Conexao.php';
require_once '../../dao/PaStatusDAO.php';
require_once '../../controle/PaStatusControle.php';
require_once "../personalizacao_display.php";
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'geral' . DIRECTORY_SEPARATOR . 'msg.php';

try {
	$statusDao = new PaStatusDAO(Conexao::connect());
	$listaStatus = $statusDao->listarComUso();
} catch (Exception $e) {
	Util::tratarException($e);
	header("Location: ../home.php");
	exit();
}

$error = $_SESSION['mensagem_erro'] ?? '';
unset($_SESSION['mensagem_erro']);
$csrfToken = Csrf::generateToken();
?>
<!doctype html>
<html class="fixed">

<head>
	<meta charset="UTF-8">
	<title>Status do Processo de Aceitação</title>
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
		.tabela-status td { vertical-align: middle !important; }
		.tabela-status .acoes { white-space: nowrap; width: 1%; }
		.tabela-status .form-renomear { display: flex; gap: 6px; }
		.tabela-status .form-renomear input { min-width: 180px; }
	</style>
</head>

<body>
	<section class="body">
		<div id="header"></div>
		<div class="inner-wrapper">
			<aside id="sidebar-left" class="sidebar-left menuu"></aside>

			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Status do Processo de Aceitação</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li><a href="../home.php"><i class="fa fa-home"></i></a></li>
							<li><a href="processo_aceitacao.php">Processo de Aceitação</a></li>
							<li><span>Status</span></li>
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

				<div id="erro-novo-status" class="alert alert-danger" style="display: none;"></div>

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Novo status</h2>
					</header>
					<div class="panel-body">
						<form id="formNovoStatus" class="form-inline">
							<div class="form-group">
								<label for="novo_status" class="sr-only">Descrição</label>
								<input type="text" id="novo_status" class="form-control" maxlength="512" placeholder="Descrição do status" required style="min-width: 260px;">
							</div>
							<button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Adicionar</button>
						</form>
					</div>
				</section>

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Status cadastrados</h2>
					</header>
					<div class="panel-body">
						<p class="text-muted">
							Os status padrão do sistema não podem ser alterados nem excluídos. Um status só pode ser excluído
							quando nenhum processo ou etapa estiver usando ele.
						</p>
						<div class="table-responsive">
							<table class="table table-bordered table-striped tabela-status">
								<thead>
									<tr>
										<th>Descrição</th>
										<th>Em uso</th>
										<th class="acoes">Ações</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($listaStatus as $status):
										$id = (int)$status['id'];
										$descricao = htmlspecialchars($status['descricao'], ENT_QUOTES, 'UTF-8');
										$qtdProcessos = (int)$status['qtd_processos'];
										$qtdEtapas = (int)$status['qtd_etapas'];
										$emUso = $qtdProcessos + $qtdEtapas;
										$padrao = in_array($id, PaStatusControle::STATUS_SISTEMA, true);
									?>
										<tr>
											<td>
												<?php if ($padrao): ?>
													<?= $descricao ?> <span class="label label-default">Padrão do sistema</span>
												<?php else: ?>
													<form method="post" action="../../controle/control.php" class="form-renomear">
														<input type="hidden" name="nomeClasse" value="PaStatusControle">
														<input type="hidden" name="metodo" value="atualizar">
														<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
														<input type="hidden" name="id" value="<?= $id ?>">
														<input type="text" name="descricao" class="form-control input-sm" value="<?= $descricao ?>" maxlength="512" required aria-label="Descrição do status">
														<button type="submit" class="btn btn-sm btn-primary" title="Salvar a nova descrição"><i class="fa fa-save"></i> Salvar</button>
													</form>
												<?php endif; ?>
											</td>
											<td>
												<?php if ($emUso === 0): ?>
													<span class="text-muted">Não</span>
												<?php else: ?>
													<?= $qtdProcessos ?> processo(s)<?= $qtdEtapas ? ', ' . $qtdEtapas . ' etapa(s)' : '' ?>
												<?php endif; ?>
											</td>
											<td class="acoes">
												<?php if (!$padrao): ?>
													<form method="post" action="../../controle/control.php" class="form-excluir" data-descricao="<?= $descricao ?>" data-em-uso="<?= $emUso ?>">
														<input type="hidden" name="nomeClasse" value="PaStatusControle">
														<input type="hidden" name="metodo" value="excluir">
														<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
														<input type="hidden" name="id" value="<?= $id ?>">
														<button type="submit" class="btn btn-sm btn-danger" <?= $emUso ? 'disabled title="Em uso: altere o status dos processos/etapas antes de excluir"' : 'title="Excluir status"' ?>>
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
						<a href="processo_aceitacao.php" class="btn btn-default"><i class="fa fa-arrow-left"></i> Voltar para os processos</a>
					</div>
				</section>
			</section>
		</div>
	</section>

	<script>
		// Exclusão: pede confirmação mostrando o nome do status
		document.querySelectorAll('.form-excluir').forEach(function(form) {
			form.addEventListener('submit', function(e) {
				if (!confirm('Deseja excluir o status "' + form.dataset.descricao + '"? Essa ação não pode ser desfeita.')) {
					e.preventDefault();
				}
			});
		});

		// Novo status: usa o mesmo endpoint do botão "+" (PaStatusControle::incluir)
		document.getElementById('formNovoStatus').addEventListener('submit', function(e) {
			e.preventDefault();
			var campo = document.getElementById('novo_status');
			var erro = document.getElementById('erro-novo-status');
			var descricao = campo.value.trim();
			erro.style.display = 'none';
			if (!descricao) {
				return;
			}
			fetch('../../controle/control.php', {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify({nomeClasse: 'PaStatusControle', metodo: 'incluir', descricao: descricao, csrf_token: '<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>'})
			}).then(function(resposta) {
				if (!resposta.ok) {
					return resposta.json().catch(function() { return {}; }).then(function(corpo) {
						throw new Error(corpo.erro || corpo.mensagem || 'Não foi possível cadastrar o status.');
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
