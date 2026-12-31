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

permissao($_SESSION['id_pessoa'], 25, 5);

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once ROOT . "/html/personalizacao_display.php";

require_once ROOT . '/controle/RelatorioMatPatControle.php';
require_once ROOT . "/html/relatorios/Relatorio_item.php";

try {
    [
        'itens' => $itens, 'tipo' => $tipo, 'tipoMedia' => $tipoMedia,
        'modoRequisicao' => $modoRequisicao, 'filtros' => $filtros,
    ] = (new RelatorioMatPatControle())->gerar($_POST);
} catch (InvalidArgumentException $erro) {
    http_response_code($erro->getCode() ?: 400);
    exit(htmlspecialchars($erro->getMessage()));
} catch (Throwable $erro) {
    error_log(sprintf('Erro ao gerar relatório de material e patrimônio: %s em %s:%d',
        $erro->getMessage(), $erro->getFile(), $erro->getLine()));
    http_response_code(500);
    exit('Não foi possível gerar o relatório. Tente novamente mais tarde.');
}

?>
<!doctype html>
<html class="fixed">

<head>
	<!-- Basic -->
	<meta charset="UTF-8">

	<title>Geração de Relatório</title>

	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

	<!-- Web Fonts  -->
	<link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">

	<!-- Vendor CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.css" />
	<link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
	<link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon">

	<!-- Theme CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme.css" />

	<!-- Skin CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/skins/default.css" />

	<!-- Theme Custom CSS -->
	<link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme-custom.css">

	<!-- Head Libs -->
	<script src="<?= WWW ?>assets/vendor/modernizr/modernizr.js"></script>

	<!-- Atualizacao CSS -->
	<link rel="stylesheet" href="<?= WWW ?>css/atualizacao.css" />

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
	<script
		src="<?= WWW ?>Functions/onlyNumbers.js"></script>
	<script
		src="<?= WWW ?>Functions/onlyChars.js"></script>
	<script
		src="<?= WWW ?>Functions/mascara.js"></script>

	<!-- jquery functions -->
	<script>
		document.write('<a href="' + document.referrer + '"></a>');
	</script>

	<script type="text/javascript">
		$(function() {
			$("#header").load("<?= WWW ?>html/header.php");
			$(".menuu").load("<?= WWW ?>html/menu.php");
		});
	</script>


	<!-- javascript tab management script -->

	<link rel="stylesheet" href="<?= WWW ?>css/relatorio-matpat.css?v=<?= filemtime(ROOT . '/css/relatorio-matpat.css') ?>">
<script src="<?= WWW ?>assets/javascripts/relatorio-matpat.js?v=<?= filemtime(ROOT . '/assets/javascripts/relatorio-matpat.js') ?>" defer></script>
</head>

<body class="relatorio-matpat relatorio-pagina-paisagem">
	<section class="body">
		<div id="header" class="print-hide"></div>
		<!-- end: header -->
		<div class="inner-wrapper">
			<!-- start: sidebar -->
			<aside id="sidebar-left" class="sidebar-left menuu  print-hide"></aside>
			<!-- end: sidebar -->
			<section role="main" class="content-body">
				<header class="page-header print-hide">
					<h2>Geração de Relatório</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li id="home-icon">
								<a href="<?= WWW ?>html/home.php">
									<i class="fa fa-home"></i>
								</a>
							</li>
							<li><span>Páginas</span></li>
							<li><span>Geração de Relatório</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>
				<!--start: page-->
				<div class="tab-content">

					<?php
                    ob_start();
                    ?>
                    <?php if ($tipo == 'requisicao') { ?>

                    <?php Item::displayRequisicao($itens, $modoRequisicao); ?>

					<?php } else { ?>

					<table class="table table-striped">
						<thead class="thead-dark">
							<tr>
								<th scope="col" width="11%">Quantidade</th>
								<?php
								if($tipo == 'itens_compra'){
									echo ('<th scope="col" width="14%">Quantidade mínima</th>');
								}
								if (in_array($tipo, ['saida', 'estoque', 'itens_compra'], true)) {
									$labelMedia = [
										'dia' => 'Média por dia',
										'mes' => 'Média por mês',
										'ano' => 'Média por ano'
									];

									echo ('<th scope="col" width="14%">' . htmlspecialchars($labelMedia[$tipoMedia] ?? 'Média por dia') . '</th>');
								}?>
								<th scope="col">Descrição</th>
								<?php if ($tipo === 'estoque') { ?>
									<th scope="col">Grupo</th>
								<?php } ?>
								<?php
								if ($tipo != 'estoque' && $tipo != 'requisicao' && $tipo != 'itens_compra') {
									echo ('<th scope="col" width="12%">Tipo</th>');
									echo ('<th scope="col" width="12%">Data de Registro</th>');
									echo ('<th scope="col" width="12%">Valor Unitário</th>');
								} else {
									echo ('<th scope="col" width="14%">Preço Médio</th>');
								}
								?>
								<th scope="col" width="14%" class="tot">Tipo de Unidade</th>
								<th scope="col" width="14%" class="tot">Total</th>
							</tr>
						</thead>
						<tbody>
							<?php
							Item::display($itens, $tipo, $tipoMedia);
							?>
						</tbody>
					</table>
					<?php } ?>
                    <?php
                    $corpoRelatorio = ob_get_clean();
                    $titulos = [
                        'entrada' => 'Relatório de Entradas', 'saida' => 'Relatório de Saídas',
                        'estoque' => 'Relatório de Estoque', 'itens_compra' => 'Relatório de Itens de Compra',
                        'requisicao' => 'Ficha de Requisição',
                    ];
                    $relatorio = new RelatorioMatPat($filtros, $corpoRelatorio, $titulos[$tipo] ?? 'Relatório', $tipo, trim(($_SESSION['nome'] ?? '') . ' ' . ($_SESSION['sobrenome'] ?? '')));
                    echo $relatorio->getHtml();
                    ?>
				</div>
				<!--end: page-->
			</section>
		</div>
	</section>
	<div align="right" class="print-hide">
		<iframe src="https://www.wegia.org/software/footer/matPat.html" width="200" height="60" style="border:none;"></iframe>
	</div>
</body>
<script>
</script>

</html>
