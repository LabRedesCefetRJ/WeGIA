<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if (session_status() === PHP_SESSION_NONE)
  iniciarSessaoWeb();

if (!isset($_SESSION['usuario'])) {
  header("Location: ../index.php");
  exit();
}else{
  session_regenerate_id();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

require_once "./verifica_permissao_saude.php";

require_once "../personalizacao_display.php";

require_once ROOT . "/controle/SaudeControle.php";

if (!is_numeric($_GET['id_fichamedica']) || $_GET['id_fichamedica'] < 1) {
  header("Location: ../home.php?msg_c=O parâmetro informado é incorreto, informe um inteiro positivo maior ou igual a 1.");
  exit();
}

$id = $_GET['id_fichamedica'];
// Busca sempre do banco pelo id da URL (antes vinha de um cache de arquivo
// compartilhado entre usuários e entidades - issue #1601)
$_SESSION['id_fichamedica'] = (new SaudeDAO())->listar($id);
if (empty(json_decode($_SESSION['id_fichamedica'], true))) {
  $_SESSION['msg'] = "Ficha médica não encontrada.";
  $_SESSION['tipo'] = "error";
  header('Location: ../home.php');
  exit();
}
$_SESSION['id_upload_med'] = $id;
require_once "../../dao/Conexao.php";
$pdo = Conexao::connect();

$teste = $pdo->query("SELECT nome, f.id_funcionario FROM pessoa p JOIN funcionario f ON(p.id_pessoa = f.id_pessoa) WHERE f.id_pessoa = " . $_SESSION['id_pessoa'])->fetchAll(PDO::FETCH_ASSOC);
if (!isset($teste)) {
  header('Location: ../../controle/control.php?metodo=listarUm&nomeClasse=SaudeControle&nextPage=../html/saude/sinais_vitais.php?id_fichamedica=' . $id . '&id=' . $id);
  exit;
}

$stmtFuncionario = $pdo->prepare("SELECT nome, f.id_funcionario FROM pessoa p JOIN funcionario f ON(p.id_pessoa = f.id_pessoa) WHERE f.id_pessoa = :idPessoa");
$stmtFuncionario->bindValue(':idPessoa', (int) $_SESSION['id_pessoa'], PDO::PARAM_INT);
$stmtFuncionario->execute();
$teste = $stmtFuncionario->fetchAll(PDO::FETCH_ASSOC);
$id_funcionario = $teste[0]['nome'];
$funcionario_id = $teste[0]['id_funcionario'];

$stmtSinaisVitais = $pdo->prepare("SELECT id_sinais_vitais, data, saturacao, pressao_arterial, frequencia_cardiaca, frequencia_respiratoria, temperatura, hgt, observacao, p.nome, p.sobrenome FROM saude_sinais_vitais sv JOIN funcionario f ON(sv.id_funcionario = f.id_funcionario) JOIN pessoa p ON (f.id_pessoa = p.id_pessoa) WHERE sv.id_fichamedica =:idFichaMedica ORDER BY sv.data DESC, sv.id_sinais_vitais DESC");

$stmtSinaisVitais->bindParam(':idFichaMedica', $id);
$stmtSinaisVitais->execute();

$sinaisvitais = $stmtSinaisVitais->fetchAll(PDO::FETCH_ASSOC);

//formatar data
foreach ($sinaisvitais as $key => $value) {
  $data = new DateTime($value['data']);
  $sinaisvitais[$key]['data_ordem'] = $data->format('Y-m-d H:i:s');
  $sinaisvitais[$key]['data'] = $data->format('d/m/Y H:i');
  $sinaisvitais[$key]['observacao'] = htmlspecialchars($value['observacao'] ?? '');
}

$sinaisvitais = json_encode($sinaisvitais);

$sqlPaciente = "SELECT id_pessoa FROM saude_fichamedica WHERE id_fichamedica =:idFichaMedica";

$stmtPaciente = $pdo->prepare($sqlPaciente);

$stmtPaciente->bindValue(':idFichaMedica', $_GET['id_fichamedica']);

if (!$stmtPaciente->execute()) {
  http_response_code(500);
  echo json_encode(['erro' => 'Erro ao buscar paciente']);
  exit();
}

$idPaciente = $stmtPaciente->fetchColumn();
if (!$idPaciente) {
	http_response_code(500);
	echo json_encode(['erro' => 'Paciente não encontrado']);
	exit();
}

$stmtAtendido = $pdo->prepare("SELECT p.data_nascimento FROM pessoa p JOIN atendido a ON p.id_pessoa = a.pessoa_id_pessoa WHERE a.pessoa_id_pessoa = :idPessoa");
$stmtAtendido->bindValue(':idPessoa', $idPaciente, PDO::PARAM_INT);
$stmtAtendido->execute();
$data_nasc_atendido = $stmtAtendido->fetchColumn() ?: '1900-01-01';

?>
<!-- Vendor -->
<script src="<?php echo WWW; ?>assets/vendor/jquery/jquery.min.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/bootstrap/js/bootstrap.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/nanoscroller/nanoscroller.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/magnific-popup/magnific-popup.js"></script>
<script src="<?php echo WWW; ?>assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>

<!-- Specific Page Vendor -->
<script src="<?php echo WWW; ?>assets/vendor/jquery-autosize/jquery.autosize.js"></script>

<!-- Theme Base, Components and Settings -->
<!-- <script src="<?php echo WWW; ?>assets/javascripts/theme.js"></script> -->

<!-- Theme Custom -->
<script src="<?php echo WWW; ?>assets/javascripts/theme.custom.js"></script>

<!-- Theme Initialization Files -->
<script src="<?php echo WWW; ?>assets/javascripts/theme.init.js"></script>

<!-- javascript functions -->
<script src="<?php echo WWW; ?>Functions/onlyNumbers.js"></script>
<script src="<?php echo WWW; ?>Functions/onlyChars.js"></script>
<script src="<?php echo WWW; ?>Functions/mascara.js"></script>

<!-- jkeditor -->
<script src="<?php echo WWW; ?>assets/vendor/ckeditor/ckeditor.js"></script>

<!-- Specific Page Vendor CSS -->
<link rel="stylesheet" href="../../assets/vendor/select2/select2.css" />
<link rel="stylesheet" href="../../assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />


<script>
  $(function() {

    $("#header").load("../header.php");
    $(".menuu").load("../menu.php");
  });
</script>

<style type="text/css">
  .select {
    position: absolute;
    width: 235px;
  }

  .select-table-filter {
    width: 140px;
    float: left;
  }

  .panel-body {
    margin-bottom: 15px;
  }

  #div_texto {
    width: 100%;
  }

  #cke_despacho {
    height: 500px;
  }

  .cke_inner {
    height: 500px;
  }

  #cke_1_contents {
    height: 455px !important;
  }

  .col-md-3 {
    width: 10%;
  }

  #sin-vit-tab tr>td:last-child {
    display: flex;
    padding: 0;
    justify-content: center;
    align-items: center;
    height: 100%;
  }

  #sin-vit-tab tr {
    height: 100%;
  }

  .celula-observacao {
    white-space: pre-wrap;
  }

  .dataTables_empty {
    display: none !important;
  }
