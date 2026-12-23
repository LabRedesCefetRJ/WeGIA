<?php

require_once __DIR__ . '/../seguranca/security_headers.php';
require_once __DIR__ . '/../../config.php';

if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}
if (!isset($_SESSION['usuario'])) {
    header('Location: ' . WWW . 'index.php');
    exit;
}

require_once __DIR__ . '/../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 27, 3);
require_once ROOT . '/html/personalizacao_display.php';
$editando = isset($_GET['id']);
?>
<!doctype html>
<html lang="pt-BR" class="fixed">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $editando ? 'Editar requisição' : 'Cadastrar requisição' ?></title>
    <link rel="icon" href="<?php display_campo('Logo', 'file'); ?>" type="image/x-icon">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/font-awesome/css/font-awesome.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/vendor/select2/select2.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/skins/default.css">
    <link rel="stylesheet" href="<?= WWW ?>assets/stylesheets/theme-custom.css">
    <script src="<?= WWW ?>assets/vendor/modernizr/modernizr.js"></script>
</head>
<body>
<section class="body">
    <div id="header"></div>
    <div class="inner-wrapper">
        <aside id="sidebar-left" class="sidebar-left menuu"></aside>

        <main class="content-body">
            <header class="page-header">
                <h2>Cadastro</h2>
                <div class="right-wrapper pull-right">
                    <ol class="breadcrumbs">
                        <li><a href="<?= WWW ?>html/home.php" aria-label="Início"><i class="fa fa-home" aria-hidden="true"></i></a></li>
                        <li><a href="minhasRequisicoes.php">Minhas requisições</a></li>
                        <li><span>Cadastro</span></li>
                    </ol>
                    <a class="sidebar-right-toggle"><i class="fa fa-chevron-left" aria-hidden="true"></i></a>
                </div>
            </header>

            <div class="row">
                <div class="col-md-12">
                    <section class="panel">
                        <header class="panel-heading">
                            <h1 class="panel-title"><?= $editando ? 'Editar requisição' : 'Registro de requisição' ?></h1>
                        </header>

                        <?php require __DIR__ . '/formulario_requisicao.php'; ?>
                    </section>
                </div>
            </div>


            <footer class="text-right">
                <iframe src="https://www.wegia.org/software/footer/matPat.html" title="Logos de Material e Patrimônio" width="200" height="60" style="border:none;"></iframe>
            </footer>
        </main>
    </div>
</section>

<script src="<?= WWW ?>assets/vendor/jquery/jquery.min.js"></script>
<script src="<?= WWW ?>assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
<script src="<?= WWW ?>assets/vendor/bootstrap/js/bootstrap.js"></script>
<script src="<?= WWW ?>assets/vendor/select2/select2.js"></script>
<script src="<?= WWW ?>assets/vendor/nanoscroller/nanoscroller.js"></script>
<script src="<?= WWW ?>assets/vendor/magnific-popup/magnific-popup.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.custom.js"></script>
<script src="<?= WWW ?>assets/javascripts/theme.init.js"></script>
<script>
    $(function () {
        $('#header').load('<?= WWW ?>html/header.php');
        $('.menuu').load('<?= WWW ?>html/menu.php');
    });
</script>
<?php if (defined('API_BASE_URL')): ?>
<?php require ROOT . '/Functions/authenticatedRequest.php'; ?>
<script src="<?= WWW ?>assets/javascripts/formulario-requisicao.js"></script>
<script>
    const idEdicao = new URLSearchParams(window.location.search).get('id');
    iniciarFormularioRequisicao(document, idEdicao, () => window.location.assign('minhasRequisicoes.php'));
</script>
<?php endif; ?>
</body>
</html>
