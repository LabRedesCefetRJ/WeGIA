<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();
if (!isset($_SESSION['usuario'])) {
    header("Location: ../../index.php");
    exit();
}
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 13, 3);

require_once ROOT . "/controle/VoluntarioControle.php";
require_once ROOT . "/classes/Voluntario.php";
require_once ROOT . "/html/personalizacao_display.php";
require_once ROOT . "/dao/Conexao.php";

$dataNascimentoMaxima = Voluntario::getDataNascimentoMaxima();
$dataNascimentoMinima = Voluntario::getDataNascimentoMinima();

$erro = null;
if (isset($_SESSION['erro'])) {
    $erro = $_SESSION['erro'];
    unset($_SESSION['erro']);
}
if (isset($_GET['msg'])) {
    $erro = $_GET['msg'];
}

$cpf = filter_input(INPUT_GET, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

if (!$cpf || strlen($cpf) < 1) {
    http_response_code(400);
    echo "O CPF informado não é válido.";
    exit();
}

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);
require_once ROOT . '/dao/PessoaDAO.php';
$pessoaDAO = new PessoaDAO();
$adm_configurado = $pessoaDAO->verificaAdmConfigurado($id_pessoa);

$pdo = Conexao::connect();

$stmt = $pdo->prepare("SELECT * FROM pessoa WHERE cpf = :cpf");
$stmt->bindParam(':cpf', $cpf);
$stmt->execute();
$pessoa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pessoa) {
    http_response_code(404);
    echo "Pessoa não encontrada.";
    exit();
}

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
$situacao = $mysqli->query("SELECT * FROM situacao");
$cargo = $mysqli->query("SELECT * FROM cargo");
require_once ROOT . '/classes/Csrf.php';
?>
<!DOCTYPE html>
<html class="fixed">

<head>
    <meta charset="UTF-8">
    <title>Cadastro de Voluntário</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
    <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
    <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
    <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
    <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
    <script src="../../assets/vendor/modernizr/modernizr.js"></script>
    <script src="../../assets/vendor/jquery/jquery.min.js"></script>
    <script src="../../assets/javascripts/theme.js"></script>
    <script src="../../assets/javascripts/theme.custom.js"></script>
    <script src="../../assets/javascripts/theme.init.js"></script>
    <script src="<?php echo WWW; ?>Functions/cargos.js"></script>
    <script src="<?php echo WWW; ?>Functions/cadastro_rapido.js"></script>

    <script>
        function gerarSituacao() {
            url = '../../dao/exibir_situacao.php';
            $.ajax({
                data: '',
                type: "POST",
                url: url,
                async: true,
                success: function (response) {
                    var situacoes = response;
                    $('#situacao').empty();
                    $('#situacao').append('<option selected disabled>Selecionar</option>');
                    $.each(situacoes, function (i, item) {
                        $('#situacao').append('<option value="' + item.id_situacao + '">' + item.situacoes + '</option>');
                    });
                },
                dataType: 'json'
            });
        }
        function adicionar_situacao() {
            url = '../../dao/adicionar_situacao.php';
            var situacao = window.prompt("Cadastre uma Nova Situação:");
            if (!situacao) {
                return
            }
            situacao = situacao.trim();
            if (situacao == '') {
                return
            }

            data = 'situacao=' + situacao;

            console.log(data);
            $.ajax({
                type: "POST",
                url: url,
                data: data,
                success: function (response) {
                    gerarSituacao();
                },
                dataType: 'text'
            })
        }

        $(function () {
            var pessoa = <?php echo json_encode($pessoa); ?>;
            $("#nome").val(pessoa.nome).prop('readonly', true);
            $("#sobrenome").val(pessoa.sobrenome).prop('readonly', true);
            $("#cpf").val(pessoa.cpf).prop('readonly', true);
            if (pessoa.data_nascimento) {
                var date = pessoa.data_nascimento.split("/");
                if (date.length === 3) {
                    $("#nascimento").val(date[2] + "-" + date[1] + "-" + date[0]).prop('readonly', true);
                } else {
                    $("#nascimento").val(pessoa.data_nascimento).prop('readonly', true);
                }
            }
            if (pessoa.sexo == "m") {
                $("#radioM").prop('checked', true);
                $("input[id=radioF]").prop('disabled', true);
            } else if (pessoa.sexo == "f") {
                $("#radioF").prop('checked', true);
                $("input[id=radioM]").prop('disabled', true);
            }
        });
    </script>

    <script src="../../Functions/onlyNumbers.js"></script>
    <script src="../../Functions/onlyChars.js"></script>
    <script src="../../Functions/mascara.js"></script>
    <script src="<?php echo WWW; ?>Functions/testaCPF.js"></script>

    <style type="text/css">
        .obrig {
            color: rgb(255, 0, 0);
        }
    </style>
</head>