</style>


<!doctype html>
<html class="fixed">

<head>
  <!-- Basic -->
  <meta charset="UTF-8">
  <title>Histórico do paciente</title>
  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <!-- Web Fonts  -->
  <link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">
  <!-- Vendor CSS -->
  <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
  <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
  <link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
  <link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />

  <link rel="stylesheet" type="text/css" href="../../css/profile-theme.css">
  </script>
  <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
  <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
  <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>
  <!-- Theme CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
  <!-- Skin CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
  <!-- Theme Custom CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>
  <script src="../../Functions/lista.js"></script>
  <!-- JavaScript Functions -->
  <script src="../../Functions/enviar_dados.js"></script>
  <script src="../../Functions/mascara.js"></script>
  <script src="../../Functions/onlyNumbers.js"></script>
  <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
  <script>
    $(function() {
      var interno = <?php echo $_SESSION['id_fichamedica']; ?>;
      $.each(interno, function(i, item) {
        if (i = 1) {
          if (item.imagem != "" && item.imagem != null) {
            $("#imagem").attr("src", "data:image/gif;base64," + item.imagem);
          } else {
            $("#imagem").attr("src", "../../img/semfoto.png");
          }
        }
      });
    });


    $(function() {
      var sinaisvitais = <?= $sinaisvitais ?>;
      $("#sin-vit-tab").empty();
      $.each(sinaisvitais, function(i, item) {
        $("#sin-vit-tab")
          .append($("<tr id=l_" + i + ">")
            .append($("<td>").attr("data-order", item.data_ordem).text(item.data))
            .append($("<td>").text(item.nome + " " + (item.sobrenome !== null ? item.sobrenome : "")))
            .append($("<td>").text(item.saturacao))
            .append($("<td>").text(item.pressao_arterial))
            .append($("<td>").text(item.frequencia_cardiaca))
            .append($("<td>").text(item.frequencia_respiratoria))
            .append($("<td>").text(item.temperatura))
            .append($("<td>").text(item.hgt))
            .append($("<td>").addClass("celula-observacao").text(item.observacao))
            .append($("<td style=''>")
              .append($("<a onclick='removerSinVit(" + item.id_sinais_vitais + "," + i + ")' href='#' title='Excluir'><button class='btn btn-danger'><i class='fas fa-trash-alt'></i></button></a>"))
            )
          )
      });
    });

    let _sinalVitalPendente = null;
    let _linhaSinalVitalPendente = null;

    function removerSinVit(sinal, linha) {
      _sinalVitalPendente = sinal;
      _linhaSinalVitalPendente = linha;
      $('#modalConfirmarExcluirSinalVital').modal('show');
    }

    function confirmarExcluirSinalVital() {
      const sinal = _sinalVitalPendente;
      const linha = _linhaSinalVitalPendente;
      _sinalVitalPendente = null;
      _linhaSinalVitalPendente = null;
      $('#modalConfirmarExcluirSinalVital').modal('hide');

      $.ajax({
        url: "sinais_vitais_excluir.php",
        type: "POST",
        data: {
          "id_sinais_vitais": sinal
        },
        success: function(msg) {
          let texto = `#l_${linha}`;
          $(texto).empty();
          console.log(msg)
        },
        error: function(err) {
          console.log(err)
        },
      })
    }


    $(document).ready(function() {
      $('#tabmed').DataTable({
        "order": [
          [0, "desc"]
        ]
      });
    });

    function validarPressao(campo) {
      var value = document.getElementById(campo).value;

      if (value < 0) {
        document.getElementById(campo).value = 0;
      }
      if (value > 300) {
        document.getElementById(campo).value = 300;
      }
      if (value.length > 3) {
        document.getElementById(campo).value = value.slice(0, 3);
      }

      var sistolica = document.getElementById('sistolica').value;
      var diastolica = document.getElementById('diastolica').value;

      if (sistolica && diastolica) {
        document.getElementById('pressao').value = sistolica + '/' + diastolica;
      } else {
        document.getElementById('pressao').value = '';
      }
    }

    function definirDataHoraAtualSeVazio(campo) {
      if (!campo.value) {
        const agora = new Date();
        const adicionarZero = numero => numero.toString().padStart(2, '0');

        const ano = agora.getFullYear();
        const mes = adicionarZero(agora.getMonth() + 1); // Janeiro = 0
        const dia = adicionarZero(agora.getDate());
        const horas = adicionarZero(agora.getHours());
        const minutos = adicionarZero(agora.getMinutes());

        campo.value = `${ano}-${mes}-${dia}T${horas}:${minutos}`;
      }
    }

    function limitarValorPositivoComTamanho(campo) {
      if (campo.value.length > campo.maxLength) {
        campo.value = campo.value.slice(0, campo.maxLength);
      }

      if (campo.value < 0) {
        campo.value = campo.value * -1;
      }
    }

    function limitarTemperatura(campo) {
      let numeroDividido = campo.value.toString().split('.');
      let numeroInteiro = numeroDividido[0];
      let numeroDecimal = numeroDividido[1] || '';
      if (parseInt(numeroInteiro) > 45) {
        campo.value = 45;
      } else if (numeroDecimal && numeroDecimal.length > 1) {
        campo.value = numeroInteiro + '.' + numeroDecimal[0];
      }
    }

    function validarObservacao(campo) {
      campo.value = campo.value.replace(/<|>/g, '');

      const maxLength = campo.maxLength;
      let currentLength = campo.value.length;

      if (currentLength > maxLength) {
        campo.value = campo.value.slice(0, maxLength);
        currentLength = maxLength;
      }

      const contadorElemento = document.getElementById('contador-caracteres');
      if (contadorElemento) {
        contadorElemento.textContent = currentLength;
      }
    }

    let _sinaisVitaisTimeoutId = null;

    function mostrarMensagemSinaisVitais(mensagem, tipo = "danger") {
      const wrapper = document.getElementById("msg-sinais-vitais-wrapper");
      const alerta = document.getElementById("msg-sinais-vitais");
      const texto = document.getElementById("msg-sinais-vitais-texto");
      if (!wrapper || !alerta || !texto) return;

      // Limpa timeout anterior se existir
      if (_sinaisVitaisTimeoutId) {
        clearTimeout(_sinaisVitaisTimeoutId);
      }

      alerta.classList.remove("alert-success", "alert-danger", "alert-warning");
      alerta.classList.add("alert-" + tipo);
      texto.textContent = mensagem;
      wrapper.style.display = "block";
      alerta.classList.remove("is-visible");
      void alerta.offsetWidth;
      alerta.classList.add("is-visible");
      wrapper.scrollIntoView({ behavior: "smooth", block: "center" });

      // Oculta a mensagem após 10 segundos
      _sinaisVitaisTimeoutId = setTimeout(() => {
        ocultarMensagemSinaisVitais();
      }, 10000);
    }

    function ocultarMensagemSinaisVitais() {
      const wrapper = document.getElementById("msg-sinais-vitais-wrapper");
      const alerta = document.getElementById("msg-sinais-vitais");
      if (!alerta) return;
      alerta.classList.remove("is-visible");
      setTimeout(() => {
        if (wrapper) wrapper.style.display = "none";
      }, 350);
    }

    document.addEventListener("DOMContentLoaded", () => {
      const form = document.querySelector("form");
      const dataInput = document.getElementById("data_afericao");
      const camposSinais = [
        document.getElementById("saturacao"),
        document.getElementById("pressao"),
        document.getElementById("freq_card"),
        document.getElementById("freq_resp"),
        document.querySelector("[name='temperatura']"),
        document.getElementById("hgt"),
        document.getElementById("observacao")
      ];
      if (!form || !dataInput) {
        return;
      }

      const dataNascimento = new Date("<?= $data_nasc_atendido ?>T00:00:00");
      const formatador = new Intl.DateTimeFormat('pt-BR');
      const formatadorDataHora = new Intl.DateTimeFormat('pt-BR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
      });

      form.addEventListener('submit', function(event) {
        const dataValue = dataInput.value;
        if (!dataValue) {
          event.preventDefault();
          event.stopImmediatePropagation();
          mostrarMensagemSinaisVitais("Por favor, preencha a data da aferição.");
          return;
        }

        const temAlgumSinal = camposSinais.some((campo) => {
          if (!campo) {
            return false;
          }
          return campo.value.trim() !== "";
        });

        if (!temAlgumSinal) {
          event.preventDefault();
          event.stopImmediatePropagation();
          mostrarMensagemSinaisVitais("Informe ao menos um sinal vital ou observação.");
          return;
        }

        const dataDigitada = new Date(dataValue);
        const dataInformada = formatadorDataHora.format(dataDigitada);

        if (dataDigitada < dataNascimento) {
          event.preventDefault();
          event.stopImmediatePropagation();
          mostrarMensagemSinaisVitais("Data inválida: não pode ser anterior à data de nascimento (" + formatador.format(dataNascimento) + "). Data informada: " + dataInformada + ".");
          return;
        }

        const dataAgora = new Date();
        if (dataDigitada > dataAgora) {
          event.preventDefault();
          event.stopImmediatePropagation();
          mostrarMensagemSinaisVitais("A data da aferição não pode ser no futuro. Ajuste para a data atual: " + formatadorDataHora.format(dataAgora) + ".");
        }
      });
    });
  </script>
  <style type="text/css">
    .obrig {
      color: rgb(255, 0, 0);
    }

    #btn-cadastrar-emergencia {
      margin-top: 10px;
    }

    #msg-sinais-vitais {
      opacity: 0;
      transform: translateY(-8px);
      transition: opacity 0.35s ease, transform 0.35s ease;
      pointer-events: none;
    }

    #msg-sinais-vitais.is-visible {
      opacity: 1;
      transform: translateY(0);
      pointer-events: auto;
    }

    .custom-input {
      color: #555555;
      background-color: #fff;
      background-image: none;
      border: 1px solid #ccc;
      border-radius: 4px;
      -webkit-box-shadow: inset 0 1px 1px rgba(0, 0, 0, 0.075);
      box-shadow: inset 0 1px 1px rgba(0, 0, 0, 0.075);
      -webkit-transition: border-color ease-in-out .15s, box-shadow ease-in-out .15s;
      -o-transition: border-color ease-in-out .15s, box-shadow ease-in-out .15s;
      -webkit-transition: border-color ease-in-out .15s, -webkit-box-shadow ease-in-out .15s;
      transition: border-color ease-in-out .15s, -webkit-box-shadow ease-in-out .15s;
      transition: border-color ease-in-out .15s, box-shadow ease-in-out .15s;
      transition: border-color ease-in-out .15s, box-shadow ease-in-out .15s, -webkit-box-shadow ease-in-out .15s;
    }

    .custom-input:focus {
      border-color: #86b7fe;
      box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }

    .contador-container {
      display: flex;
      flex-direction: row;
      justify-content: flex-end;
    }

    #modalConfirmarExcluirSinalVital .modal-title {
      font-weight: 500;
      color: #fff;
    }

    #modalConfirmarExcluirSinalVital .modal-header {
      background-color: #337ab7;
      border-bottom-color: #2e6da4;
    }

    #modalConfirmarExcluirSinalVital .modal-header .close,
    #modalConfirmarExcluirSinalVital .modal-header .close span {
      color: #fff;
      opacity: 1;
      text-shadow: none;
    }

    #modalConfirmarExcluirSinalVital .modal-header .close {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      margin-top: -6px;
      border-radius: 999px;
      background-color: transparent;
      filter: brightness(1);
      transition: background-color 0.18s ease, filter 0.18s ease;
    }

    #modalConfirmarExcluirSinalVital .modal-header .close:hover,
    #modalConfirmarExcluirSinalVital .modal-header .close:focus {
      background-color: rgba(255, 255, 255, 0.1);
      filter: brightness(1.08);
      outline: none;
    }

    #modalConfirmarExcluirSinalVital .modal-header .close:hover span,
    #modalConfirmarExcluirSinalVital .modal-header .close:focus span {
      filter: brightness(1.08);
    }
  </style>

