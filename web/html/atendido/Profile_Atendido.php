<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
Util::definirFusoHorario();
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (!isset($_SESSION['usuario'])) {
  header("Location: " . "../../index.php");
  exit(401);
} else {
  session_regenerate_id();
}

//verificação da permissão do usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);

include_once '../../classes/Cache.php';

// Adiciona a Função display_campo($nome_campo, $tipo_campo)
require_once "../personalizacao_display.php";
require_once "../geral/msg.php";
$oldInput = getSessionFormData();
$fieldErrors = getSessionFormErrors();
$openModal = getSessionOpenModal();

$id = filter_input(INPUT_GET, 'idatendido', FILTER_SANITIZE_NUMBER_INT);

if (!$id || $id < 0) {
  http_response_code(400);
  exit('O id do paciente informado não é válido');
}

require_once "../../dao/Conexao.php";
require_once "../../dao/AtendidoDAO.php";
$atendidoDAO = new AtendidoDAO();

if (!$atendidoDAO->existeAtendido($id)) {
    $_SESSION['msg'] = "Atendido não encontrado.";
    $_SESSION['tipo'] = "error";
    header('Location: ../../html/home.php');
    exit();
}

$cache = new Cache();
$teste = $cache->read($id);

require_once "../../dao/Conexao.php";
require_once "../../dao/ProcessoAceitacaoDAO.php";
$pdo = Conexao::connect();
$processoAceitacaoDAO = new ProcessoAceitacaoDAO($pdo);

$docfuncional = $atendidoDAO->listarDocumentacaoFuncional($id);
foreach ($docfuncional as $key => $value) {
  $docfuncional[$key]["arquivo"] = gzuncompress($value["arquivo"]);
  $data = new DateTime($value['data']);
  $docfuncional[$key]['data'] = $data->format('d/m/Y');
}
$docfuncional = json_encode($docfuncional);

if (!isset($teste)) {
  header('Location: ../../controle/control.php?metodo=listarUm&nomeClasse=AtendidoControle&nextPage=../html/atendido/Profile_Atendido.php?idatendido=' . $id . '&id=' . $id);
  exit;
}

