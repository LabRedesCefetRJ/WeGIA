<?php
header('Content-Type: text/html; charset=UTF-8');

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
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';

permissao($_SESSION['id_pessoa'], 5, 5);

require_once '../../controle/SaudeControle.php';

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once "../personalizacao_display.php";

extract($_REQUEST);

$saudeControle = new SaudeControle();
$prontuariosDoHistorico = $saudeControle->listarProntuariosDoHistorico($id_paciente);

?>

<!doctype html>
<html class="fixed">

<head>

  <style>
    #historicoOpcao {
      width: 60%;
    }

    .btn#visualizar {
      margin-top: 10px;
      margin-bottom: 10px;
    }

    .hidden {
      display: none;
    }

    #msg-historico {
      opacity: 0;
      transform: translateY(-8px);
      transition: opacity 0.35s ease, transform 0.35s ease;
      pointer-events: none;
    }

    #msg-historico.is-visible {
      opacity: 1;
      transform: translateY(0);
      pointer-events: auto;
    }

    #conteudo-pagina {
      margin-left: 10%;
    }

    /*@media(max-width:1000px){
      #conteudo-pagina{
        margin-left: 0;
      }

      #historicoOpcao {
      width: 45%;
      }
      
      #prontuario_publico{
        max-width: 80%;
      }
    }*/
  </style>

  <!-- Basic -->
  <meta charset="UTF-8">
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">

  <title>Histórico dos prontuários</title>

  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

  <!-- Vendor CSS -->
  <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
  <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
  <link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
  <link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
  <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">

  <!-- Specific Page Vendor CSS -->
  <link rel="stylesheet" href="../../assets/vendor/select2/select2.css" />
  <link rel="stylesheet" href="../../assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />

  <!-- Theme CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />

  <!-- Skin CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />

  <!-- Theme Custom CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">

  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">

  <!-- Vendor -->
  <script src="../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
  <script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
  <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
  <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>

  <!-- Specific Page Vendor -->
  <script src="../../assets/vendor/jquery-autosize/jquery.autosize.js"></script>

  <!-- Theme Base, Components and Settings -->
  <script src="../../assets/javascripts/theme.js"></script>

  <!-- Theme Custom -->
  <script src="../../assets/javascripts/theme.custom.js"></script>

  <!-- Theme Initialization Files -->
  <script src="../../assets/javascripts/theme.init.js"></script>

  <!-- javascript functions -->
  <script src="../../Functions/onlyNumbers.js"></script>
  <script src="../../Functions/onlyChars.js"></script>
  <script src="../../Functions/enviar_dados.js"></script>
  <script src="../../Functions/mascara.js"></script>

  <!-- Ckeditor -->
  <script src="<?php echo WWW; ?>assets/vendor/ckeditor/ckeditor.js"></script>
  <!-- jquery functions -->
  <script>
    $(function() {
      $("#header").load("../header.php");
      $(".menuu").load("../menu.php");
    });
  </script>
</head>

