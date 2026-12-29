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

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);

if (!$id_pessoa || $id_pessoa < 1) {
  http_response_code(412);
  header("Location: ../index.php");
  exit();
}

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($id_pessoa, 11, 3);

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';
require_once ROOT . "/html/geral/msg.php";

$oldInput = getSessionFormData();
$fieldErrors = getSessionFormErrors();

require_once ROOT . "/controle/FuncionarioControle.php";
require_once ROOT . "/controle/AtendidoControle.php";

// Inclui display de Campos
require_once "../personalizacao_display.php";

require_once "../../dao/Conexao.php";
$pdo = Conexao::connect();
require_once "../../dao/SaudeEspecialidadeDAO.php";
$especialidadesSaude = (new SaudeEspecialidadeDAO($pdo))->listarTodas();

$informacoesFunc = '[]';
$id_pessoaForm = null;
$sobrenome = '';
$situacoes = [];
$cargos = [];
$tipos = [];
$escala = [];

$cpf = filter_input(INPUT_GET, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

if (!$cpf || strlen($cpf) < 1) {
  setSessionMsg('O CPF informado não é válido.', 'err');
  header('Location: pre_cadastro_funcionario.php');
  exit();
}

try {
  $funcionario = new FuncionarioDAO;
  $informacoesFunc = $funcionario->listarPessoaExistente($cpf);
  $id_pessoaForm = $funcionario->listarIdPessoa($cpf);
  $sobrenome = $funcionario->listarSobrenome($cpf);

  $funcionarioControle = new FuncionarioControle();
  $funcionarioControle->listarCpf();

  $situacoes = $pdo->query("SELECT * FROM situacao")->fetchAll(PDO::FETCH_ASSOC);
  // Só o administrador pode conceder o cargo de Administrador (id 1), o controller também barra
  $cargos = $pdo->query((new FuncionarioDAO())->verificaAdm($id_pessoa) ? "SELECT * FROM cargo" : "SELECT * FROM cargo WHERE id_cargo <> 1")->fetchAll(PDO::FETCH_ASSOC);
  $tipos = $pdo->query("SELECT * FROM tipo_quadro_horario;")->fetchAll(PDO::FETCH_ASSOC);
  $escala = $pdo->query("SELECT * FROM escala_quadro_horario;")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  setSessionMsg('Erro ao carregar os dados da pessoa existente.', 'err');
  header('Location: pre_cadastro_funcionario.php');
  exit();
}
?>
<!DOCTYPE html>
<html class="fixed" lang="pt-br">

<head>
  <!-- Basic -->
  <meta charset="UTF-8">
  <title>Cadastro de Funcionário</title>
  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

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
  <script src="../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="<?php echo WWW; ?>Functions/cargos.js"></script>
  <script src="../../Functions/especialidades_saude.js"></script>
  <script src="<?php echo WWW; ?>Functions/cadastro_rapido.js"></script>

  <script>
    console.log("oi");
    $(function() {
      var funcionario = <?php echo $informacoesFunc ?>;
      console.log(funcionario);
      console.log("oi");
      $.each(funcionario, function(i, item) {

        $("#nome").val(item.nome).prop('disabled', true);
        $("#sobrenome").val(item.sobrenome).prop('disabled', true);
        if (item.telefone && item.telefone !== "null" && item.telefone !== "") {
          $("#telefone").val(item.telefone).prop('disabled', true);
        } else {
          $("#telefone").val("").prop('disabled', false);
        }
        $("#orgao_emissor").val(item.orgao_emissor);
        $("#nascimento").val(alterardate(item.data_nascimento)).prop('disabled', true);
        $("#data_expedicao").val(alterardate(item.data_expedicao));
        $("#cpf").val(item.cpf).prop('disabled', true);
        $("#rg").val(item.registro_geral);
        if (item.sexo == "m") {
          $("#sexo").html("Sexo: <i class='fa fa-male'></i>");
          $("#radioM").prop('checked', true);
          $("#radioF").prop('disabled', true);

        } else if (item.sexo === "f") {
          $("#sexo").html("Sexo: <i class='fa fa-female'></i>");
          $("#radioF").prop('checked', true);
          $("#radioM").prop('disabled', true);

        } else if (item.sexo == null) {
          $("input[name=gender]").prop('disabled', false);
        }
      });

      function alterardate(data) {
        var date = data.split("/")
        return date[2] + "-" + date[1] + "-" + date[0];
      }

    });
  </script>

</head>

<body>
  <!-- start: header -->
  <div id="header"></div>
  <!-- end: header -->
  <div class="inner-wrapper">
    <!-- start: sidebar -->
    <aside id="sidebar-left" class="sidebar-left menuu"></aside>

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
            <li><span>Cadastros</span></li>
            <li><span>Funcionário</span></li>
          </ol>
          <a class="sidebar-right-toggle" aria-label="Alternar painel lateral"><i class="fa fa-chevron-left"></i></a>
        </div>
      </header>

      <?php sessionMsg(); ?>
      <div class="col-md-8 col-lg-12">
        <div class="tabs">
          <ul class="nav nav-tabs tabs-primary">
            <li class="active">
              <a href="#overview" data-toggle="tab">Cadastro de Funcionário</a>
            </li>
          </ul>
          <div class="tab-content">
            <div id="overview" class="tab-pane active">
              <form class="form-horizontal" method="POST" action="../../controle/control.php" onsubmit="return validarFuncionarioExistente()">
                <div id="clientValidationAlert" class="alert alert-danger alert-dismissible" style="display:none;">
                  <button type="button" class="close" onclick="$('#clientValidationAlert').hide()">&times;</button>
                  <span id="clientValidationAlertText"></span>
                </div>
                <h4 class="mb-xlg">Informações Pessoais</h4>
                <h5 class="obrig">Campos Obrigatórios(*)</h5>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="nome">Nome<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="text" class="form-control" name="nome" id="nome" onkeypress="return Onlychars(event)">
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="sobrenome">Sobrenome<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="text" class="form-control" name="sobrenome" id="sobrenome" onkeypress="return Onlychars(event)">
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label">Sexo<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <label><input type="radio" name="gender" id="radioM" value="m" style="margin-top: 10px; margin-left: 15px;" onclick="return exibir_reservista()" aria-label="Masculino"><i class="fa fa-male" style="font-size: 20px;"></i></label>
                    <label><input type="radio" name="gender" id="radioF" value="f" style="margin-top: 10px; margin-left: 15px;" onclick="return esconder_reservista()" aria-label="Feminino"><i class="fa fa-female" style="font-size: 20px;"></i> </label>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="telefone">Telefone<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="text" class="form-control" maxlength="14" minlength="14" name="telefone" id="telefone" placeholder="Ex: (22)99999-9999" onkeypress="return Onlynumbers(event)" onkeyup="mascara('(##)#####-####',this,event)">
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="nascimento">Nascimento<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="date" placeholder="dd/mm/aaaa" maxlength="10" class="form-control" name="nascimento" id="nascimento" max=<?php echo date('Y-m-d'); ?>>
                  </div>
                </div>
                <hr class="dotted short">
                <h4 class="mb-xlg doch4">Documentação</h4>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="cpf">Número do CPF<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="text" class="form-control<?= isset($fieldErrors['cpf']) ? ' is-invalid' : '' ?>" id="cpf" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14" onblur="validarCPF(this.value)" onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##',this,event)" value="<?= htmlspecialchars($oldInput['cpf'] ?? ($cpf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <p id="error_cpf" class="help-block text-danger" style="display: <?= isset($fieldErrors['cpf']) ? 'block' : 'none' ?>;">
                      <?= isset($fieldErrors['cpf']) ? htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') : '' ?>
                    </p>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="rg" id="label_rg">Número do RG</label>
                  <div class="col-md-6">
                    <input type="text" class="form-control<?= isset($fieldErrors['rg']) ? ' is-invalid' : '' ?>" name="rg" id="rg" onkeypress="return Onlynumbers(event)" placeholder="Ex: 22.222.222-2" onkeyup="mascara('##.###.###-#',this,event)" value="<?= htmlspecialchars($oldInput['rg'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <p id="error_rg" class="help-block text-danger" style="display: <?= isset($fieldErrors['rg']) ? 'block' : 'none' ?>;">
                      <?= isset($fieldErrors['rg']) ? htmlspecialchars($fieldErrors['rg'], ENT_QUOTES, 'UTF-8') : '' ?>
                    </p>
                  </div>
                </div>
                <div id="campos_rg" class="hidden">
                  <div class="form-group">
                    <label class="col-md-3 control-label" for="orgao_emissor" id="label_orgao_emissor">Órgão Emissor</label>
                    <div class="col-md-6">
                      <input type="text" class="form-control<?= isset($fieldErrors['orgao_emissor']) ? ' is-invalid' : '' ?>" name="orgao_emissor" id="orgao_emissor" onkeypress="return Onlychars(event)" value="<?= htmlspecialchars($oldInput['orgao_emissor'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                      <p id="error_orgao_emissor" class="help-block text-danger" style="display: <?= isset($fieldErrors['orgao_emissor']) ? 'block' : 'none' ?>;">
                        <?= isset($fieldErrors['orgao_emissor']) ? htmlspecialchars($fieldErrors['orgao_emissor'], ENT_QUOTES, 'UTF-8') : '' ?>
                      </p>
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-3 control-label" for="data_expedicao" id="label_data_expedicao">Data de expedição</label>
                    <div class="col-md-6">
                      <input type="date" class="form-control<?= isset($fieldErrors['data_expedicao']) ? ' is-invalid' : '' ?>" maxlength="10" placeholder="dd/mm/aaaa" name="data_expedicao" id="data_expedicao" max=<?php echo date('Y-m-d'); ?> value="<?= htmlspecialchars($oldInput['data_expedicao'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                      <p id="error_data_expedicao" class="help-block text-danger" style="display: <?= isset($fieldErrors['data_expedicao']) ? 'block' : 'none' ?>;">
                        <?= isset($fieldErrors['data_expedicao']) ? htmlspecialchars($fieldErrors['data_expedicao'], ENT_QUOTES, 'UTF-8') : '' ?>
                      </p>
                    </div>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="profileCompany"></label>
                  <div class="col-md-6">
                    <p id="cpfInvalido" style="display: none; color: #b30000">CPF INVÁLIDO!</p>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="data_admissao">Data de Admissão<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <input type="date" placeholder="dd/mm/aaaa" maxlength="10" class="form-control<?= isset($fieldErrors['data_admissao']) ? ' is-invalid' : '' ?>" name="data_admissao" id="data_admissao" max=<?php echo date('Y-m-d'); ?> required value="<?= htmlspecialchars($oldInput['data_admissao'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <p id="error_data_admissao" class="help-block text-danger" style="display: <?= isset($fieldErrors['data_admissao']) ? 'block' : 'none' ?>;">
                      <?= isset($fieldErrors['data_admissao']) ? htmlspecialchars($fieldErrors['data_admissao'], ENT_QUOTES, 'UTF-8') : '' ?>
                    </p>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="situacao">Situação<sup class="obrig">*</sup></label>
                  <a href="#" role="button" onclick="adicionar_situacao(); return false;" title="Cadastrar situação" aria-label="Adicionar situação"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                  <div class="col-md-6">
                    <select class="form-control input-lg mb-md" name="situacao" id="situacao" required>
                      <option selected disabled>Selecionar</option>
                      <?php
                      foreach ($situacoes as $situacao) {
                        $selected = isset($oldInput['situacao']) && $oldInput['situacao'] == $situacao['id_situacao'] ? ' selected' : '';
                        echo "<option value=\"" . htmlspecialchars($situacao['id_situacao']) . "\"" . $selected . ">" . htmlspecialchars($situacao['situacoes']) . "</option>";
                      }
                      ?>
                    </select>
                  </div>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="cargo">Cargo<sup class="obrig">*</sup></label>
                  <a href="#" role="button" onclick="adicionar_cargo(); return false;" title="Cadastrar cargo" aria-label="Adicionar cargo"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                  <div class="col-md-6">
                    <select class="form-control input-lg mb-md" name="cargo" id="cargo" required>
                      <option selected disabled>Selecionar</option>
                      <?php
                      foreach ($cargos as $cargo) {
                        $selected = isset($oldInput['cargo']) && $oldInput['cargo'] == $cargo['id_cargo'] ? ' selected' : '';
                        echo "<option value=\"" . htmlspecialchars($cargo['id_cargo']) . "\"" . $selected . ">" . htmlspecialchars($cargo['cargo']) . "</option>";
                      }
                      ?>
                    </select>
                  </div>
                </div>

                <div class="form-group">
                  <label class="col-md-3 control-label" for="especialidades_saude">Especialidades de Saúde</label>
                  <div class="col-md-6">
                    <select class="form-control input-lg mb-md" name="especialidades[]" id="especialidades_saude" multiple size="4">
                      <?php foreach ($especialidadesSaude as $especialidade): ?>
                        <option value="<?= (int) $especialidade['id'] ?>" <?= in_array((string) $especialidade['id'], array_map('strval', (array) ($oldInput['especialidades'] ?? [])), true) ? 'selected' : '' ?>><?= htmlspecialchars($especialidade['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></option>
                      <?php endforeach; ?>
                    </select>
                    <small>Opcional. Selecione uma ou mais especialidades.</small>
                  </div>
                  <button type="button" class="btn btn-default" onclick="adicionarEspecialidadeSaude('especialidades_saude')" aria-label="Adicionar especialidade"><i class="fas fa-plus"></i></button>
                </div>

                <div class="form-group">
                  <label class="col-md-3 control-label" for="escala_input">Escala<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <select class="form-control input-lg mb-md" name="escala" id="escala_input" required>
                      <option selected disabled value="">Selecionar</option>
                      <?php
                      foreach ($escala as $key => $value) {
                        $selected = isset($oldInput['escala']) && $oldInput['escala'] == $value['id_escala'] ? ' selected' : '';
                        echo ("<option value=\"" . htmlspecialchars($value['id_escala']) . "\"" . $selected . ">" . htmlspecialchars($value['descricao']) . "</option>");
                      }
                      ?>
                    </select>
                  </div>
                  <a href="../quadro_horario/adicionar_escala.php" aria-label="Adicionar escala"><i class="fas fa-plus w3-xlarge"></i></a>
                </div>
                <div class="form-group">
                  <label class="col-md-3 control-label" for="tipoCargaHoraria_input">Tipo<sup class="obrig">*</sup></label>
                  <div class="col-md-6">
                    <select class="form-control input-lg mb-md" name="tipoCargaHoraria" id="tipoCargaHoraria_input" required>
                      <option selected disabled value="">Selecionar</option>
                      <?php
                      foreach ($tipos as $tipo) {
                        $selected = isset($oldInput['tipoCargaHoraria']) && $oldInput['tipoCargaHoraria'] == $tipo['id_tipo'] ? ' selected' : '';
                        echo "<option value=\"" . htmlspecialchars($tipo['id_tipo']) . "\"" . $selected . ">" . htmlspecialchars($tipo['descricao']) . "</option>";
                      }
                      ?>
                    </select>
                  </div>
                  <a href="../quadro_horario/adicionar_tipo_quadro_horario.php" aria-label="Adicionar tipo de carga horária"><i class="fas fa-plus w3-xlarge"></i></a>
                </div>
                <div class="form-group" id="reservista1" style="display: none">
                  <label class="col-md-3 control-label" for="certificado_reservista_numero">Número do certificado reservista</label>
                  <div class="col-md-6">
                    <input type="text" name="certificado_reservista_numero" id="certificado_reservista_numero" class="form-control num_reservista">
                  </div>
                </div>
                <div class="form-group" id="reservista2" style="display: none">
                  <label class="col-md-3 control-label" for="certificado_reservista_serie">Série do certificado reservista</label>
                  <div class="col-md-6">
                    <input type="text" name="certificado_reservista_serie" id="certificado_reservista_serie" class="form-control serie_reservista">
                  </div>
                </div>

                <div class="panel-footer">
                  <div class="row">
                    <div class="col-md-9 col-md-offset-3">
                      <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                      <?= Csrf::inputField() ?>
                      <input type="hidden" name="id_pessoa" value="<?php echo $id_pessoaForm ?>">
                      <input type="hidden" name="sobrenome" value="<?php echo $sobrenome ?>">
                      <input type="hidden" name="metodo" value="incluirExistente">
                      <input id="enviar" type="submit" class="btn btn-primary" value="Salvar" onclick="return validarFuncionarioExistente()">
                      <input type="reset" class="btn btn-default">
                    </div>
                  </div>
                </div>
              </form>
              <!-- end: page -->
    </section>
  </div>
  </section>
  <script src="//maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js"></script>

  <!-- JQuery Online -->
  <script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

  <!-- JQuery Local -->
  <script src="../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="https://requirejs.org/docs/release/2.3.6/r.js"></script>
  <style type="text/css">
    .btn span.fa-check {
      opacity: 0;
    }

    .btn.active span.fa-check {
      opacity: 1;
    }

    .obrig {
      color: rgb(255, 0, 0);
    }
  </style>
  <script type="text/javascript">
    function validarFuncionario() {
      var btn = $("#enviar");
      var cpf_cadastrado = (<?php echo $_SESSION['cpf_funcionario']; ?>);
      var cpf = (($("#cpf").val()).replaceAll(".", "")).replaceAll("-", "");
      console.log(this);
      $.each(cpf_cadastrado, function(i, item) {
        if (item.cpf == cpf) {
          alert("Cadastro não realizado! O CPF informado já está cadastrado no sistema");
          btn.attr('disabled', 'disabled');
          return false;
        }
      });

      var sexo = document.querySelector('input[name="gender"]:checked').value;

      var rg = document.getElementById('rg').value;

      var orgao_emissor = document.getElementById('orgao_emissor').value;

      var dt_expedicao = document.getElementById('data_expedicao').value;

      var dt_admissao = document.getElementById('data_admissao').value;

      var a = document.getElementById('situacao');
      var situacao = a.options[a.selectedIndex].text;

      var b = document.getElementById('cargo');
      var cargo = b.options[b.selectedIndex].text;

      var c = document.getElementById('escala_input');
      var escala = c.options[c.selectedIndex].text;

      var d = document.getElementById('tipoCargaHoraria_input');
      var tipo = d.options[d.selectedIndex].text;

      if (sexo && rg && orgao_emissor && dt_expedicao && dt_admissao && situacao && cargo && escala && tipo) {
        alert("Cadastrado com sucesso!");
      }
    }

    function numero_residencial() {

      if ($("#numResidencial").prop('checked')) {

        document.getElementById("numero_residencia").disabled = true;

      } else {

        document.getElementById("numero_residencia").disabled = false;

      }
    }

    function exibir_reservista() {

      $("#reservista1").show();
      $("#reservista2").show();
    }

    function esconder_reservista() {

      $('.num_reservista').val("");
      $('.serie_reservista').val("");

      $("#reservista1").hide();
      $("#reservista2").hide();
    }

    function limpa_formulário_cep() {
      //Limpa valores do formulário de cep.
      document.getElementById('rua').value = ("");
      document.getElementById('bairro').value = ("");
      document.getElementById('cidade').value = ("");
      document.getElementById('uf').value = ("");
      document.getElementById('ibge').value = ("");
    }

    function meu_callback(conteudo) {
      if (!("erro" in conteudo)) {
        //Atualiza os campos com os valores.
        document.getElementById('rua').value = (conteudo.logradouro);
        document.getElementById('bairro').value = (conteudo.bairro);
        document.getElementById('cidade').value = (conteudo.localidade);
        document.getElementById('uf').value = (conteudo.uf);
        document.getElementById('ibge').value = (conteudo.ibge);
      } //end if.
      else {
        //CEP não Encontrado.
        limpa_formulário_cep();
        alert("CEP não encontrado.");
      }
    }

    function pesquisacep(valor) {

      //Nova variável "cep" somente com dígitos.
      var cep = valor.replace(/\D/g, '');

      //Verifica se campo cep possui valor informado.
      if (cep != "") {

        //Expressão regular para validar o CEP.
        var validacep = /^[0-9]{8}$/;

        //Valida o formato do CEP.
        if (validacep.test(cep)) {

          //Preenche os campos com "..." enquanto consulta webservice.
          document.getElementById('rua').value = "...";
          document.getElementById('bairro').value = "...";
          document.getElementById('cidade').value = "...";
          document.getElementById('uf').value = "...";
          document.getElementById('ibge').value = "...";

          //Cria um elemento javascript.
          var script = document.createElement('script');

          //Sincroniza com o callback.
          script.src = 'https://viacep.com.br/ws/' + cep + '/json/?callback=meu_callback';

          //Insere script no documento e carrega o conteúdo.
          document.body.appendChild(script);

        } //end if.
        else {
          //cep é inválido.
          limpa_formulário_cep();
          alert("Formato de CEP inválido.");
        }
      } //end if.
      else {
        //cep sem valor, limpa formulário.
        limpa_formulário_cep();
      }

    };

    function validarCPF(strCPF) {

      if (!testaCPF(strCPF)) {
        $('#cpfInvalido').show();
        document.getElementById("enviar").disabled = true;

      } else {
        $('#cpfInvalido').hide();

        document.getElementById("enviar").disabled = false;
      }
    }

    function clearValidationFeedbackExistente() {
      $('.form-control').removeClass('is-invalid');
      $('.help-block.text-danger').hide();
      $('#clientValidationAlert').hide();
      $('#clientValidationAlertText').text('');
    }

    function showClientAlertExistente(message) {
      $('#clientValidationAlertText').text(message);
      $('#clientValidationAlert').show();
    }

    function showFieldErrorExistente(fieldId, message) {
      $('#' + fieldId).addClass('is-invalid');
      $('#error_' + fieldId).text(message).show();
    }

    function validarFuncionarioExistente() {
      clearValidationFeedbackExistente();
      var dt_nasc = document.getElementById('nascimento').value;
      var dt_admissao = document.getElementById('data_admissao').value;
      if (dt_nasc && dt_admissao) {
        var nascimentoObj = new Date(dt_nasc);
        var admissaoObj = new Date(dt_admissao);
        var minAdmissao = new Date(nascimentoObj);
        minAdmissao.setFullYear(minAdmissao.getFullYear() + 14);

        if (admissaoObj < minAdmissao) {
          showClientAlertExistente('A data de admissão deve respeitar a idade mínima de 14 anos do funcionário.');
          showFieldErrorExistente('data_admissao', 'Data de admissão deve respeitar 14 anos mínimos.');
          return false;
        }
      }

      var data_expedicao = document.getElementById('data_expedicao').value;
      if (dt_nasc && data_expedicao && data_expedicao < dt_nasc) {
        showClientAlertExistente('A data de expedição não pode ser anterior à data de nascimento.');
        showFieldErrorExistente('data_expedicao', 'Data de expedição deve ser posterior à data de nascimento.');
        return false;
      }

      return true;
    }

    function gerarSituacao() {
      url = '../../dao/exibir_situacao.php';
      $.ajax({
        data: '',
        type: "POST",
        url: url,
        async: true,
        success: function(response) {
          var situacoes = response;
          $('#situacao').empty();
          $('#situacao').append('<option selected disabled>Selecionar</option>');
          $.each(situacoes, function(i, item) {
            $('#situacao').append('<option value="' + item.id_situacao + '">' + item.situacoes + '</option>');
          });
        },
        dataType: 'json'
      });
    }

    function adicionar_situacao() {
      // Modal de cadastro rápido (Functions/cadastro_rapido.js)
      if (window.WegiaCadastroRapido) {
        WegiaCadastroRapido.situacao();
        return;
      }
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
        success: function(response) {
          gerarSituacao();
        },
        dataType: 'text'
      })
    }

    $(function() {

      $("#header").load("../header.php");
      $(".menuu").load("../menu.php");
    });
  </script>
  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>

  <!-- javascript functions -->
  <script src="../../Functions/onlyNumbers.js"></script>
  <script src="../../Functions/onlyChars.js"></script>
  <script src="../../Functions/mascara.js"></script>
  <script src="../../Functions/lista.js"></script>
  <script src="<?php echo WWW; ?>Functions/testaCPF.js"></script>
  <script language="JavaScript">
    var numValidos = "0123456789-()";
    var num1invalido = "78";
    var i;

    function validarTelefone() {
      //Verificando quantos dígitos existem no campo, para controlarmos o looping;
      digitos = document.form1.telefone.value.length;

      for (i = 0; i < digitos; i++) {
        if (numValidos.indexOf(document.form1.telefone.value.charAt(i), 0) == -1) {
          alert("Apenas números são permitidos no campo Telefone!");
          document.form1.telefone.select();
          return false;
        }
        if (i == 0) {
          if (num1invalido.indexOf(document.form1.telefone.value.charAt(i), 0) != -1) {
            alert("Número de telefone inválido!");
            document.form1.telefone.select();
            return false;
          }
        }
      }
    }
  </script>
  <!-- Vendor -->
  <script src="../../assets/vendor/jquery/jquery.js"></script>
  <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
  <script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
  <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
  <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>
  <script src="../../Functions/campos_rg.js"></script>

  <div align="right">
    <iframe src="https://www.wegia.org/software/footer/pessoa.html" width="200" height="60" style="border:none;" title="Rodapé"></iframe>
  </div>
</body>

</html>
