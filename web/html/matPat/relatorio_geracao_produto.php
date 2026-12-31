<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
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

try {
    [
        'entradas' => $entradas, 'saidas' => $saidas,
        'totalEntradas' => $totalEntradas, 'totalSaidas' => $totalSaidas,
        'produtoResumo' => $produtoResumo, 'mediaConsumo' => $mediaConsumo, 'resumo' => $resumo,
    ] = (new RelatorioMatPatControle())->produto($_POST);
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



<link rel="stylesheet" href="<?= WWW ?>css/relatorio-matpat.css">
<script src="<?= WWW ?>assets/javascripts/relatorio-matpat.js" defer></script>
</head>

<body class="relatorio-matpat">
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

					<table class="table table-striped">
						<thead class="thead-dark">
							<tr>
								<th scope="col" colspan="4" style="font-size: large;">INFORMAÇÕES DO PRODUTO</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td>CATEGORIA: <?php echo htmlspecialchars($produtoResumo['descricao_categoria'] ?? 'Não registrado'); ?></td>
							</tr>
							<tr>
								<td>UNIDADE: <?php echo htmlspecialchars($produtoResumo['unidade'] ?? 'Não registrado'); ?></td>
							</tr>
							<tr>
								<td>ESTOQUE ATUAL: <?php echo htmlspecialchars($produtoResumo['estoque_atual'] ?? 'Não registrado'); ?></td>
							</tr>
							<tr>
								<td>MÉDIA DE CONSUMO: <?= htmlspecialchars($mediaConsumo, ENT_QUOTES, 'UTF-8') ?></td>
							</tr>

						</tbody>
					</table>

					<table class="table table-striped">
						<thead class="thead-dark">
							<tr>
								<th scope="col" colspan="3" style="font-size: large;">ENTRADAS</th>
							</tr>
							<tr>
								<th scope="col" style="font-weight: 600; width: 45%">DATA</th>
								<th scope="col" style="font-weight: 600; width: 45%">TIPO</th>
								<th scope="col" style="font-weight: 600; width: 45%">QTD</th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ($entradas ?? [] as $entrada) {
								$dataEntrada = !empty($entrada['data_entrada']) && !empty($entrada['hora_entrada']) ? date('d/m/Y H:i', strtotime($entrada['data_entrada'] . ' ' . $entrada['hora_entrada'])) : "Não registrado.";
							$tipoEntrada = !empty($entrada['descricao_tipo_entrada']) ? trim($entrada['descricao_tipo_entrada']) : "Não registrado.";
							$classeEntrada = Util::getClassePorTipo($tipoEntrada);
						?>
							<tr>
								<td><?php echo $dataEntrada; ?></td>
								<td><span class="badge <?php echo $classeEntrada; ?>"><?php echo htmlspecialchars($tipoEntrada); ?></span></td>
									<td><?php echo !empty($entrada['quantidade_entrada']) ? htmlspecialchars(trim($entrada['quantidade_entrada'])) : "Não registrado."; ?></td>
								</tr>
							<?php } ?>
						</tbody>
						<tfoot>
							<tr>
								<th scope="row" colspan="2">Total de entradas</th>
								<td><strong><?= $totalEntradas ?? 'Não registrado' ?></strong></td>
							</tr>
						</tfoot>
					</table>

					<table class="table table-striped">
						<thead class="thead-dark">
							<tr>
								<th scope="col" colspan="3" style="font-size: large;">SAÍDAS</th>
							</tr>
							<tr>
								<th scope="col" style="font-weight: 600; width: 45%">DATA</th>
								<th scope="col" style="font-weight: 600; width: 45%">TIPO</th>
								<th scope="col" style="font-weight: 600; width: 45%">QTD</th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ($saidas ?? [] as $saida) {
								$dataSaida = (!empty($saida['data_saida']) && !empty($saida['hora_saida'])) ? date('d/m/Y H:i', strtotime($saida['data_saida'] . ' ' . $saida['hora_saida'])) : "Não registrado.";
							$tipoSaida = !empty($saida['descricao_tipo_saida']) ? trim($saida['descricao_tipo_saida']) : "Não registrado.";
							$classeSaida = Util::getClassePorTipo($tipoSaida);
							$quantidadeSaida = !empty($saida['quantidade_saida']) ? htmlspecialchars(trim($saida['quantidade_saida'])) : "Não registrado.";
						?>
							<tr>
								<td><?php echo $dataSaida; ?></td>
								<td><span class="badge <?php echo $classeSaida; ?>"><?php echo htmlspecialchars($tipoSaida); ?></span></td>
									<td><?php echo $quantidadeSaida; ?></td>
								</tr>
							<?php } ?>
						</tbody>
						<tfoot>
							<tr>
								<th scope="row" colspan="2">Total de saídas</th>
								<td><strong><?= $totalSaidas ?? 'Não registrado' ?></strong></td>
							</tr>
						</tfoot>
					</table>

                    <?php
                    $relatorio = new RelatorioMatPat($resumo, ob_get_clean(), 'Relatório de Produto', 'produto', trim(($_SESSION['nome'] ?? '') . ' ' . ($_SESSION['sobrenome'] ?? '')));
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