<body>
  <section class="body">
    <!-- start: header -->
    <div id="header"></div>
    <!-- end: header -->
    <div class="inner-wrapper">
      <!-- start: sidebar -->
      <aside id="sidebar-left" class="sidebar-left menuu"></aside>

      <!-- end: sidebar -->
      <section role="main" class="content-body">
        <header class="page-header">
          <h2>Históricos dos prontuários</h2>

          <div class="right-wrapper pull-right">
            <ol class="breadcrumbs">
              <li><a href="../index.php"> <i class="fa fa-home"></i>
                </a></li>
              <li><span>Visualizar Históricos dos prontuários públicos</span></li>
            </ol>

            <a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
          </div>
        </header>

        <!-- start: page -->
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-12 col-md-6" id="conteudo-pagina">
              <form action="">
                <div class="form-group">
                  <label for="historicoOpcao" class="font-weight-bold">Selecione a data do histórico que você deseja visualizar</label>
                  <select name="historicoOpcao" id="historicoOpcao" class="form-control">
                    <option value="" selected disabled>Selecionar ...</option>
                  </select>
                </div>
                <div id="msg-historico-wrapper" style="display: none; margin-top: 10px;">
                  <div id="msg-historico" class="alert alert-danger alert-dismissible" role="alert">
                    <button type="button" class="close" aria-label="Fechar" onclick="ocultarMensagemHistorico(); return false;">
                      <span aria-hidden="true">&times;</span>
                    </button>
                    <span id="msg-historico-texto"></span>
                  </div>
                </div>

                <button class="btn btn-primary" id="visualizar" onclick="event.preventDefault(); visualizarProntuario();">Visualizar</button>
              </form>

              <table class="table table-bordered table-striped mb-none hidden" id="table-prontuario">
                <thead>
                  <tr style="font-size:15px;">
                    <th>Prontuário público</th>
                  </tr>
                </thead>
                <tbody id="prontuario_publico" style="font-size:15px;">
                  <td id="descricao_historico"></td>
                </tbody>
              </table>


            </div>
          </div>
        </div>



        <!-- start: page -->

        <!-- end: page -->

        <!-- Vendor -->
        <script src="../../assets/vendor/select2/select2.js"></script>
        <script src="../../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
        <script src="../../assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
        <script src="../../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>

        <!-- Theme Base, Components and Settings -->
        <script src="../../assets/javascripts/theme.js"></script>

        <!-- Theme Custom -->
        <script src="../../assets/javascripts/theme.custom.js"></script>

        <!-- Theme Initialization Files -->
        <script src="../../assets/javascripts/theme.init.js"></script>


        <!-- Examples -->
        <script src="../../assets/javascripts/tables/examples.datatables.default.js"></script>
        <script src="../../assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
        <script src="../../assets/javascripts/tables/examples.datatables.tabletools.js"></script>

        <div align="right">
          <iframe src="https://www.wegia.org/software/footer/saude.html" width="200" height="60" style="border:none; margin-top:150px;"></iframe>
        </div>
      </section>
  </section>

  <script>
    function formatarDataBr(data) {
      let hour = null;

      // Verifica se existe parte de hora
      if (data.split(" ")[1] !== undefined && data.split(" ")[1] !== null) {
        const partes = data.split(" ");
        hour = partes[1].split(":");
        data = partes[0];
      }

      const parts = data.split('-'); // Supondo que a data esteja no formato 'YYYY-MM-DD'

      let dataFinal = "";
      let dataObj;

      if (hour !== null) {
        dataObj = new Date(parts[0], parts[1] - 1, parts[2], hour[0], hour[1], hour[2]);
        const horaFormatada = dataObj.toLocaleTimeString('pt-BR', {
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit'
        });
        dataFinal += " " + horaFormatada;
      } else {
        dataObj = new Date(parts[0], parts[1] - 1, parts[2]);
      }

      const options = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
      };

      const dataFormatada = dataObj.toLocaleDateString('pt-BR', options);
      dataFinal = dataFormatada + dataFinal;

      return dataFinal;
    }

    function gerarOptions(dados, idSelect) {
      const select = document.getElementById(idSelect);
      dados.forEach((obj) => {
        const option = document.createElement("option");
        option.value = obj.idHistorico;
        option.textContent = formatarDataBr(obj.data);
        select.appendChild(option);
      })
    }

    const prontuarios = <?= json_encode($prontuariosDoHistorico, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?>;

    document.addEventListener("DOMContentLoaded", gerarOptions(prontuarios, "historicoOpcao"))

    let _historicoMsgTimer = null;

    function mostrarMensagemHistorico(mensagem, tipo = "danger") {
      const wrapper = document.getElementById("msg-historico-wrapper");
      const alerta = document.getElementById("msg-historico");
      const texto = document.getElementById("msg-historico-texto");
      if (!wrapper || !alerta || !texto) return;
      clearTimeout(_historicoMsgTimer);
      alerta.classList.remove("alert-success", "alert-danger", "alert-warning");
      alerta.classList.add("alert-" + tipo);
      texto.textContent = mensagem;
      wrapper.style.display = "block";
      alerta.classList.remove("is-visible");
      void alerta.offsetWidth;
      alerta.classList.add("is-visible");
      _historicoMsgTimer = setTimeout(ocultarMensagemHistorico, 10000);
    }

    function ocultarMensagemHistorico() {
      clearTimeout(_historicoMsgTimer);
      const wrapper = document.getElementById("msg-historico-wrapper");
      const alerta = document.getElementById("msg-historico");
      if (!alerta) return;
      alerta.classList.remove("is-visible");
      alerta.addEventListener("transitionend", function handler() {
        if (wrapper) wrapper.style.display = "none";
        alerta.removeEventListener("transitionend", handler);
      });
    }

    async function visualizarProntuario() {

      const opcao = document.getElementById('historicoOpcao').value;

      if (!opcao || opcao.trim() === "") {
        mostrarMensagemHistorico("Escolha uma opção de data válida antes de clicar em visualizar.");
        return;
      }

      const URL = `../../controle/control.php?metodo=listarProntuarioHistoricoPorId&nomeClasse=SaudeControle&idHistorico=${opcao}`;

      let resposta = await fetch(URL, {
        headers: {
          'Accept': 'application/json'
        }
      });

      if (!resposta.ok) {
        mostrarMensagemHistorico('Ops!, ocorreu algum erro ao tentar puxar as informações do histórico');
        return;
      }

      let prontuario = await resposta.json();

      let descricaoCompleta = "";

      prontuario.forEach(element => {
        descricaoCompleta += element.descricao;
      });

      const tdDescricao = document.getElementById('descricao_historico');
      tdDescricao.innerHTML = descricaoCompleta;

      const tableProntuario = document.getElementById('table-prontuario');

      if (tableProntuario.classList.contains("hidden")) {
        tableProntuario.classList.remove("hidden");
      }
    }
  </script>
</body>

</html>