$_SESSION['atendido'] = $teste;
if (empty($_SESSION['atendido'])) {
    $_SESSION['msg'] = "Atendido não encontrado.";
    $_SESSION['tipo'] = "error";
    header('Location: ../../html/home.php');
    exit();
}
$atend = $_SESSION['atendido'];
$stmtDependente = $pdo->prepare("SELECT
      af.idatendido_familiares AS id_dependente, p.nome AS nome, p.sobrenome AS sobrenome, p.cpf AS cpf, p.telefone AS telefone, pfil.descricao AS parentesco
      FROM atendido_familiares af
      LEFT JOIN atendido a ON a.idatendido = af.atendido_idatendido
      LEFT JOIN pessoa p ON p.id_pessoa = af.pessoa_id_pessoa
      LEFT JOIN filiacao fil
          ON fil.id_pessoa = a.pessoa_id_pessoa
          AND fil.id_filiado = af.pessoa_id_pessoa
      LEFT JOIN parentesco pfil
    ON pfil.id_parentesco = fil.id_parentesco
      WHERE af.atendido_idatendido =:idAtendido");

$stmtDependente->bindParam(':idAtendido', $id);
$stmtDependente->execute();

$dependente = $stmtDependente->fetchAll(PDO::FETCH_ASSOC);
foreach ($dependente as $key => $value) {
    $dependente[$key]['sobrenome'] = Util::primeiroSobrenome($value['sobrenome'] ?? '');
}
$dependente = json_encode($dependente);

$atendidoDados = json_decode($atend, true) ?: [];
$idPessoaAtendido = (int)($atendidoDados[0]['id_pessoa'] ?? 0);
$processoAceitacao = $idPessoaAtendido > 0 ? $processoAceitacaoDAO->buscarProcessoAtivoPorPessoa($idPessoaAtendido) : null;
$etapasProcessoAceitacao = $processoAceitacao ? $processoAceitacaoDAO->listarEtapasPorProcesso((int)$processoAceitacao['id']) : [];

require_once "../../controle/AtendidoControle.php";
require_once "../../controle/ProcessoAceitacaoControle.php";

$processoAceitacaoControle = new ProcessoAceitacaoControle($pdo);
$descricao = $processoAceitacao ? $processoAceitacaoControle->getDescricaoProcesso((int)$processoAceitacao['id']) : '';
$descricaoFormatada = str_replace(['&#13;&#10;', '&#10;', '&#13;'], "\n", $descricao);
?>

<!doctype html>
<html class="fixed">

<head>
  <!-- Basic -->
  <meta charset="UTF-8">
  <title>Perfil Atendido</title>
  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <!-- Web Fonts  -->
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">
  <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
  <!-- Vendor CSS -->
  <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
  <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
  <link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
  <link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
  <link rel="stylesheet" type="text/css" href="../../css/profile-theme.css">
  <link rel="stylesheet" href="../../css/profile-atendido.css">
  <link rel="stylesheet" href="../../css/modal-upload-arquivo.css" />
  <script src="../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
  <script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
  <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
  <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>


  <!-- JavaScript Functions -->
  <script src="<?php echo WWW; ?>Functions/testaCPF.js"></script>
  <script src="<?php echo WWW; ?>Functions/validacoes-cns.js"></script>
  <script type="module" src="../../Functions/pessoas/atendido/profile_atendido.js"></script>

  <style type="text/css">
    .btn span.fa-check {
      opacity: 0;
    }

    .btn.active span.fa-check {
      opacity: 1;
    }

    #frame {
      width: 100%;
    }

    .obrig {
      color: rgb(255, 0, 0);
    }

    .form-control {
      padding: 0 12px;
    }

    .btn i {
      color: white;
    }

    #atendidoDocFormError {
      display: block !important;
      max-height: 0;
      margin-bottom: 0;
      padding-top: 0;
      padding-bottom: 0;
      border-width: 0;
      opacity: 0;
      visibility: hidden;
      overflow: hidden;
      transition: max-height 0.25s ease, opacity 0.25s ease, margin-bottom 0.25s ease, padding 0.25s ease, border-width 0.25s ease, visibility 0.25s ease;
    }

    #atendidoDocFormError.in {
      max-height: 120px;
      margin-bottom: 20px;
      padding-top: 15px;
      padding-bottom: 15px;
      border-width: 1px;
      opacity: 1;
      visibility: visible;
    }

    #tipoDocAtendidoFormError {
      opacity: 0;
      transform: translateY(-8px);
      transition: opacity 0.35s ease, transform 0.35s ease;
      pointer-events: none;
      margin-bottom: 0;
    }

    #tipoDocAtendidoFormError+.form-group {
      margin-top: 15px;
    }

    #tipoDocAtendidoFormError.is-visible {
      opacity: 1;
      transform: translateY(0);
      pointer-events: auto;
    }

  </style>
  <!-- Theme CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
  <!-- Skin CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
  <!-- Theme Custom CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
  <link rel="stylesheet" href="../../css/recepcao.css">
  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>
  <script src="../../Functions/lista.js"></script>
  <!-- JavaScript Functions -->
  <script src="../../Functions/enviar_dados.js"></script>
  <script src="../../Functions/mascara.js"></script>
  <script src="../../Functions/onlyNumbers.js"></script>
  <script src="../../Functions/onlyChars.js"></script>
  <!-- Css da mensagem de erro do telefone-->
  <link rel="stylesheet" href="../../css/pessoas/atendidos/cadastro_atendido.css">

  <script>
    function listarDependentes(dependente) {
      $("#dep-tab").empty();
      $.each(dependente, function(i, dependente) {
        
        let sobrenome = dependente.sobrenome || "";

        //Centralizar lógica do WhatsApp para uso em outras tabelas do sistema.
        let colunaTelefone = $("<td>").text(dependente.telefone || "Não informado");
        if (dependente.telefone) {
          let numeroLimpo = dependente.telefone.replace(/\D/g, '');
          if (numeroLimpo.length === 10 || numeroLimpo.length === 11) {
            numeroLimpo = "55" + numeroLimpo;
          }
          let linkWhats = $("<a>", {
            href: "https://wa.me/" + numeroLimpo,
            target: "_blank",
            title: "Entrar em contato via WhatsApp",
            style: "color: #1fb657; font-weight: bold; text-decoration: none;"
          }).html("<i class='fab fa-whatsapp'></i> " + dependente.telefone);
          colunaTelefone = $("<td>").append(linkWhats);
        }
        $("#dep-tab")
          .append($("<tr>")
            .append($("<td>").text(dependente.nome + " " + sobrenome))
            .append($(colunaTelefone))
            .append($("<td>").text(dependente.parentesco))
            .append($("<td style='display: flex; justify-content: space-evenly;'>")
              .append($("<a href='profile_familiar.php?id_dependente=" + dependente.id_dependente + "' title='Editar'><button class='btn btn-primary'><i class='fas fa-user-edit'></i></button></a>"))
              .append($("<button class='btn btn-danger' onclick='removerDependente(" + dependente.id_dependente + ")'><i class='fas fa-trash-alt'></i></button>"))
            )
          )
      });
    }

    $(function() {
      listarDependentes(<?= $dependente ?>);
    });

    function esconder_reservista() {

      $("#reservista1").hide();
      $("#reservista2").hide();
    }

    function alterardate(data) {
      var date = data.split("-");
      return date[2] + "/" + date[1] + "/" + date[0];
    }

    function formatCpfDisplay(cpf) {
      if (!cpf || typeof cpf !== 'string') {
        return cpf || '';
      }
      var digits = cpf.replace(/\D/g, '');
      if (digits.length !== 11) {
        return cpf;
      }
      return digits.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
    }

    function excluirimg(id) {
      $("#excluirimg").modal('show');
      $('input[name="id_documento"]').val(id);
    }

    function editimg(id, descricao) {
      $('#teste').val(descricao).prop('selected', true);
      $('input[name="id_documento"]').val(id);
      $("#editimg").modal('show');
    }

    $(function() {
      var interno = <?php echo $_SESSION['atendido'] ?>;
      $.each(interno, function(i, item) {
        if (i = 1) {
          $("#formulario").append($("<input type='hidden' name='idatendido' value='" + item.id + "'>"));
          var cpf = item.cpf;
          $("#nome").text("Nome: " + item.nome + ' ' + item.sobrenome);
          $("#nome").val(item.nome);
          $("#sobrenome").val(item.sobrenome);
          if (item.imagem) {
            $("#imagem").attr("src", "data:image/gif;base64," + item.imagem);
          } else {
            $("#imagem").attr("src", "../../img/semfoto.png");
          }
          if (item.sexo == "m") {
            $("#sexo").html("Gênero: Masculino");
          } else if (item.sexo == "f") {
            $("#sexo").html("Gênero: Feminino");
          } else if (item.sexo == "o") {
            $("#sexo").text("Gênero: Outro");
          } else if (item.sexo == "n") {
            $("#sexo").text("Gênero: Prefiro não informar");
          } else {
            $("#sexo").text("Gênero: Não informado");
          }
          $("#genero").val(item.sexo || '');

          $("#email").val(item.email || '');
          $("#telefone").text("Telefone:" + item.telefone);
          $("#telefone").val(item.telefone).trigger('telefoneCarregado');
          $("#cns").val(item.cns || '');


          $("#tipoSanguineoSelecionado").text(item.tipo_sanguineo);
          $("#tipoSanguineoSelecionado").val(item.tipo_sanguineo);

          //$("#data_nascimento").text("Data de nascimento: " + alterardate(item.data_nascimento));
          $("#data_nascimento").val(item.data_nascimento);

          $("#registroGeral").text("Registro geral: " + item.registro_geral);
          $("#registroGeral").val(item.registro_geral);

          if (item.data_expedicao == "0000-00-00") {
            $("#dataExpedicao").text("Data de expedição: Não informado");
          } else {
            $("#dataExpedicao").text("Data de expedição: " + item.data_expedicao);
          }
          $("#dataExpedicao").val(item.data_expedicao);

          $('#orgaoEmissor').text("Orgão emissor: " + item.orgao_emissor);
          $("#orgaoEmissor").val(item.orgao_emissor);
          if (typeof item.cpf !== 'string' || item.cpf.indexOf("ni") != -1 || item.cpf.trim() === '') {
            $("#cpf").text("Não informado");
            $("#cpf").val("Não informado");
          } else {
            // Formatar CPF: 12345678901 -> 123.456.789-01
            let cpfFormatado = item.cpf.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, "$1.$2.$3-$4");
            $("#cpf").text(cpfFormatado);
            $("#cpf").val(cpfFormatado);
          }

          $("#inss").text("INSS: " + item.inss);

          $("#loas").text("LOAS: " + item.loas);

          $("#funrural").text("FUNRURAL: " + item.funrural);

          $("#certidao").text("Certidão de nascimento: " + item.certidao);

          $("#casamento").text("Certidão de Casamento: " + item.casamento);

          $("#curatela").text("Curatela: " + item.curatela);

          $("#saf").text("SAF: " + item.saf);

          $("#cns").text("CNS: " + item.cns);

          $("#bpc").text("BPC: " + item.bpc);

          $("#ctps").text("CTPS: " + item.ctps);

          $("#titulo").text("Titulo de eleitor: " + item.titulo);

          $("#observacao").text("Observações: " + item.observacao);
          $("#observacaoform").val(item.observacao);
        }
      })
    });
    $(function() {
      $("#header").load("../header.php");
      $(".menuu").load("../menu.php");
    });
  </script>

  <script type="text/javascript">
    function editar_informacoes_pessoais() {
      $("#nome").prop('disabled', false);
      $("#sobrenome").prop('disabled', false);
      $("#genero").prop('disabled', false);
      $("#email").prop('disabled', false);
      $("#telefone").prop('disabled', false);
      $("#cns").prop('disabled', false);
      $("#data_nascimento").prop('disabled', false);
      $("#pai").prop('disabled', false);
      $("#mae").prop('disabled', false);
      $("#tipo_sanguineo").prop('disabled', false);

      let cpfField = document.getElementById('cpf');
      let cpfValue = cpfField.value.replace(/\D/g, '');

      if (cpfValue === '' || cpfValue.length === 0) {
        cpfField.disabled = false;
        cpfField.focus();
      }

      $("#botaoEditarIP").html('Cancelar');
      $("#botaoSalvarIP").prop('disabled', false);
      $("#botaoEditarIP").removeAttr('onclick');
      $("#botaoEditarIP").attr('onclick', "return cancelar_informacoes_pessoais()");
    }

    function cancelar_informacoes_pessoais() {

      $("#nome").prop('disabled', true);
      $("#sobrenome").prop('disabled', true);
      $("#genero").prop('disabled', true);
      $("#email").prop('disabled', true);
      $("#telefone").prop('disabled', true);
      $("#cns").prop('disabled', true);
      $("#data_nascimento").prop('disabled', true);
      $("#pai").prop('disabled', true);
      $("#mae").prop('disabled', true);
      $("#tipo_sanguineo").prop('disabled', true);

      $("#botaoEditarIP").html('Editar');
      $("#botaoSalvarIP").prop('disabled', true);
      $("#botaoEditarIP").removeAttr('onclick');
      $("#botaoEditarIP").attr('onclick', "return editar_informacoes_pessoais()");

    }

    function editar_documentacao() {

      $("#registroGeral").prop('disabled', false);
      $("#orgaoEmissor").prop('disabled', false);
      $("#dataExpedicao").prop('disabled', false);
      $("#cpf").prop('disabled', false);
      $("#data_admissao").prop('disabled', false);

      $("#botaoEditarDocumentacao").html('Cancelar');
      $("#botaoSalvarDocumentacao").prop('disabled', false);
      $("#botaoEditarDocumentacao").removeAttr('onclick');
      $("#botaoEditarDocumentacao").attr('onclick', "return cancelar_documentacao()");

    }

    function cancelar_documentacao() {

      $("#registroGeral").prop('disabled', true);
      $("#orgaoEmissor").prop('disabled', true);
      $("#dataExpedicao").prop('disabled', true);
      $("#cpf").prop('disabled', true);
      $("#data_admissao").prop('disabled', true);

      $("#botaoEditarDocumentacao").html('Editar');
      $("#botaoSalvarDocumentacao").prop('disabled', true);
      $("#botaoEditarDocumentacao").removeAttr('onclick');
      $("#botaoEditarDocumentacao").attr('onclick', "return editar_documentacao()");

    }
    $(function() {
      $("#header").load("../header.php");
      $(".menuu").load("../menu.php");
      $("#cep").prop('disabled', true);
      $("#estado").prop('disabled', true);
      $("#cidade").prop('disabled', true);
      $("#bairro").prop('disabled', true);
      $("#rua").prop('disabled', true);
      $("#numero_residencia").prop('disabled', true);
      $("#complemento").prop('disabled', true);
      $("#ibge").prop('disabled', true);
      var endereco = <?= $atend ?>;
      if (endereco == "") {
        $("#metodo").val("incluirEndereco");
      } else {
        $("#metodo").val("alterarEndereco");
      }
      $.each(endereco, function(i, item) {
        $("#nome").val(item.nome).prop('disabled', true);
        $("#cep").val(item.cep).prop('disabled', true);
        $("#estado").val(item.estado).prop('disabled', true);
        $("#cidade").val(item.cidade).prop('disabled', true);
        $("#bairro").val(item.bairro).prop('disabled', true);
        $("#rua").val(item.logradouro).prop('disabled', true);
        $("#numero_residencia").val(item.numero_endereco).prop('disabled', true);
        $("#complemento").val(item.complemento).prop('disabled', true);
        $("#ibge").val(item.ibge).prop('disabled', true);
        if (item.numero_endereco == 'Sem número' || item.numero_endereco == null) {
          $("#numResidencial").prop('checked', true);
        }
      });
    });

    function editar_endereco() {

      $("#nome").prop('disabled', false);
      $("#cep").prop('disabled', false);
      $("#estado").prop('disabled', false);
      $("#cidade").prop('disabled', false);
      $("#bairro").prop('disabled', false);
      $("#rua").prop('disabled', false);
      $("#complemento").prop('disabled', false);
      $("#ibge").prop('disabled', false);
      $("#numResidencial").prop('disabled', false);
      $("#numero_residencia").prop('disabled', false)
      $("#botaoEditarEndereco").html('Cancelar');
      $("#botaoSalvarEndereco").prop('disabled', false);
      $("#botaoEditarEndereco").removeAttr('onclick');
      $("#botaoEditarEndereco").attr('onclick', "return cancelar_endereco()");
    }

    function numero_residencial() {
      if ($("#numResidencial").prop('checked')) {
        document.getElementById("numero_residencia").readOnly = true;
      } else {
        document.getElementById("numero_residencia").readOnly = false;
      }
    }

    function cancelar_endereco() {
      $("#cep").prop('disabled', true);
      $("#estado").prop('disabled', true);
      $("#cidade").prop('disabled', true);
      $("#bairro").prop('disabled', true);
      $("#rua").prop('disabled', true);
      $("#complemento").prop('disabled', true);
      $("#ibge").prop('disabled', true);
      $("#numResidencial").prop('disabled', true);
      $("#numero_residencia").prop('disabled', true);

      $("#botaoEditarEndereco").html('Editar');
      $("#botaoSalvarEndereco").prop('disabled', true);
      $("#botaoEditarEndereco").removeAttr('onclick');
      $("#botaoEditarEndereco").attr('onclick', "return editar_endereco()");

    }

    function limpa_formulário_cep() {
      //Limpa valores do formulário de cep.
      document.getElementById('rua').value = ("");
      document.getElementById('bairro').value = ("");
      document.getElementById('cidade').value = ("");
      document.getElementById('estado').value = ("");
      document.getElementById('ibge').value = ("");
    }

    function meu_callback(conteudo) {
      if (!("erro" in conteudo)) {
        //Atualiza os campos com os valores.
        document.getElementById('rua').value = (conteudo.logradouro);
        document.getElementById('bairro').value = (conteudo.bairro);
        document.getElementById('cidade').value = (conteudo.localidade);
        document.getElementById('estado').value = (conteudo.uf);
        document.getElementById('ibge').value = (conteudo.ibge);
      } else {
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
          document.getElementById('estado').value = "...";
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

    function gerarDocFuncional() {
      url = '../../funcionario/documento_listar.php';
      $.ajax({
        data: '',
        type: "POST",
        url: url,
        async: true,
        success: function(response) {
          var documento = response;
          $('#tipoDocumento').empty();
          $('#tipoDocumento').append('<option selected disabled>Selecionar...</option>');
          $.each(documento, function(i, item) {
            $('#tipoDocumento').append('<option value="' + item.id_docfuncional + '">' + item.nome_docfuncional + '</option>');
          });
        },
        dataType: 'json'
      });
    }

    function adicionarDocFuncional() {
      url = '././funcionario/documento_adicionar.php';
      var nome_docfuncional = window.prompt("Cadastre um novo tipo de Documento:");
      if (!nome_docfuncional) {
        return
      }
      nome_docfuncional = nome_docfuncional.trim();
      if (nome_docfuncional == '') {
        return
      }
      data = 'nome_docfuncional=' + nome_docfuncional;
      $.ajax({
        type: "POST",
        url: url,
        data: data,
        success: function(response) {
          gerarDocFuncional();
        },
        dataType: 'text'
      })
    }

    $(function() {
      var docfuncional = <?= $docfuncional ?>;
      $.each(docfuncional, function(i, item) {
        $("#doc-tab")
          .append($("<tr>")
            .append($("<td>").text(item.descricao))
            .append($("<td>").text(item.data))
            .append($("<td style='display: flex; justify-content: center; align-items: center; gap: 8px; white-space: nowrap;'>")
              .append($("<a href='documento_download.php?id_doc=" + item.id_pessoa_arquivo + "' target='_tab' title='Visualizar ou Baixar'><button class='btn btn-primary'><i class='fas fa-download'></i></button></a>"))
              .append($("<a onclick='removerFuncionarioDocs(" + item.id_pessoa_arquivo + ")' href='#' title='Excluir'><button class='btn btn-danger'><i class='fas fa-trash-alt'></i></button></a>"))
            )
          )
      });
    });

    function listarFunDocs(docfuncional) {
      $("#doc-tab").empty();
      $.each(docfuncional, function(i, item) {
        $("#doc-tab")
          .append($("<tr>")
            .append($("<td>").text(item.descricao))
            .append($("<td>").text(item.data))
            .append($("<td style='display: flex; justify-content: center; align-items: center; gap: 8px; white-space: nowrap;'>")
              .append($("<a href='documento_download.php?id_doc=" + item.id_pessoa_arquivo + " '  target='_' title='Visualizar ou Baixar' ><button class='btn btn-primary'><i class='fas fa-download'></i></button></a>"))
              .append($("<a onclick='removerFuncionarioDocs(" + item.id_pessoa_arquivo + ")' href='#' title='Excluir'><button class='btn btn-danger'><i class='fas fa-trash-alt'></i></button></a>"))
            )
          )
      });
    }

    $(function() {
      $('#datatable-docfuncional').DataTable({
        "order": [
          [0, "asc"]
        ]
      });
    });

    function validarDataExpedicao() {
      const dataNascimento = document.getElementById('data_nascimento').value;
      const dataExpedicao = document.getElementById('dataExpedicao').value;

      if (dataExpedicao && dataNascimento) {
        const nascimento = new Date(dataNascimento);
        const expedicao = new Date(dataExpedicao);

        if (expedicao < nascimento) {
          alert('Erro: A data de expedição do documento não pode ser anterior à data de nascimento!');
          document.getElementById('dataExpedicao').value = '';
          document.getElementById('botaoSalvarDocumentacao').disabled = true;
          return false;
        }
      }

      document.getElementById('botaoSalvarDocumentacao').disabled = false;
      return true;
    }

    function validarDataNascimento() {
      const dataNascimento = document.getElementById('data_nascimento').value;
      const dataExpedicao = document.getElementById('dataExpedicao').value;

      if (dataNascimento && dataExpedicao) {
        const nascimento = new Date(dataNascimento);
        const expedicao = new Date(dataExpedicao);

        if (nascimento > expedicao) {
          alert('Erro: A data de nascimento não pode ser posterior à data de expedição do documento!');
          document.getElementById('data_nascimento').value = '';
          document.getElementById('botaoSalvarIP').disabled = true;
          return false;
        }
      }

      document.getElementById('botaoSalvarIP').disabled = false;
      return true;
    }
  </script>

  <script>
    function clicar(id) {
      window.location.href = "listar_ocorrencias.php?id=" + id;
    }
  </script>

</head>

<body class="profile-atendido-page">
  <section class="body">
    <div id="header"></div>
    <!-- end: header -->
    <div class="inner-wrapper">
      <!-- start: sidebar -->
      <aside id="sidebar-left" class="sidebar-left menuu"></aside>
      <!-- end: sidebar -->
      <section role="main" class="content-body">
        <header class="page-header">
          <h2>Perfil</h2>
          <div class="right-wrapper pull-right">
            <ol class="breadcrumbs">
              <li>
                <a href="../index.php">
                  <i class="fa fa-home"></i>
                </a>
              </li>
              <li><span>Páginas</span></li>
              <li><span>Perfil</span></li>
            </ol>
            <a class="sidebar-right-toggle" data-open="sidebar-right"><i class="fa fa-chevron-left"></i></a>
          </div>
        </header>
        <!-- start: page -->
        <?php sessionMsg(); ?>
        <div class="row">
          <div class="col-md-4 col-lg-3 profile-sidebar">
            <section class="panel">
              <div class="panel-body">
                <?php
                $pdo = Conexao::connect();
                $resultado = 1;
                try {
                  $stmtEnderecoInstituicao = $pdo->prepare("SELECT COUNT(*) FROM endereco_instituicao");
                  $stmtEnderecoInstituicao->execute();
                  $resultado = (int)$stmtEnderecoInstituicao->fetchColumn();
                } catch (PDOException $e) {
                  error_log("Erro: Falha ao verificar cadastro do endereco da instituicao: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
                }
                if (!$resultado) {
                  echo "<div class='alert alert-warning' id='cadastro_instituicao' style='font-size: 15px;'><i class='fas fa-check mr-md'></i>O endereço da instituição não está cadastrado no sistema<br><a href='../personalizacao.php'>Cadastrar endereço da instituição</a></div>";
                }
                ?>

                <div class="thumb-info mb-md"> 
                  <img id="imagem" style="margin-bottom: 15px;" alt="">
                  <i class="fas fa-camera-retro btn btn-info btn-lg" data-toggle="modal" data-target="#myModal"></i>
                  <div class="container">
                    <div class="modal fade" id="myModal" role="dialog">
                      <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                          <div class="modal-header">
                            <button type="button" class="close" style="color: #c50114" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Adicionar uma Foto</h4>
                          </div>
                          <div class="modal-body">
                            <form class="form-horizontal" method="POST" action="../../controle/control.php" enctype="multipart/form-data">
                              <input type="hidden" name="nomeClasse" value="AtendidoControle">
                              <input type="hidden" name="metodo" value="alterarImagem">
                              <?= Csrf::inputField() ?>
                              <div class="form-group">
                                <label class="col-md-4 control-label" for="imgperfil">Carregue nova imagem de perfil:</label>
                                <div class="col-md-8">
                                  <input type="file" name="imgperfil" size="60" id="imgform" class="form-control" required>
                                </div>
                              </div>
                          </div>
                          <div class="modal-footer">
                            <input type="hidden" name="idatendido" value="<?= $id ?>">
                            <input class="btn btn-danger" type="button" id="fecharmodal" data-dismiss="modal" value="Cancelar Alteração">
                            <input class="btn btn-primary" type="submit" id="formsubmit" value="Alterar imagem">
                          </div>
                        </div>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="widget-toggle-expand mb-md">
                  <div class="widget-header">
                    <div class="widget-content-expanded">
                      <ul class="simple-todo-list">
                      </ul>
                    </div>
                  </div>
                </div>
              </div>
              <?php
                $atendidoControle = new AtendidoControle();
                $idFichaMedica = $atendidoControle->buscarFichaMedicaAtendido((int)$id);
                $permissao = $atendidoControle->verificaPermissaoSaude((int)$_SESSION['id_pessoa']);
                if ($permissao && !empty($idFichaMedica)):
              ?>  
            <div class="panel-footer text-center">
              <a href="../saude/profile_paciente.php?id_fichamedica=<?=$idFichaMedica;?>" class="btn btn-primary" id="botaoAcessarFichaIP" title="Acesso rápido à página da Ficha Médica do Paciente">Acessar Ficha Médica</a>
            </div> 
            <?php endif; ?>     
            </section>
          </div>
          <div class="col-md-8 col-lg-8 profile-content">
            <div class="tabs">
              <ul class="nav nav-tabs tabs-primary">
                <li class="active">
                  <a href="#overview" data-toggle="tab">Informações Pessoais</a>
                </li>
                <li>
                  <a href="#endereco" data-toggle="tab">Endereço</a>
                </li>
                <li>
                  <a href="#arquivo" data-toggle="tab">Arquivos</a>
                </li>
                <li>
                  <a href="#familiares" data-toggle="tab">Composição Familiar</a>
                </li>
                <li>
                  <a href="#ocorrencias" data-toggle="tab">Ocorrências</a>
                </li>
                <li>
                  <a href="#visitas" data-toggle="tab">Visitas</a>
                </li>
                  <li>
                    <a href="#processo-aceitacao" data-toggle="tab">Processo de Aceitação</a>
                  </li>
              </ul>
              <div class="tab-content">
                    <div id="overview" class="tab-pane active">
                    <form id="form-atendido" class="form-horizontal" method="post" action="../../controle/control.php">
                      <?= Csrf::inputField() ?>
                      <input type="hidden" name="nomeClasse" value="AtendidoControle">
                      <input type="hidden" name="metodo" value="alterarInfPessoal">
                      <h4 class="mb-xlg">Informações Pessoais</h4>
                      <fieldset>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileFirstName">Nome</label>
                          <div class="col-md-8">
                            <input type="text" class="form-control" disabled name="nome" id="nome" onkeypress="return Onlychars(event)">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileFirstName">Sobrenome</label>
                          <div class="col-md-8">
                            <input type="text" class="form-control" disabled name="sobrenome" id="sobrenome" onkeypress="return Onlychars(event)">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="genero">Gênero</label>
                          <div class="col-md-8">
                            <select class="form-control" name="sexo" id="genero" disabled>
                              <option value="">Não informado</option>
                              <option value="m">Masculino</option>
                              <option value="f">Feminino</option>
                              <option value="o">Outro</option>
                              <option value="n">Prefiro não informar</option>
                            </select>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="email">E-mail</label>
                          <div class="col-md-8">
                            <input type="email" class="form-control" disabled name="email" id="email" placeholder="Ex: usuario@email.com">
                        </div>
                      </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileCompany">Telefone</label>
                          <div class="col-md-8">
                            <input type="text" class="form-control" maxlength="14" minlength="14" name="telefone" id="telefone" disabled placeholder="Ex: (22)99999-9999" onkeypress="return Onlynumbers(event)" onkeyup="mascara('(##)#####-####',this,event)" value="<?= htmlspecialchars($oldInput['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileCompany">Nascimento</label>
                          <div class="col-md-8">
                            <input type="date" placeholder="dd/mm/aaaa" maxlength="10" class="form-control<?= !empty($fieldErrors['data_nascimento']) && $openModal !== 'depFormModal' ? ' is-invalid' : '' ?>" name="data_nascimento" disabled id="data_nascimento" max="<?php echo date('Y-m-d'); ?>" onchange="validarDataNascimento()" value="<?= $openModal !== 'depFormModal' ? htmlspecialchars($oldInput['data_nascimento'] ?? '', ENT_QUOTES, 'UTF-8') : '' ?>">
                            <?php if (!empty($fieldErrors['data_nascimento']) && $openModal !== 'depFormModal'): ?>
                              <div class="invalid-feedback d-block"><?= htmlspecialchars($fieldErrors['data_nascimento'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="cns">CNS</label>
                          <div class="col-md-8">
                            <input type="text" class="form-control" maxlength="15" name="cns" id="cns" disabled placeholder="Ex: 123456789012345" onkeypress="return Onlynumbers(event)">
                            <small class="form-text text-muted">Cadastro Nacional de Saúde</small>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="inputSuccess">Tipo sanguíneo</label>
                          <div class="col-md-6">
                            <select class="form-control input-lg mb-md" name="tipo_sanguineo" id="tipo_sanguineo" disabled>
                              <option selected id="tipoSanguineoSelecionado">Selecionar</option>
                              <option value="A+">A+</option>
                              <option value="A-">A-</option>
                              <option value="B+">B+</option>
                              <option value="B-">B-</option>
                              <option value="O+">O+</option>
                              <option value="O-">O-</option>
                              <option value="AB+">AB+</option>
                              <option value="AB-">AB-</option>
                            </select>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileCompany">Número do CPF</label>
                          <div class="col-md-6">
                            <input type="text" class="form-control<?= !empty($fieldErrors['cpf']) && $openModal !== 'depFormModal' ? ' is-invalid' : '' ?>" id="cpf" name="cpf" disabled
                              placeholder="Ex: 222.222.222-22" maxlength="14"
                              value="<?= htmlspecialchars($openModal !== 'depFormModal' ? ($oldInput['cpf'] ?? $atend->cpf ?? '') : ($atend->cpf ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                              onblur="validarCPF(this.value)"
                              onkeypress="return Onlynumbers(event)"
                              onkeyup="mascara('###.###.###-##',this,event)">
                            <?php if (!empty($fieldErrors['cpf']) && $openModal !== 'depFormModal'): ?>
                              <div class="invalid-feedback d-block"><?= htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                          </div>
                        </div>
                        <input type="hidden" name="idatendido" value=<?= $id ?>>
                        <button type="button" class="btn btn-primary" id="botaoEditarIP" onclick="editar_informacoes_pessoais()">Editar</button>
                        <input type="submit" class="btn btn-primary" disabled="true" value="Salvar" id="botaoSalvarIP">
                    </form>

                    <br />
                    <!--Exclusao -->

                    <div class="panel-footer">
                      <div class="row">
                        <div class="col-md-9">
                          <?php
                          $atend = json_decode($atend)[0];
                          if ($atend->status == 1):
                          ?>
                            <button id="excluir" type="button" class="btn btn-danger" data-toggle="modal" data-target="#exclusao">Desativar</button>
                          <?php
                          elseif ($atend->status == 2):
                          ?>
                            <form action="../../controle/control.php?metodo=alterarStatus&nomeClasse=AtendidoControle" method="post">
                              <?= Csrf::inputField() ?>
                              <input type="hidden" name="idatendido" value=<?= $id ?>>
                              <input type="hidden" name="operacao" value='ativar'>
                              <button class="btn btn-primary" type="submit">Ativar</button>
                            </form>
                          <?php
                          endif;
                          ?>
                        </div>
                      </div>
                    </div>
                    <div class="modal fade" id="exclusao" role="dialog">
                      <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                          <div class="modal-header">
                            <button type="button" class="close" aba-dismiss="modal">×</button>
                            <h3>Desativar um atendido</h3>
                          </div>
                          <div class="modal-body">
                            <p>Tem certeza que deseja desativar esse atendido?</p>
                            <form action="../../controle/control.php?metodo=alterarStatus&nomeClasse=AtendidoControle" method="post" class="d-flex">
                              <?= Csrf::inputField() ?>
                              <input type="hidden" name="idatendido" value=<?= $id ?>>
                              <input type="hidden" name="operacao" value='desativar'>
                              <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                              <button class="btn btn-primary me-2" type="submit">Confirmar</button>
                            </form>
                          </div>

                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Aba  de  Endereço -->

                  <div id="endereco" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>

                        <h2 class="panel-title">Endereço</h2>
                      </header>
                      <div class="panel-body">
                        <!--Endereço-->
                        <hr class="dotted short">
                        <form id="formAlterarEnderecoAtendido" class="form-horizontal" method="post" action="../../controle/control.php">
                          <input type="hidden" name="nomeClasse" value="AtendidoControle">
                          <input type="hidden" name="metodo" value="alterarEndereco">
                          <?= Csrf::inputField() ?>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="cep">CEP</label>
                            <div class="col-md-8">
                              <input type="text" name="cep" value="" size="10" onblur="pesquisacep(this.value);" class="form-control" id="cep" maxlength="9" placeholder="Ex: 22222-222" onkeydown="return Onlynumbers(event)" onkeyup="mascara('#####-###',this,event)">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="estado">Estado</label>
                            <div class="col-md-8">
                              <input type="text" name="estado" size="60" class="form-control" id="estado">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="cidade">Cidade</label>
                            <div class="col-md-8">
                              <input type="text" size="40" class="form-control" name="cidade" id="cidade">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="bairro">Bairro</label>
                            <div class="col-md-8">
                              <input type="text" name="bairro" size="40" class="form-control" id="bairro">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="rua">Logradouro</label>
                            <div class="col-md-8">
                              <input type="text" name="rua" size="2" class="form-control" id="rua">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="profileCompany">Número residencial</label>
                            <div class="col-md-4">
                              <input type="number" min="0" oninput="this.value = Math.abs(this.value)" class="form-control" name="numero_residencia" id="numero_residencia">
                            </div>
                            <div class="col-md-3">
                              <label>Não possuo número
                                <input type="checkbox" id="numResidencial" name="naoPossuiNumeroResidencial" style="margin-left: 4px" onclick="return numero_residencial()">
                              </label>
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="profileCompany">Complemento</label>
                            <div class="col-md-8">
                              <input type="text" class="form-control" name="complemento" id="complemento">
                            </div>
                          </div>
                          <div class="form-group">
                            <label class="col-md-3 control-label" for="ibge">IBGE</label>
                            <div class="col-md-8">
                              <input type="text" size="8" name="ibge" class="form-control" id="ibge">
                            </div>
                          </div>
                          <div class="form-group center">
                            <input type="hidden" name="idatendido" value=<?= $id ?>>
                            <button type="button" class="btn btn-primary" id="botaoEditarEndereco" onclick="return editar_endereco()">Editar</button>
                            <input id="botaoSalvarEndereco" type="submit" class="btn btn-primary" disabled="true" value="Salvar">
                        </form>
                      </div>
                    </section>
                  </div>
                  <!-- Composição Familiar -->
                  <div id="familiares" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>
                        <h2 class="panel-title">Composição Familiar</h2>
                      </header>
                      <div class="panel-body">
                        <div class="profile-table-scroll">
                        <table class="table table-bordered table-striped mb-none" id="datatable-dependente">
                          <thead>
                            <tr>
                              <th>Nome</th>
                              <th>Telefone</th>
                              <th>Parentesco</th>
                              <th>Ação</th>
                            </tr>
                          </thead>
                          <tbody id="dep-tab">

                          </tbody>
                        </table>
                        </div>
                        <br>
                        <!-- Button trigger modal -->
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#depFormModal">
                          Adicionar Membro
                        </button>
                      </div>

                      <!-- Modal Form Composição Familiar -->
                      <div class="modal fade" id="depFormModal" tabindex="-1" role="dialog" aria-labelledby="depFormModalLabel" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                          <div class="modal-content">
                            <div class="modal-header" style="display: flex;justify-content: space-between;">
                              <h5 class="modal-title" id="exampleModalLabel">Adicionar Membro à Composição Familiar</h5>
                              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                              </button>
                            </div>
                            <form action='familiar_cadastrar.php' method='post' id='funcionarioDepForm'>
                              <div class="modal-body" style="padding: 15px 40px">
                                <div class="form-group" style="display: grid;">
                                  <div class="form-group">
                                    <label class="col-md-3 control-label" for="cpf">CPF</label>
                                    <div class="col-md-6">
                                      <input type="text" class="form-control<?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? ' is-invalid' : '' ?>" id="cpf" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14" onblur="validarCPF(this.value)" onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##',this,event)" value="<?= $openModal === 'depFormModal' ? htmlspecialchars($oldInput['cpf'] ?? '', ENT_QUOTES, 'UTF-8') : '' ?>">
                                    </div>
                                  </div>
                                  <div class="form-group">
                                    <label class="col-md-3 control-label" for="profileCompany"></label>
                                    <div class="col-md-6">
                                      <p id="cpfFamiliarInvalido" style="display: <?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? 'block' : 'none' ?>; color: #b30000"><?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') : 'CPF INVÁLIDO!' ?></p>
                                    </div>
                                  </div>
                                  <div class="form-group">
                                    <label class="col-md-3 control-label" for="parentesco">Parentesco<sup class="obrig">*</sup></label>
                                    <div class="col-md-6" style="display: flex;">
                                      <select name="id_parentesco" id="parentesco" class="<?= !empty($fieldErrors['id_parentesco']) && $openModal === 'depFormModal' ? 'is-invalid' : '' ?>">
                                        <option selected disabled>Selecionar...</option>
                                        <?php
                                        $parentescosAtendido = [];
                                        try {
                                          $stmtParentescosAtendido = $pdo->prepare("SELECT id_parentesco, descricao AS parentesco FROM parentesco ORDER BY descricao ASC");
                                          $stmtParentescosAtendido->execute();
                                          $parentescosAtendido = $stmtParentescosAtendido->fetchAll(PDO::FETCH_ASSOC);
                                        } catch (PDOException $e) {
                                          error_log("Erro: Falha ao buscar parentescos do atendido: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
                                        }

                                        foreach ($parentescosAtendido as $item) {
                                          $selected = $openModal === 'depFormModal' && isset($oldInput['id_parentesco']) && (string)$oldInput['id_parentesco'] === (string)$item["id_parentesco"] ? ' selected' : '';
                                          echo ("
                                            <option value='" . $item["id_parentesco"] . "'{$selected}>" . htmlspecialchars($item["parentesco"]) . "</option>
                                            ");
                                        }
                                        ?>
                                      </select>
                                      <a onclick="adicionarParentesco()" style="margin: 0 20px;"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                                    </div>
                                  </div>
                                  <input type="hidden" name="idatendido" value="<?= $id ?>" readonly>
                                  <?php if (!empty($fieldErrors['id_parentesco']) && $openModal === 'depFormModal'): ?>
                                    <p class="help-block text-danger"><?= htmlspecialchars($fieldErrors['id_parentesco'], ENT_QUOTES, 'UTF-8') ?></p>
                                  <?php endif; ?>
                                  <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                    <input type="submit" id="cadastrarFamiliar" value="Enviar" class="btn btn-primary">
                                  </div>
                                </div>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>
                    </section>
                  </div>

                  <!-- Aba de arquivo -->
                  <div id="arquivo" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>
                        <h2 class="panel-title">Arquivos</h2>
                      </header>
                      <div class="panel-body">
                        <table class="table table-bordered table-striped mb-none">
                          <thead>
                            <tr>
                              <th>Arquivo</th>
                              <th>Data</th>
                              <th>Ação</th>
                            </tr>
                          </thead>
                          <tbody id="doc-tab">
                          </tbody>
                        </table>
                        <br>
                        <?php
                        $tiposDocumentoAtendido = [];
                        try {
                          $stmtTiposDocumentoAtendido = $pdo->prepare("SELECT * FROM atendido_docs_atendidos ORDER BY descricao ASC");
                          $stmtTiposDocumentoAtendido->execute();
                          $tiposDocumentoAtendido = $stmtTiposDocumentoAtendido->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          error_log("Erro: Falha ao buscar tipos de documento do atendido: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
                        }
                        $uploadMaxFilesize = ini_get('upload_max_filesize');
                        $uploadMaxFilesizeFormatado = preg_replace('/^(\d+(?:[.,]\d+)?)\s*([KMG])$/i', '$1 $2B', (string)$uploadMaxFilesize);
                        $converterTamanhoParaBytes = static function ($valor) {
                          $valor = trim((string)$valor);
                          if ($valor === '') {
                            return 0;
                          }

                          $numero = (float)$valor;
                          $unidade = strtolower(substr($valor, -1));

                          switch ($unidade) {
                            case 'g':
                              $numero *= 1024;
                            case 'm':
                              $numero *= 1024;
                            case 'k':
                              $numero *= 1024;
                              break;
                          }

                          return (int)$numero;
                        };
                        $uploadMaxFilesizeBytes = $converterTamanhoParaBytes($uploadMaxFilesize);
                        $modalUploadConfig = [
                          'button' => [
                            'label' => 'Adicionar',
                            'onclick' => 'gerarTipo()'
                          ],
                          'modal' => [
                            'id' => 'docFormModal',
                            'label_id' => 'docFormModalLabel',
                            'title' => 'Adicionar arquivo'
                          ],
                          'form' => [
                            'id' => 'atendidoDocForm',
                            'action' => '../../controle/control.php',
                            'method' => 'post',
                            'enctype' => 'multipart/form-data',
                            'onsubmit' => 'return verificaTipo(event)',
                            'hidden_fields' => [
                              'nomeClasse' => 'AtendidoDocumentacaoControle',
                              'metodo' => 'create',
                              'id_atendido' => (int)$id
                            ]
                          ],
                          'select' => [
                            'id' => 'tipoDocumento',
                            'name' => 'id_tipo_documentacao',
                            'label' => 'Tipo de arquivo',
                            'placeholder' => 'Selecionar',
                            'options' => $tiposDocumentoAtendido,
                            'value_key' => 'idatendido_docs_atendidos',
                            'label_key' => 'descricao',
                            'add_button_onclick' => 'adicionar_tipo()',
                            'add_button_title' => 'Adicionar tipo de arquivo'
                          ],
                          'file' => [
                            'id' => 'arquivoDocumentoAtendido',
                            'name' => 'arquivo',
                            'label' => 'Arquivo',
                            'accept' => '.png,.jpeg,.jpg,.pdf,.docx,.doc,.odp',
                            'help' => 'PNG, JPG, PDF, DOC, DOCX e ODP.',
                            'max_size_bytes' => $uploadMaxFilesizeBytes
                          ]
                        ];
                        require dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'modal_upload_arquivo.php';
                        unset($modalUploadConfig, $tiposDocumentoAtendido, $uploadMaxFilesizeBytes, $converterTamanhoParaBytes);
                        ?>

                        <div class="modal fade upload-modal" id="tipoDocAtendidoFormModal" tabindex="-1" role="dialog" aria-labelledby="tipoDocAtendidoFormModalLabel" aria-hidden="true">
                          <div class="modal-dialog" role="document">
                            <div class="modal-content">
                              <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                  <span aria-hidden="true">&times;</span>
                                </button>
                                <h4 class="modal-title" id="tipoDocAtendidoFormModalLabel">Adicionar tipo de arquivo</h4>
                              </div>
                              <div class="modal-body">
                                <div id="tipoDocAtendidoFormError" class="alert alert-danger alert-dismissible fade" style="display: none;" role="alert">
                                  <button type="button" class="close" aria-label="Fechar" onclick="limparErroModalTipoDocAtendido(); return false;">
                                    <span aria-hidden="true">&times;</span>
                                  </button>
                                  <span id="tipoDocAtendidoFormErrorText"></span>
                                </div>
                                <div class="form-group">
                                  <label class="control-label" for="novoTipoDocAtendidoInput">
                                    Descrição <sup class="obrig">*</sup>
                                  </label>
                                  <input type="text" class="form-control" id="novoTipoDocAtendidoInput" placeholder="Nome do tipo de arquivo" maxlength="100" />
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                                <button type="button" class="btn btn-primary" onclick="confirmarAdicionarTipo()">Salvar</button>
                              </div>
                            </div>
                          </div>
                        </div>

                    </section>
                  </div>
                  <div id="ocorrencias" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>
                        <h2 class="panel-title">Ocorrências</h2>
                      </header>
                      <div class="panel-body">
                        <table class="table table-bordered table-striped mb-none">
                          <thead>
                            <tr>
                              <th>Data</th>
                              <th>Tipo</th>
                              <th>Informações</th>
                              <th style="width: 120px;">Ações</th>
                            </tr>
                          </thead>
                          <tbody id="doc-tabl">
                            <?php
                            $stmt = $pdo->prepare(
                              "SELECT ao.data, ao.descricao, ao.idatendido_ocorrencias, t.descricao AS tipo " .
                                "FROM atendido_ocorrencia ao " .
                                "LEFT JOIN atendido_ocorrencia_tipos t " .
                                "ON ao.atendido_ocorrencia_tipos_idatendido_ocorrencia_tipos = t.idatendido_ocorrencia_tipos " .
                                "WHERE atendido_idatendido = :id ORDER BY ao.data DESC"
                            );
                            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                            $stmt->execute();
                            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if (empty($resultados)) {
                              echo '<tr><td colspan="4" class="text-center text-muted">Nenhuma ocorrência cadastrada</td></tr>';
                            }

                            foreach ($resultados as $item) {
                              $data = explode('-', $item["data"]);
                            ?>
                              <tr style="cursor: pointer;" onclick="clicar(<?= (int)$item['idatendido_ocorrencias'] ?>)">
                                <td><?= $data[2] . "/" . $data[1] . "/" . $data[0] ?></td>
                                <td><?= htmlspecialchars($item['tipo'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                  <?= htmlspecialchars(
                                    strip_tags(
                                      html_entity_decode($item["descricao"], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                  ) ?>
                                </td>

                                <td>
                                  <button class="btn btn-xs btn-primary editar-ocorrencia"
                                    type="button"
                                    title="Editar"
                                    data-id="<?= (int)$item['idatendido_ocorrencias'] ?>"
                                    data-descricao="<?= htmlspecialchars(
                                                      strip_tags(
                                                        html_entity_decode($item["descricao"], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                                      ),
                                                      ENT_QUOTES,
                                                      'UTF-8'
                                                    ) ?>"
                                    data-data="<?= htmlspecialchars($item["data"]) ?>">
                                    <i class="fa fa-edit"></i>
                                  </button>
                                  <button class="btn btn-xs btn-danger excluir-ocorrencia"
                                    type="button"
                                    title="Excluir"
                                    data-id="<?= (int)$item['idatendido_ocorrencias'] ?>"
                                    data-descricao="<?= htmlspecialchars(strip_tags($item["descricao"])) ?>">
                                    <i class="fa fa-trash"></i>
                                  </button>
                                </td>
                              </tr>
                            <?php } ?>
                          </tbody>
                        </table>
                        <br>
                        <div>
                          <a href="cadastro_ocorrencia.php?atendido_id=<?= (int)$id ?>" class="btn btn-primary">Cadastrar Ocorrência</a>
                        </div>
                      </div>
                    </section>
                  </div>

                  <div id="visitas" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>
                        <h2 class="panel-title">Visitas recebidas</h2>
                      </header>
                      <div class="panel-body">
                        <?php
                        // Visitas registradas pela Recepção em que este atendido foi visitado (issue #2153).
                        // Uma falha aqui (consulta ou data inválida) não pode derrubar o resto do perfil:
                        // os dados e as datas são preparados antes de montar o HTML e, se algo falhar,
                        // a aba mostra um aviso e o erro vai para o log.
                        $escaparVisita = fn($texto) => htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
                        $dataHoraVisita = fn($valor) => (new DateTimeImmutable($valor))->format('d/m/Y H:i');

                        $visitasAtendido = [];
                        $idsVisitantesAtendido = [];
                        $erroVisitasAtendido = false;

                        try {
                          require_once "../../dao/VisitaDAO.php";
                          $visitasAtendido = (new VisitaDAO($pdo))->listarVisitasDoAtendido((int) $id);

                          foreach ($visitasAtendido as &$visitaAtendido) {
                            $visitaAtendido['entrada_formatada'] = $dataHoraVisita($visitaAtendido['horario_entrada']);
                            $visitaAtendido['saida_formatada'] = $visitaAtendido['em_andamento'] ? null : $dataHoraVisita($visitaAtendido['horario_saida']);

                            foreach ($visitaAtendido['visitantes'] as $visitanteAtendido) {
                              $idsVisitantesAtendido[(int) $visitanteAtendido['id_visitante']] = true;
                            }
                          }
                          unset($visitaAtendido);
                        } catch (Throwable $e) {
                          error_log('[Profile_Atendido] Falha ao carregar as visitas do atendido ' . (int) $id . ': ' . $e);
                          $visitasAtendido = [];
                          $idsVisitantesAtendido = [];
                          $erroVisitasAtendido = true;
                        }
                        ?>

                        <?php if ($erroVisitasAtendido) : ?>
                          <div class="alert alert-warning text-center mb-none">
                            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                            Não foi possível carregar as visitas deste atendido. Tente recarregar a página.
                          </div>
                        <?php elseif (empty($visitasAtendido)) : ?>
                          <p class="text-center text-muted">Nenhuma visita registrada para este atendido.</p>
                        <?php else : ?>
                          <p class="text-muted">
                            <i class="fa fa-info-circle" aria-hidden="true"></i>
                            <?= count($visitasAtendido) ?> <?= count($visitasAtendido) === 1 ? 'visita' : 'visitas' ?>
                            de <?= count($idsVisitantesAtendido) ?> <?= count($idsVisitantesAtendido) === 1 ? 'visitante' : 'visitantes' ?>.
                            A última entrada foi em <?= $escaparVisita($visitasAtendido[0]['entrada_formatada']) ?>.
                            Clique no nome de um visitante para ver a ficha dele.
                          </p>
                          <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-none tabela-visitas-atendido">
                              <thead>
                                <tr>
                                  <th>Entrada</th>
                                  <th>Saída</th>
                                  <th>Visitantes</th>
                                  <th>Descrição</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php foreach ($visitasAtendido as $visitaAtendido) : ?>
                                  <tr>
                                    <td class="text-nowrap"><?= $escaparVisita($visitaAtendido['entrada_formatada']) ?></td>
                                    <td class="text-nowrap">
                                      <?php if ($visitaAtendido['em_andamento']) : ?>
                                        <?php $diasVisita = (int) ($visitaAtendido['dias_em_andamento'] ?? 0); ?>
                                        <span class="label <?= $diasVisita > 0 ? 'label-danger' : 'label-warning' ?>">
                                          Em andamento<?= $diasVisita > 0 ? ' há ' . $diasVisita . ($diasVisita === 1 ? ' dia' : ' dias') : '' ?>
                                        </span>
                                      <?php else : ?>
                                        <?= $escaparVisita($visitaAtendido['saida_formatada']) ?>
                                      <?php endif; ?>
                                    </td>
                                    <td>
                                      <?php foreach ($visitaAtendido['visitantes'] as $indiceVisitante => $visitanteAtendido) : ?>
                                        <?= $indiceVisitante > 0 ? '<br>' : '' ?>
                                        <a href="#" class="link-visitante-atendido" data-id="<?= (int) $visitanteAtendido['id_visitante'] ?>">
                                          <?= $escaparVisita(trim($visitanteAtendido['nome'] . ' ' . $visitanteAtendido['sobrenome'])) ?>
                                        </a>
                                      <?php endforeach; ?>
                                    </td>
                                    <td>
                                      <?php $descricaoVisita = trim((string) $visitaAtendido['descricao']); ?>
                                      <?= $descricaoVisita === '' ? '<span class="text-muted">Sem descrição</span>' : $escaparVisita($descricaoVisita) ?>
                                    </td>
                                  </tr>
                                <?php endforeach; ?>
                              </tbody>
                            </table>
                          </div>
                        <?php endif; ?>
                      </div>
                    </section>
                  </div>

                  <div id="processo-aceitacao" class="tab-pane">
                    <section class="panel">
                      <header class="panel-heading">
                        <div class="panel-actions">
                          <a href="#" class="fa fa-caret-down"></a>
                        </div>
                        <h2 class="panel-title">Processo de Aceitação</h2>
                      </header>
                      <div class="panel-body">
                        <?php if (empty($processoAceitacao)): ?>
                          <div class="alert alert-warning">
                            Nenhum processo de aceitação foi encontrado para este atendido.
                          </div>
                          <div class="text-left" style="margin-top: 20px;">
                            <a class="btn btn-primary" href="processo_aceitacao.php?modal=modalNovoProcesso&idpessoa=<?=
                            urlencode($atendidoDados[0]['id_pessoa'] ?? '')?>">
                              <i class="fa fa-external-link"></i> Cadastrar processo de aceitação
                            </a>
                          </div>
                        <?php else: ?>
                          <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-none">
                              <thead>
                                <tr>
                                  <th class="panel-title">Descrição</th>
                                </tr>
                              </thead>
                              <tbody>
                                <tr>
                                  <td style="white-space: pre-wrap;"><?= htmlspecialchars($descricaoFormatada ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                              </tbody>
                            </table>
                          </div>
                          <br>

                          <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-none">
                              <thead>
                                <tr>
                                  <th>Título</th>                                 
                                  <th>Status</th>
                                  <th>Data de Início</th>
                                  <th>Data de Conclusão</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php if (empty($etapasProcessoAceitacao)): ?>
                                  <tr>
                                    <td colspan="5" class="text-center text-muted">Nenhuma etapa cadastrada para este processo.</td>
                                  </tr>
                                <?php else: ?>
                                  <?php foreach ($etapasProcessoAceitacao as $etapaProcessoAceitacao): ?>
                                    <tr>
                                      <td><?= htmlspecialchars($etapaProcessoAceitacao['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                      <td><?= htmlspecialchars($etapaProcessoAceitacao['status_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></td>                                   
                                      <td><?= !empty($etapaProcessoAceitacao['data_inicio']) ? date('d/m/Y', strtotime($etapaProcessoAceitacao['data_inicio'])) : 'Não informada' ?></td>
                                      <td><?= !empty($etapaProcessoAceitacao['data_fim']) ? date('d/m/Y', strtotime($etapaProcessoAceitacao['data_fim'])) : 'Em andamento' ?></td>
                                      </td>
                                    </tr>
                                  <?php endforeach; ?>
                                <?php endif; ?>
                              </tbody>
                            </table>
                          </div>

                          <div class="text-left" style="margin-top: 20px;">
                            <a class="btn btn-primary" href="etapa_processo.php?id=<?= (int)$processoAceitacao['id'] ?>">
                              <i class="fa fa-external-link"></i> Abrir processo de aceitação
                            </a>
                          </div>
                        <?php endif; ?>
                      </div>
                    </section>
                  </div>

                  <div class="modal fade" id="modalEditarOcorrencia" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" action="../../controle/control.php">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5>Editar Ocorrência</h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                          </div>
                          <div class="modal-body">
                            <input type="hidden" name="nomeClasse" value="Atendido_ocorrenciaControle">
                            <input type="hidden" name="metodo" value="atualizar">
                            <input type="hidden" name="id_ocorrencia" id="edit_id_ocorrencia">
                            <input type="hidden" name="id_atendido" value="<?= (int)$id ?>">

                            <div class="form-group">
                              <label>Data:</label>
                              <input type="date" name="data_ocorrencia" id="edit_data_ocorrencia" class="form-control" required>
                            </div>
                            <div class="form-group">
                              <label>Descrição:</label>
                              <textarea name="descricao" id="edit_descricao" class="form-control" rows="4" required></textarea>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Salvar</button>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>


                  <div class="modal fade" id="modalEditarOcorrencia" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog">
                      <form method="POST" action="../../controle/control.php" class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title">Editar Ocorrência</h5>
                          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                            <span aria-hidden="true">&times;</span>
                          </button>
                        </div>
                        <div class="modal-body">
                          <input type="hidden" name="nomeClasse" value="Atendido_ocorrenciaControle">
                          <input type="hidden" name="metodo" value="atualizar">
                          <input type="hidden" name="id_ocorrencia" id="edit_id_ocorrencia">
                          <input type="hidden" name="id_atendido" value="<?= (int)$id ?>">

                          <div class="form-group">
                            <label>Data da ocorrência</label>
                            <input type="date" name="data_ocorrencia" id="edit_data_ocorrencia" class="form-control" required>
                          </div>
                          <div class="form-group">
                            <label>Descrição</label>
                            <textarea name="descricao" id="edit_descricao" class="form-control" rows="4" required></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                          <button type="submit" class="btn btn-primary">Salvar</button>
                        </div>
                      </form>
                    </div>
                  </div>

                  <!-- end: page -->
      </section>
      <div align="right">
        <iframe src="https://www.wegia.org/software/footer/pessoa.html" width="200" height="60" style="border:none;"></iframe>
      </div>
  </section>

  <!-- Vendor -->
  <script src="../../assets/vendor/select2/select2.js"></script>
  <script src="../geral/post.js"></script>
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
  <div class="modal fade" id="excluirimg" role="dialog">
    <div class="modal-dialog">
      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">×</button>
          <h3>Excluir um Documento</h3>
        </div>
        <div class="modal-body">
          <p> Tem certeza que deseja excluir a imagem desse documento? Essa ação não poderá ser desfeita! </p>
          <form action="../../controle/control.php" method="GET">
            <input type="hidden" name="id_documento" id="excluirdoc">
            <input type="hidden" name="nomeClasse" value="DocumentoControle">
            <input type="hidden" name="metodo" value="excluir">
            <input type="hidden" name="id" value="">
            <input type="submit" value="Confirmar" class="btn btn-success">
            <button button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  <iv class="modal fade" id="editimg" role="dialog">
    <div class="modal-dialog">
      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">X</button>
          <h3>Alterar um Documento</h3>
        </div>
        <div class="modal-body">
          <p> Selecione o benefício referente a nova imagem</p>
          <form action="../../controle/control.php" method="POST" enctype="multipart/form-data">
            <select name="descricao" id="teste">
              <option value="Certidão de Nascimento">Certidão de Nascimento</option>
              <option value="Certidão de Casamento">Certidão de Casamento</option>
              <option value="Curatela">Curatela</option>
              <option value="INSS">INSS</option>
              <option value="LOAS">LOAS</option>
              <option value="FUNRURAL">FUNRURAL</option>
              <option value="Título de Eleitor">Título de Eleitor</option>
              <option value="CTPS">CTPS</option>
              <option value="SAF">SAF</option>
              <option value="SUS">SUS</option>
              <option value="BPC">BPC</option>
              <option value="CPF">CPF</option>
              <option value="Registro Geral">RG</option>
            </select><br />

            <p> Selecione a nova imagem</p>
            <div class="col-md-12">
              <input type="file" name="doc" size="60" class="form-control">
            </div><br />
            <input type="hidden" name="id_documento" id="id_documento">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="nomeClasse" value="DocumentoControle">
            <input type="hidden" name="metodo" value="alterar">
            <input type="submit" value="Confirmar" class="btn btn-success">
            <button button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
          </form>
        </div>
      </div>
    </div>
    </div>
    <script>
      function funcao1() {
        var cpfs = [{
          "cpf": "admin",
          "id": "1"
        }];
        var cpf_atendido = $("#cpf").val();
        var cpf_atendido_correto = cpf_atendido.replace(".", "").replace(".", "").replace(".", "").replace("-", "");
        var apoio = 0;
        var cpfs1 = [];
        $.each(cpfs, function(i, item) {
          if (item.cpf == cpf_atendido_correto) {
            alert("Alteração não realizada! O CPF informado já está cadastrado no sistema");
            apoio = 1;
          }
        });
        $.each(cpfs1, function(i, item) {
          if (item.cpf == cpf_atendido_correto) {
            alert("Cadastro não realizado! O CPF informado já está cadastrado no sistema");
            apoio = 1;
          }
        });
        if (apoio == 0) {
          alert("Cadastrado com sucesso!");
        }
      }

      function funcao3() {
        var idatend = <?= json_encode($id) ?>;
        var cpfs = <?= json_encode(isset($_SESSION['cpf_atendido']) ? $_SESSION['cpf_atendido'] : []) ?>;
        var cpf_atendido = $("#cpf").val();
        var cpf_atendido_correto = cpf_atendido.replace(".", "").replace(".", "").replace(".", "").replace("-", "");
        var apoio = 0;
        var cpfs1 = <?= json_encode(isset($_SESSION['cpf_atendido']) ? $_SESSION['cpf_atendido'] : []) ?>;
        $.each(cpfs, function(i, item) {
          if (item.cpf == cpf_atendido_correto && item.id != idatend) {
            alert("Alteração não realizada! O CPF informado já está cadastrado no sistema");
            apoio = 1;
          }
        });
        $.each(cpfs1, function(i, item) {
          if (item.cpf == cpf_atendido_correto) {
            alert("Cadastro não realizado! O CPF informado já está cadastrado no sistema");
            apoio = 1;
          }
        });
        if (apoio == 0) {
          alert("Editado com sucesso!");
        }
      }
    </script>

    <script>
      function removerFuncionarioDocs(id_doc) {
        if (!window.confirm("Tem certeza que deseja remover esse documento?")) {
          return false;
        }
        let url = "documento_excluir.php?id_doc=" + id_doc + "&idatendido=<?= $id ?>";
        let data = "";
        post(url, data, listarFunDocs);
      }
    </script>
    <script>
      function removerDependente(id_dep) {
        let url = "familiar_remover.php";
        let data = "idatendido=<?= $id ?>&id_dependente=" + id_dep;
        post(url, data, verificaSucesso);
      }
    </script>
    <script>
      function verificaSucesso(response) {
        if (response.errorInfo) {
          if (response.errorInfo[1] == 1451) {
            window.alert("O dependente possui documentos cadastrados em seu nome. Retire-os do bando de dados antes de remover o dependente.");
          } else {
            window.alert("Houve um erro ao retirar o dependente. Verifique se todos os documentos referentes a ele foram removidos antes de prosseguir.");
          }
          return false;
        }
        listarDependentes(response);
      }

      function gerarTipo() {
        url = '../../dao/exibir_tipo_docs_atendido.php';
        $.ajax({
          data: '',
          type: "POST",
          url: url,
          async: true,
          success: function(response) {
            var descricao = response;
            $('#tipoDocumento').empty();
            $('#tipoDocumento').append('<option selected disabled>Selecionar</option>');
            $.each(descricao, function(i, item) {
              $('#tipoDocumento').append('<option value="' + item.idatendido_docs_atendidos + '">' + item.descricao + '</option>');
            });
          },
          dataType: 'json'
        });
      }

      function adicionar_tipo() {
        const input = document.getElementById('novoTipoDocAtendidoInput');
        if (input) input.value = '';
        limparErroModalTipoDocAtendido();
        $('#tipoDocAtendidoFormModal').modal('show');
      }

      async function confirmarAdicionarTipo() {
        const input = document.getElementById('novoTipoDocAtendidoInput');
        const tipo = input ? input.value.trim() : '';

        if (!tipo) {
          exibirErroModalTipoDocAtendido('O nome do tipo de arquivo é obrigatório.');
          return;
        }

        try {
          const response = await fetch('../../dao/adicionar_tipo_docs_atendido.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'tipo=' + encodeURIComponent(tipo)
          });
          if (!response.ok) throw new Error('Erro na requisição');
          await response.text();
          $('#tipoDocAtendidoFormModal').modal('hide');
          gerarTipo();
        } catch (error) {
          exibirErroModalTipoDocAtendido('Não foi possível salvar o tipo de arquivo. Tente novamente.');
          console.error('Erro ao enviar dados:', error);
        }
      }

      function validarCPF(strCPF) {

        if (strCPF && !testaCPF(strCPF)) {
          $('#cpfFamiliarInvalido').show();
          document.getElementById("cadastrarFamiliar").disabled = true;

        } else {
          $('#cpfFamiliarInvalido').hide();

          document.getElementById("cadastrarFamiliar").disabled = false;
        }
      }

      let timeoutErroModalTipoDocAtendido = null;
      let timeoutFecharAnimacaoErroTipoDocAtendido = null;

      function exibirErroModalTipoDocAtendido(mensagem) {
        const alerta = document.getElementById('tipoDocAtendidoFormError');
        const texto = document.getElementById('tipoDocAtendidoFormErrorText');
        if (!alerta || !texto) return;
        texto.textContent = mensagem;
        alerta.style.display = 'block';
        alerta.classList.remove('is-visible');
        void alerta.offsetWidth;
        alerta.classList.add('is-visible');
        if (timeoutErroModalTipoDocAtendido) clearTimeout(timeoutErroModalTipoDocAtendido);
        if (timeoutFecharAnimacaoErroTipoDocAtendido) {
          clearTimeout(timeoutFecharAnimacaoErroTipoDocAtendido);
          timeoutFecharAnimacaoErroTipoDocAtendido = null;
        }
        timeoutErroModalTipoDocAtendido = setTimeout(() => limparErroModalTipoDocAtendido(), 10000);
      }

      function limparErroModalTipoDocAtendido() {
        const alerta = document.getElementById('tipoDocAtendidoFormError');
        const texto = document.getElementById('tipoDocAtendidoFormErrorText');
        if (!alerta || !texto) return;
        alerta.classList.remove('is-visible');
        if (timeoutErroModalTipoDocAtendido) {
          clearTimeout(timeoutErroModalTipoDocAtendido);
          timeoutErroModalTipoDocAtendido = null;
        }
        if (timeoutFecharAnimacaoErroTipoDocAtendido) clearTimeout(timeoutFecharAnimacaoErroTipoDocAtendido);
        timeoutFecharAnimacaoErroTipoDocAtendido = setTimeout(() => {
          alerta.style.display = 'none';
          texto.textContent = '';
          timeoutFecharAnimacaoErroTipoDocAtendido = null;
        }, 350);
      }

      $(document).on('show.bs.modal', '#tipoDocAtendidoFormModal', function() {
        const abertos = $('.modal.in').length;
        if (abertos === 0) return;
        const zIndex = 1050 + 10 * abertos;
        $(this).css('z-index', zIndex);
        setTimeout(function() {
          $('.modal-backdrop').not('.modal-stack').last().css('z-index', zIndex - 1).addClass('modal-stack');
        }, 0);
      });

      $(document).on('hidden.bs.modal', '#tipoDocAtendidoFormModal', function() {
        if ($('.modal.in').length) {
          $('body').addClass('modal-open');
        }
      });

      let timeoutErroModalDocumento = null;

      function exibirErroModalDocumento(mensagem) {
        const campoErro = document.getElementById('atendidoDocFormError');
        const textoErro = document.getElementById('atendidoDocFormErrorText');
        if (!campoErro) {
          return;
        }

        if (timeoutErroModalDocumento) {
          clearTimeout(timeoutErroModalDocumento);
        }

        if (textoErro) {
          textoErro.textContent = mensagem;
        }
        campoErro.classList.add('in');

        timeoutErroModalDocumento = setTimeout(function() {
          limparErroModalDocumento();
        }, 5000);
      }

      function limparErroModalDocumento() {
        const campoErro = document.getElementById('atendidoDocFormError');
        const textoErro = document.getElementById('atendidoDocFormErrorText');
        if (!campoErro) {
          return;
        }

        campoErro.classList.remove('in');
        if (textoErro) {
          textoErro.textContent = '';
        }

        if (timeoutErroModalDocumento) {
          clearTimeout(timeoutErroModalDocumento);
          timeoutErroModalDocumento = null;
        }
      }

      /**verifica se um tipo de documento foi selecionado antes de submeter o formulário ao backend */
      function verificaTipo(ev) {
        const tipo = document.getElementById('tipoDocumento');
        const arquivo = document.getElementById('arquivoDocumentoAtendido');

        limparErroModalDocumento();

        if (isNaN(tipo.value) || tipo.value < 1) {
          exibirErroModalDocumento('Selecione um tipo de documento adequado antes de prosseguir.');
          ev.preventDefault(); // impede o envio
          return false; // impede o fluxo normal do onclick
        }

        if (arquivo && arquivo.files && arquivo.files.length > 0) {
          const tamanhoMaximo = Number(arquivo.dataset.maxSizeBytes || 0);
          if (tamanhoMaximo > 0 && arquivo.files[0].size > tamanhoMaximo) {
            exibirErroModalDocumento('O arquivo selecionado excede o limite permitido de <?= addslashes($uploadMaxFilesizeFormatado) ?>.');
            ev.preventDefault();
            return false;
          }
        }

        // retorno true permite o envio normal do formulário
        return true;
      }
    </script>
    <script src="../geral/post.js"></script>
    <script src="../geral/formulario.js"></script>
    <script src="../../Functions/cep_form_validation.js"></script>
    <script src="../../Functions/atendido_parentesco.js"></script>
    <script>
      $(document).ready(function() {
        if (window.location.hash) {
          $('.nav-tabs a[href="' + window.location.hash + '"]').tab('show');
        }

        $('.editar-ocorrencia').on('click', function(e) {
          e.stopPropagation(); // não dispara o onclick da linha
          var btn = $(this);
          $('#edit_id_ocorrencia').val(btn.data('id'));
          $('#edit_descricao').val(btn.data('descricao'));
          $('#edit_data_ocorrencia').val(btn.data('data'));
          $('#modalEditarOcorrencia').modal('show');
        });

        $('.excluir-ocorrencia').on('click', function(e) {
          e.stopPropagation();
          var id = $(this).data('id');
          var desc = $(this).data('descricao');

          if (!confirm('Excluir esta ocorrência?\n\n' + desc)) {
            return;
          }

          var form = $('<form>', {
            method: 'POST',
            action: '../../controle/control.php'
          });

          form.append($('<input>', {
            type: 'hidden',
            name: 'nomeClasse',
            value: 'Atendido_ocorrenciaControle'
          }));
          form.append($('<input>', {
            type: 'hidden',
            name: 'metodo',
            value: 'excluir'
          }));
          form.append($('<input>', {
            type: 'hidden',
            name: 'id_ocorrencia',
            value: id
          }));

          $('body').append(form);
          form.submit();
        });

        inicializarValidacaoCepFormulario({
          formId: 'formAlterarEnderecoAtendido',
          estadoIds: ['estado']
        });

        <?php if ($openModal === 'depFormModal'): ?>
          $('#depFormModal').modal('show');
        <?php endif; ?>
      });
    </script>

    <!-- Aba Visitas: ficha do visitante (mesmo modal do histórico da Recepção) -->
    <?php require dirname(__DIR__) . '/recepcao/modal_ficha.php'; ?>
    <script src="../recepcao/js/ficha_recepcao.js"></script>
    <script>
      $(document).on('click', '.link-visitante-atendido', function (evento) {
        evento.preventDefault();
        window.FichaRecepcao.abrir('../../controle/control.php', {
          nomeClasse: 'AtendidoVisitaControle',
          metodo: 'fichaVisitante',
          id_atendido: <?= (int) $id ?>,
          id_visitante: Number($(this).data('id'))
        }, 'Ficha do visitante');
      });
    </script>

</body>

</html>
