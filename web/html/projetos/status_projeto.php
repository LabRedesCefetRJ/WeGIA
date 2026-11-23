<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION['usuario'])) {
	header("Location: ../../index.php");
	exit();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once ROOT . '/html/permissao/permissao.php';

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);
if ($id_pessoa < 1) {
	header("Location: ../../index.php");
	exit();
}

// Gerenciar status exige ler e gravar em Projetos, como a edição de projeto
permissao($id_pessoa, 81, 7);

require_once ROOT . '/dao/ProjetoDAO.php';
require_once ROOT . '/classes/Csrf.php';
require_once ROOT . '/html/personalizacao_display.php';

try {
	$listaStatus = (new ProjetoDAO())->listarStatusComUso();
} catch (Exception $e) {
	error_log('[status_projeto.php] ' . $e->getMessage());
	header("Location: ../home.php");
	exit();
}

/** A descrição é gravada com entidades HTML (FILTER_SANITIZE_SPECIAL_CHARS); decodifica e escapa uma vez só. */
function textoStatus(string $descricao): string
{
	return htmlspecialchars(html_entity_decode($descricao, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
}

$csrfToken = htmlspecialchars(Csrf::generateToken(), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html class="fixed">

<head>
	<meta charset="UTF-8">
	<title>Status de Projetos</title>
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
					<h2>Status de Projetos</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li><a href="../home.php"><i class="fa fa-home"></i></a></li>
							<li><span>Projetos</span></li>
							<li><a href="informacao_projeto.php">Informações Projetos</a></li>
							<li><span>Status de Projetos</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<div id="mensagem-status" class="alert" role="alert" style="display: none;"></div>

				<input type="hidden" id="csrf_token" value="<?= $csrfToken ?>">

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Novo status</h2>
					</header>
					<div class="panel-body">
						<form id="formNovoStatus" class="form-inline">
							<div class="form-group">
								<label for="novo_status" class="sr-only">Descrição</label>
								<input type="text" id="novo_status" class="form-control" maxlength="100" placeholder="Descrição do status" required style="min-width: 260px;">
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
							Status usados no cadastro de projetos. Um status só pode ser excluído quando nenhum projeto
							estiver nele.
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
									<?php if (empty($listaStatus)): ?>
										<tr><td colspan="3" class="text-center text-muted">Nenhum status cadastrado.</td></tr>
									<?php endif; ?>
									<?php foreach ($listaStatus as $status):
										$id = (int)$status['id_status'];
										$descricao = textoStatus($status['descricao'] ?? '');
										$qtdProjetos = (int)$status['qtd_projetos'];
									?>
										<tr>
											<td>
												<form class="form-renomear" data-id="<?= $id ?>">
													<input type="text" name="descricao" class="form-control input-sm" value="<?= $descricao ?>" maxlength="100" required aria-label="Descrição do status">
													<button type="submit" class="btn btn-sm btn-primary" title="Salvar a nova descrição"><i class="fa fa-save"></i> Salvar</button>
												</form>
											</td>
											<td>
												<?php if ($qtdProjetos === 0): ?>
													<span class="text-muted">Não</span>
												<?php else: ?>
													<?= $qtdProjetos ?> projeto(s)
												<?php endif; ?>
											</td>
											<td class="acoes">
												<button type="button" class="btn btn-sm btn-danger btn-excluir" data-id="<?= $id ?>" data-descricao="<?= $descricao ?>"
													<?= $qtdProjetos ? 'disabled title="Em uso: altere o status dos projetos antes de excluir"' : 'title="Excluir status"' ?>>
													<i class="fa fa-trash"></i> Excluir
												</button>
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

	<script src="../../Functions/wegia_ajax.js"></script>
	<script src="../../Functions/wegia_confirmacao.js"></script>
	<script src="../../Functions/projetos_status.js"></script>
</body>

</html>