</head>

<body>
  <section class="body">
    <div id="header"></div>
    <!-- end: header -->
    <div class="inner-wrapper">
      <!-- start: sidebar -->
      <aside id="sidebar-left" class="sidebar-left menuu"></aside>
      <!-- end: sidebar -->
      <section role="main" class="content-body">
        <header class="page-header">
          <h2>Histórico do paciente</h2>
          <div class="right-wrapper pull-right">
            <ol class="breadcrumbs">
              <li>
                <a href="../index.php">
                  <i class="fa fa-home"></i>
                </a>
              </li>
              <li><span>Histórico do paciente</span></li>
            </ol>
            <a class="sidebar-right-toggle" data-open="sidebar-right"><i class="fa fa-chevron-left"></i></a>
          </div>
        </header>
        <!-- start: page -->
        <div class="row">
          <div class="col-md-4 col-lg-3">
            <section class="panel">
              <div class="panel-body">

                <div class="thumb-info mb-md">
                  <img id="imagem" alt="John Doe">
                </div>
              </div>
            </section>
          </div>
          <div class="col-md-9 col-lg-9">
            <div class="tabs">
              <ul class="nav nav-tabs tabs-primary">
                <li id="tab1" class="active">
                  <a href="#atendimento_enfermeiro" data-toggle="tab">Sinais vitais</a>
                </li>
              </ul>

              <div class="tab-content">
                <!-- aba de atendimento enfermeiro -->
                <div id="atendimento_enfermeiro" class="tab-pane active">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down"></a>
                      </div>
                      <h2 class="panel-title">Sinais vitais</h2>
                    </header>

                    <form action="../../controle/control.php" method="post" enctype='multipart/form-data'>
                      <div class="form-group" id="msg-sinais-vitais-wrapper" style="display: none; width: 100%; margin-bottom: 15px; margin-top: 20px;">
                        <div id="msg-sinais-vitais" class="alert alert-danger alert-dismissible" role="alert">
                          <button type="button" class="close" aria-label="Fechar" onclick="ocultarMensagemSinaisVitais(); return false;">
                            <span aria-hidden="true">&times;</span>
                          </button>
                          <span id="msg-sinais-vitais-texto"></span>
                        </div>
                      </div>

                      <div class="form-group">
                        <div class="col-md-6">
                          <h5 class="obrig">Campos Obrigatórios(*)</h5>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="inputSuccess">Enfermeiro:</label>
                        <div class="col-md-8">
                          <input class="form-control" style="width:230px;" name="enfermeiro" id="enfermeiro" value="<?php echo $id_funcionario; ?>" disabled="true">
                        </div>
                      </div>


                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Data da aferição<sup class="obrig">*</sup></label>
                        <div class="col-md-6">
                          <input type="datetime-local" placeholder="dd/mm/aaaa" maxlength="10" class="form-control" name="data_afericao" id="data_afericao" max="<?= date('Y-m-d\TH:i'); ?>" min="<?= htmlspecialchars($data_nasc_atendido) ?>T00:00"
                            onfocus="definirDataHoraAtualSeVazio(this)" required>
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Saturação (em %):</label>
                        <div class="col-md-6">
                          <input type="number" class="form-control" name="saturacao" id="saturacao" min="0" max="99" maxlength="2" oninput="limitarValorPositivoComTamanho(this)" onkeypress="return Onlynumbers(event)">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Pressão arterial:</label>
                        <div class="col-md-6">
                          <input type="number" id="sistolica" maxlength="3" class="custom-input" style="width:60px;" oninput="validarPressao('sistolica');" onkeypress="return Onlynumbers(event)">
                          <span>/</span>
                          <input type="number" id="diastolica" maxlength="3" class="custom-input" style="width:60px;" oninput="validarPressao('diastolica');" onkeypress="return Onlynumbers(event);">
                          <input type="hidden" id="pressao" name="pres_art">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Frequência cardíaca (em bpm):</label>
                        <div class="col-md-6">
                          <input type="number" maxlength="3" class="form-control" name="freq_card" id="freq_card" oninput="limitarValorPositivoComTamanho(this)" onkeypress="return Onlynumbers(event)">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Frequência respiratória (em rpm):</label>
                        <div class="col-md-6">
                          <input type="number" maxlength="2" class="form-control" name="freq_resp" id="freq_resp" oninput="limitarValorPositivoComTamanho(this)" onkeypress="return Onlynumbers(event)">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Temperatura (em °C):</label>
                        <div class="col-md-6">
                          <input class="form-control" type="number" step="0.1" min="30" max="45" name="temperatura" inputmode="decimal" oninput="limitarTemperatura(this)">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">HGT (mg/dL):</label>
                        <div class="col-md-6">
                          <input type="number" maxlength="3" class="form-control" name="hgt" id="hgt" oninput="limitarValorPositivoComTamanho(this)" onkeypress="return Onlynumbers(event)">
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="profileCompany">Observações:</label>
                        <div class="col-md-6">
                          <textarea name="observacao" id="observacao" maxlength="255" class="form-control" rows="5" oninput="validarObservacao(this)" onkeypress="return " placeholder="Descreva suas observações..."></textarea>
                          <div class="form-group contador-container">
                            <span class="row-md-1"><span id="contador-caracteres">0</span> / 255</span>
                          </div>
                        </div>
                      </div>

                      <input type="hidden" name="id_funcionario" id="id_funcionario" value="<?php echo $funcionario_id; ?>">

                      <input type="hidden" name="id_fichamedica" id="id_fichamedica" value="<?php echo $_SESSION['id_upload_med']; ?>">

                      <input type="hidden" name="nomeClasse" value="SinaisVitaisControle">

                      <input type="hidden" name="metodo" value="incluir">

                      <div class="form-group">
                        <div class="col-md-offset-3 col-md-6 text-right">
                          <input type="submit" value="Registrar" class="btn btn-primary">
                        </div>
                      </div>
                    </form>

                    <div class="panel-body">
                      <hr class="dotted short">

                      <table class="table table-bordered table-striped mb-none datatable-docfuncional" id="tabmed">
                        <thead>
                          <tr style="font-size:15px;">
                            <th>Data</th>
                            <th>Aferidor</th>
                            <th>Saturação</th>
                            <th>Pressão arterial</th>
                            <th>Frequência cardíaca</th>
                            <th>Frequência repiratória</th>
                            <th>Temperatura</th>
                            <th>HGT</th>
                            <th>Observação</th>
                            <th>Excluir</th>
                          </tr>
                        </thead>
                        <tbody id="sin-vit-tab" style="font-size:15px">

                        </tbody>
                      </table>

                  </section>
                </div>
      </section>
      <!-- Vendor -->
      <script src="../../assets/vendor/select2/select2.js"></script>
      <script src="../../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
      <script src="../../assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
      <script src="../../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
      <!-- Theme Custom -->
      <script src="../../assets/javascripts/theme.custom.js"></script>
      <!-- Theme Initialization Files -->
      <!-- Examples -->
      <script src="../../assets/javascripts/tables/examples.datatables.default.js"></script>
      <script src="../../assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
      <script src="../../assets/javascripts/tables/examples.datatables.tabletools.js"></script>
    </div>
    <!-- Vendor -->
    <script src="<?php echo WWW; ?>assets/vendor/select2/select2.js"></script>
    <script src="<?php echo WWW; ?>assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
    <script src="<?php echo WWW; ?>assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
    <script src="<?php echo WWW; ?>assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>

    <!-- Theme Custom -->
    <script src="<?php echo WWW; ?>assets/javascripts/theme.custom.js"></script>

    <script src="<?php echo WWW; ?>assets/javascripts/theme.js"></script>

    <!-- Theme Initialization Files -->
    <!-- Examples -->
    <script src="<?php echo WWW; ?>assets/javascripts/tables/examples.datatables.default.js"></script>
    <script src="<?php echo WWW; ?>assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
    <script src="<?php echo WWW; ?>assets/javascripts/tables/examples.datatables.tabletools.js"></script>

    <!-- importante para a aba de exames -->
    <script src="../geral/post.js"></script>
    <script src="../geral/formulario.js"></script>

    <div class="modal fade" id="modalConfirmarExcluirSinalVital" tabindex="-1" role="dialog" aria-labelledby="modalExcluirSinalVitalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
              <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title" id="modalExcluirSinalVitalLabel">Excluir sinal vital</h4>
          </div>
          <div class="modal-body">
            <p>Deseja excluir esse registro da tabela?</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-danger" onclick="confirmarExcluirSinalVital()">Excluir</button>
          </div>
        </div>
      </div>
    </div>

    <div align="right">
      <iframe src="https://www.wegia.org/software/footer/saude.html" width="200" height="60" style="border:none;"></iframe>
    </div>
  </section>
</body>

</html>
