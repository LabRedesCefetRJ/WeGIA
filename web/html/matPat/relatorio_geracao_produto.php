<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE)
   session_start();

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

require_once ROOT . "/dao/Conexao.php";

function quickQuery($query, $column)
{
	$pdo = Conexao::connect();
	$res = $pdo->query($query);
	$res = $res->fetchAll(PDO::FETCH_ASSOC);
	return $res[0][$column];
}

require_once ROOT . '/html/relatorios/RelatorioMatPat.php';
require_once ROOT . '/html/relatorios/MediaConsumo.php';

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
					$pdo = Conexao::connect();

					if ($_SERVER["REQUEST_METHOD"] == "POST") {
						$idAlmoxarifado = isset($_POST['almoxarifado']) ? $_POST['almoxarifado'] : null;
						$idProduto = isset($_POST['produto']) ? $_POST['produto'] : null;
						$dataInicio = isset($_POST['data_inicio']) ? $_POST['data_inicio'] : null;
						$dataFim = isset($_POST['data_fim']) ? $_POST['data_fim'] : null;
						if ($dataInicio && $dataFim && $dataInicio > $dataFim) {
							exit('Aviso: A data de início é maior que a data de fim.');
						}
						$tipoMedia = $_POST['tipo_media'] ?? 'dia';
						if (!in_array($tipoMedia, ['dia', 'mes', 'ano'], true)) {
							$tipoMedia = 'dia';
						}
					}
					?>

					<?php
					try {
						if ($idProduto && $idAlmoxarifado) {
							$query = "
									SELECT
										entrada.data AS data_entrada,
										entrada.hora AS hora_entrada,
										almoxarifado.descricao_almoxarifado,
										produto.descricao,
										categoria_produto.descricao_categoria,
										unidade.descricao_unidade as unidade,
										ientrada.qtd AS quantidade_entrada,
										tipo_entrada.descricao AS descricao_tipo_entrada,
										estoque.qtd AS estoque_atual
									FROM
										ientrada
									JOIN
										entrada ON ientrada.id_entrada = entrada.id_entrada
									JOIN
										almoxarifado ON entrada.id_almoxarifado = almoxarifado.id_almoxarifado
									JOIN
										produto ON ientrada.id_produto = produto.id_produto
									LEFT JOIN
										categoria_produto ON produto.id_categoria_produto = categoria_produto.id_categoria_produto
									LEFT JOIN
										unidade ON unidade.id_unidade = produto.id_unidade
									LEFT JOIN
										tipo_entrada ON entrada.id_tipo = tipo_entrada.id_tipo
									LEFT JOIN
										estoque ON estoque.id_produto = produto.id_produto
										AND estoque.id_almoxarifado = almoxarifado.id_almoxarifado
									WHERE
    									almoxarifado.id_almoxarifado = :idAlmoxarifado
    									AND produto.id_produto = :idProduto
    									AND produto.ativo = 1
    									AND produto.oculto = false
    									AND ientrada.oculto = false
    									AND entrada.ativo = 1
    									AND almoxarifado.ativo = 1";

							$paramsEntradas = [':idProduto' => $idProduto, ':idAlmoxarifado' => $idAlmoxarifado];
							if ($dataInicio) {
								$query .= " AND entrada.data >= :data_inicio";
								$paramsEntradas[':data_inicio'] = $dataInicio;
							}
							if ($dataFim) {
								$query .= " AND entrada.data <= :data_fim";
								$paramsEntradas[':data_fim'] = $dataFim;
							}

							$stmtEntradas = $pdo->prepare($query);
							$stmtEntradas->execute($paramsEntradas);

							if ($stmtEntradas->rowCount() > 0) {
								$entradas = $stmtEntradas->fetchAll(PDO::FETCH_ASSOC);
							} else {
								$entradas = [];
							}
						}
					} catch (PDOException $e) {
						error_log('Erro ao consultar entradas no relatório de produto: ' . $e->getMessage());
						$entradas = null;
					}

					try {
						$query = "
								SELECT
									saida.data AS data_saida,
									saida.hora AS hora_saida,
									almoxarifado.descricao_almoxarifado,
									produto.descricao,
									categoria_produto.descricao_categoria,
									unidade.descricao_unidade as unidade,
									isaida.qtd AS quantidade_saida,
									tipo_saida.descricao AS descricao_tipo_saida
								FROM
									isaida
								JOIN
									saida ON isaida.id_saida = saida.id_saida
								JOIN
									almoxarifado ON saida.id_almoxarifado = almoxarifado.id_almoxarifado
								JOIN
									produto ON isaida.id_produto = produto.id_produto
								LEFT JOIN
									categoria_produto ON produto.id_categoria_produto = categoria_produto.id_categoria_produto
								LEFT JOIN
									unidade ON unidade.id_unidade = produto.id_unidade
								LEFT JOIN
									tipo_saida ON saida.id_tipo = tipo_saida.id_tipo
								WHERE
    								almoxarifado.id_almoxarifado = :idAlmoxarifado
    								AND produto.id_produto = :idProduto
    								AND produto.ativo = 1
    								AND produto.oculto = false
    								AND isaida.oculto = false
    								AND saida.ativo = 1
    								AND almoxarifado.ativo = 1";

						if ($dataInicio && $dataFim) {
    						$query .= " AND saida.data BETWEEN :data_inicio AND :data_fim";
						} elseif ($dataInicio) {
    						$query .= " AND saida.data >= :data_inicio";
						} elseif ($dataFim) {
    						$query .= " AND saida.data <= :data_fim";
						}

						$stmtSaidas = $pdo->prepare($query);
						$stmtSaidas->bindParam(':idProduto', $idProduto, PDO::PARAM_INT);
						$stmtSaidas->bindParam(':idAlmoxarifado', $idAlmoxarifado, PDO::PARAM_INT);

						if ($dataInicio) {
    						$stmtSaidas->bindParam(':data_inicio', $dataInicio, PDO::PARAM_STR);
						}
						if ($dataFim) {
    						$stmtSaidas->bindParam(':data_fim', $dataFim, PDO::PARAM_STR);
						}

						$stmtSaidas->execute();

						if ($stmtSaidas->rowCount() > 0) {
							$saidas = $stmtSaidas->fetchAll(PDO::FETCH_ASSOC);
						} else {
							$saidas = [];
						}
					} catch (PDOException $e) {
						error_log('Erro ao consultar saidas no relatório de produto: ' . $e->getMessage());
						$saidas = null;
					}

					?>

                    <?php
                    $totalEntradas = isset($entradas) ? array_sum(array_column($entradas, 'quantidade_entrada')) : null;
                    $totalSaidas = isset($saidas) ? array_sum(array_column($saidas, 'quantidade_saida')) : null;
                    $paramsProduto = [':id' => $idProduto, ':almox' => $idAlmoxarifado];
                    $divisorSql = MediaConsumo::divisorSql(
                        ['inicio' => $dataInicio, 'fim' => $dataFim], $tipoMedia, $paramsProduto
                    );
                    $consultaResumo = $pdo->prepare("SELECT p.descricao, c.descricao_categoria, u.descricao_unidade AS unidade,
                        e.qtd AS estoque_atual, $divisorSql AS divisor
                        FROM produto p
                        LEFT JOIN categoria_produto c ON c.id_categoria_produto = p.id_categoria_produto
                        LEFT JOIN unidade u ON u.id_unidade = p.id_unidade
                        LEFT JOIN estoque e ON e.id_produto = p.id_produto AND e.id_almoxarifado = :almox
                        WHERE p.id_produto = :id");
                    $consultaResumo->execute($paramsProduto);
                    $produtoResumo = $consultaResumo->fetch(PDO::FETCH_ASSOC);
                    $nomeProduto = $produtoResumo['descricao'] ?? 'Não registrado';
                    $unidadeMedia = ['dia' => 'dia', 'mes' => 'mês', 'ano' => 'ano'][$tipoMedia];
                    $mediaConsumo = 'Não registrado';
                    $divisor = (float) ($produtoResumo['divisor'] ?? 0);
                    if ($totalSaidas !== null && $divisor > 0) {
                        $media = $totalSaidas / $divisor;
                        $mediaConsumo = number_format($media, 2, ',', '.') . ' /' . $unidadeMedia;
                    }
                    $consultaResumo = $pdo->prepare('SELECT descricao_almoxarifado FROM almoxarifado WHERE id_almoxarifado = :id');
                    $consultaResumo->execute([':id' => $idAlmoxarifado]);
                    $nomeAlmoxarifado = $consultaResumo->fetchColumn() ?: 'Não registrado';
                    $resumo = [
                        'Produto' => $nomeProduto,
                        'Almoxarifado' => $nomeAlmoxarifado,
                        'Período' => RelatorioMatPat::periodo($dataInicio, $dataFim),
                    ];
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