<body>
    <section class="body">
        <div id="header"></div>
        <div class="inner-wrapper">
            <aside id="sidebar-left" class="sidebar-left menuu"></aside>
            <section role="main" class="content-body">
                <header class="page-header">
                    <h2>Cadastro Voluntário</h2>
                </header>
                <div class="row" id="formulario">
                    <?php if ($erro): ?>
                        <div style="color: red; font-weight: bold; text-align:center">
                            <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <?php
                    endif; ?>
                    <div class="col-md-12 col-lg-12">
                        <form class="form-horizontal" method="POST" action="../../controle/control.php">
                            <div class="panel-body">
                                <h4 class="mb-xlg">Informações Pessoais</h4>
                                <h5 class="obrig">Campos Obrigatórios (*)</h5>
                                <div class="form-group">
                                    <label class="col-md-3 control-label" for="profileFirstName">Nome<sup
                                            class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <input type="text"
                                            class="form-control<?= isset($fieldErrors['nome']) ? ' is-invalid' : '' ?>"
                                            name="nome" id="nome" onkeypress="return Onlychars(event)" required readonly
                                            value="<?= htmlspecialchars($oldInput['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <p id="error_nome" class="help-block text-danger"
                                            style="display: <?= isset($fieldErrors['nome']) ? 'block' : 'none' ?>;">
                                            <?= isset($fieldErrors['nome']) ? htmlspecialchars($fieldErrors['nome'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Sobrenome<sup class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <input type="text"
                                            class="form-control<?= isset($fieldErrors['sobrenome']) ? ' is-invalid' : '' ?>"
                                            name="sobrenome" id="sobrenome" onkeypress="return Onlychars(event)"
                                            required readonly
                                            value="<?= htmlspecialchars($oldInput['sobrenome'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <p id="error_sobrenome" class="help-block text-danger"
                                            style="display: <?= isset($fieldErrors['sobrenome']) ? 'block' : 'none' ?>;">
                                            <?= isset($fieldErrors['sobrenome']) ? htmlspecialchars($fieldErrors['sobrenome'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label" for="cpf">Número do CPF<sup
                                            class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <input type="text"
                                            class="form-control<?= isset($fieldErrors['cpf']) ? ' is-invalid' : '' ?>"
                                            id="cpf" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14"
                                            onblur="validarCPF(this.value)" onkeypress="return Onlynumbers(event)"
                                            onkeyup="mascara('###.###.###-##', this, event)"
                                            value="<?= htmlspecialchars($oldInput['cpf'] ?? ($cpf ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            required readonly>
                                        <p id="error_cpf" class="help-block text-danger"
                                            style="display: <?= isset($fieldErrors['cpf']) ? 'block' : 'none' ?>;">
                                            <?= isset($fieldErrors['cpf']) ? htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label" for="profileLastName">Sexo<sup
                                            class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <label><input type="radio" name="gender" id="radioM" value="m"
                                                style="margin-top: 10px; margin-left: 15px;"
                                                onclick="return exibir_reservista()" required
                                                <?= isset($oldInput['gender']) && $oldInput['gender'] === 'm' ? 'checked' : '' ?>><i class="fa fa-male" style="font-size: 20px;"></i></label>
                                        <label><input type="radio" name="gender" id="radioF" value="f"
                                                style="margin-top: 10px; margin-left: 15px;"
                                                onclick="return esconder_reservista()" <?= isset($oldInput['gender']) && $oldInput['gender'] === 'f' ? 'checked' : '' ?>><i class="fa fa-female"
                                                style="font-size: 20px;"></i> </label>

                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label" for="profileCompany">Nascimento<sup
                                            class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <input type="date" name="nascimento" id="nascimento"
                                            class="form-control<?= isset($fieldErrors['nascimento']) ? ' is-invalid' : '' ?>"
                                            min="<?= $dataNascimentoMinima ?>" max="<?= $dataNascimentoMaxima ?>"
                                            required readonly
                                            value="<?= htmlspecialchars($oldInput['nascimento'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <p id="error_nascimento" class="help-block text-danger"
                                            style="display: <?= isset($fieldErrors['nascimento']) ? 'block' : 'none' ?>;">
                                            <?= isset($fieldErrors['nascimento']) ? htmlspecialchars($fieldErrors['nascimento'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </p>
                                    </div>
                                </div>
                                <hr>
                                <h4 class="mb-xlg">Detalhes do Voluntariado</h4>
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Data de Admissão<sup
                                            class="obrig">*</sup></label>
                                    <div class="col-md-6"><input type="date" class="form-control" name="data_admissao"
                                            required></div>
                                </div>
                                <div class="form-group">
                                    <label class="col-md-3 control-label">Situação<sup class="obrig">*</sup></label>
                                    <div class="col-md-6">
                                        <select class="form-control" name="situacao" required>
                                            <option selected disabled>Selecionar</option>
                                            <?php while ($row = $situacao->fetch_array(MYSQLI_NUM)) {
                                                echo "<option value=" . $row[0] . ">" . htmlspecialchars($row[1]) . "</option>";
                                            } ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-md-3 control-label" for="inputSuccess">Cargo<sup
                                            class="obrig">*</sup></label>
                                    <a href="#" role="button" onclick="adicionar_cargo(); return false;" title="Cadastrar cargo"><i class="fas fa-plus w3-xlarge"
                                            style="margin-top: 0.75vw"></i></a>
                                    <div class="col-md-6">
                                        <select class="form-control" name="cargo" id="cargo" required>
                                            <option selected disabled>Selecionar</option>
                                            <?php
                                            while ($row = $cargo->fetch_array(MYSQLI_NUM)) {
                                                $selected = isset($oldInput['cargo']) && $oldInput['cargo'] == $row[0] ? ' selected' : '';
                                                if ($adm_configurado != 1 && $row[0] == 1) {
                                                    continue;
                                                }
                                                echo "<option value=\"" . htmlspecialchars($row[0]) . "\"" . $selected . ">" . htmlspecialchars($row[1]) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-footer">
                                <?= Csrf::inputField() ?>
                                <input type="hidden" name="nomeClasse" value="VoluntarioControle">
                                <input type="hidden" name="metodo" value="incluir">
                                <button type="submit" class="btn btn-primary">Salvar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </section>
    <script>
        $(function () {
            $("#header").load("../header.php");
            $(".menuu").load("../menu.php");
        });
    </script>
</body>

</html>