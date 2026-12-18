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

// Gerenciar as listas exige ler e gravar em Projetos, como a edição de projeto
permissao($id_pessoa, 81, 7);

require_once ROOT . '/dao/ProjetoDAO.php';
require_once ROOT . '/classes/projetos/CatalogoProjeto.php';
require_once ROOT . '/classes/Csrf.php';
require_once ROOT . '/html/personalizacao_display.php';

// Tela de gerenciamento das listas de apoio do módulo (issue #2180): ?lista=status|tipo|local|status_atendido|funcao
try {
	$lista = CatalogoProjeto::obter($_GET['lista'] ?? 'status');
} catch (InvalidArgumentException $e) {
	header("Location: itens_projeto.php?lista=status");
	exit();
}

try {
	$itens = (new ProjetoDAO())->listarItensComUso($lista);
} catch (Exception $e) {
	error_log('[itens_projeto.php] ' . $e->getMessage());
	header("Location: ../home.php");
	exit();
}

/** O texto é gravado com entidades HTML (FILTER_SANITIZE_SPECIAL_CHARS); decodifica e escapa uma vez só. */
function textoItem(string $descricao): string
{
	return htmlspecialchars(Util::decodificarEntidades($descricao), ENT_QUOTES, 'UTF-8');
}

$e = fn(string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$titulo = $lista['titulo'];
$singular = $lista['singular'];
$novo = $lista['artigo'] === 'a' ? 'Nova' : 'Novo';
$csrfToken = $e(Csrf::generateToken());
?>
<!doctype html>
<html class="fixed">

<head>
	<meta charset="UTF-8">
	<title><?= $e($titulo) ?></title>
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
		.tabela-itens td { vertical-align: middle !important; }
		.tabela-itens .acoes { white-space: nowrap; width: 1%; }
		.tabela-itens .form-renomear { display: flex; gap: 6px; }
		.tabela-itens .form-renomear input { min-width: 180px; }
		.outras-listas { margin-bottom: 15px; }
		.outras-listas .btn { margin: 0 4px 6px 0; }
	</style>
</head>

<body>
	<section class="body">
		<div id="header"></div>
		<div class="inner-wrapper">
			<aside id="sidebar-left" class="sidebar-left menuu"></aside>

			<section role="main" class="content-body">
				<header class="page-header">
					<h2><?= $e($titulo) ?></h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li><a href="../home.php"><i class="fa fa-home"></i></a></li>
							<li><span>Projetos</span></li>
							<li><a href="informacao_projeto.php">Informações Projetos</a></li>
							<li><span><?= $e($titulo) ?></span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<nav class="outras-listas" aria-label="Listas do módulo Projetos">
					<?php foreach (CatalogoProjeto::nomes() as $nome):
						$outra = CatalogoProjeto::obter($nome); ?>
						<a href="itens_projeto.php?lista=<?= $e($nome) ?>" class="btn btn-sm <?= $nome === $lista['nome'] ? 'btn-primary' : 'btn-default' ?>"
							<?= $nome === $lista['nome'] ? 'aria-current="page"' : '' ?>><?= $e($outra['titulo']) ?></a>
					<?php endforeach; ?>
				</nav>

				<div id="mensagem-itens" class="alert" role="alert" style="display: none;"></div>

				<input type="hidden" id="csrf_token" value="<?= $csrfToken ?>">
				<input type="hidden" id="lista" value="<?= $e($lista['nome']) ?>">

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title"><?= $e($novo . ' ' . $singular) ?></h2>
					</header>
					<div class="panel-body">
						<form id="formNovoItem" class="form-inline">
							<div class="form-group">
								<label for="novo_item" class="sr-only">Nome</label>
								<input type="text" id="novo_item" class="form-control" maxlength="<?= (int)$lista['tamanho'] ?>" placeholder="<?= $e($lista['exemplo']) ?>" required style="min-width: 260px;">
							</div>
							<button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Adicionar</button>
						</form>
					</div>
				</section>

				<section class="panel panel-primary">
					<header class="panel-heading">
						<h2 class="panel-title">Cadastrados</h2>
					</header>
					<div class="panel-body">
						<p class="text-muted">
							Só é possível excluir quando nenhum registro estiver usando o item. Itens usados pelo sistema não podem ser
							renomeados nem excluídos.
						</p>
						<div class="table-responsive">
							<table class="table table-bordered table-striped tabela-itens">
								<thead>
									<tr>
										<th>Nome</th>
										<th>Em uso</th>
										<th class="acoes">Ações</th>
									</tr>
								</thead>
								<tbody>
									<?php if (empty($itens)): ?>
										<tr><td colspan="3" class="text-center text-muted">Nada cadastrado ainda.</td></tr>
									<?php endif; ?>
									<?php foreach ($itens as $item):
										$id = (int)$item['id'];
										$descricao = textoItem($item['descricao'] ?? '');
										$qtdUso = (int)$item['qtd_uso'];
										$protegido = in_array($id, $lista['protegidos'], true);
									?>
										<tr>
											<td>
												<?php if ($protegido): ?>
													<?= $descricao ?> <span class="label label-default" title="Usado pelo sistema: não pode ser renomeado nem excluído"><i class="fa fa-lock"></i> Sistema</span>
												<?php else: ?>
													<form class="form-renomear" data-id="<?= $id ?>">
														<input type="text" name="descricao" class="form-control input-sm" value="<?= $descricao ?>" maxlength="<?= (int)$lista['tamanho'] ?>" required aria-label="Nome">
														<button type="submit" class="btn btn-sm btn-primary" title="Salvar o novo nome"><i class="fa fa-save"></i> Salvar</button>
													</form>
												<?php endif; ?>
											</td>
											<td>
												<?php if ($qtdUso === 0): ?>
													<span class="text-muted">Não</span>
												<?php else: ?>
													<?= $qtdUso ?> <?= $e($lista['rotuloUso']) ?>
												<?php endif; ?>
											</td>
											<td class="acoes">
												<?php if ($protegido): ?>
													<button type="button" class="btn btn-sm btn-danger" disabled title="Usado pelo sistema"><i class="fa fa-trash"></i> Excluir</button>
												<?php else: ?>
													<button type="button" class="btn btn-sm btn-danger btn-excluir" data-id="<?= $id ?>" data-descricao="<?= $descricao ?>"
														<?= $qtdUso ? 'disabled title="Em uso: não pode ser excluído"' : 'title="Excluir"' ?>>
														<i class="fa fa-trash"></i> Excluir
													</button>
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

	<script src="../../Functions/wegia_ajax.js"></script>
	<script src="../../Functions/wegia_confirmacao.js"></script>
	<script src="../../Functions/projetos_itens.js"></script>
</body>

</html>
