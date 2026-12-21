<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION['usuario'])) {
  header("Location: ../index.php");
  exit();
} else {
  session_regenerate_id();
}

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);

if (!$id_pessoa || $id_pessoa < 1) {
  http_response_code(400);
  echo json_encode(['erro' => 'O id da pessoa informado não é válido.']);
  exit();
}

require_once "../permissao/permissao.php";
permissao($_SESSION['id_pessoa'], 11, 7);

//Sanitizar entrada do id_funcionario
$idFuncionario = filter_input(INPUT_GET, 'id_funcionario', FILTER_SANITIZE_NUMBER_INT);

//Verificar se é um id válido
if (!$idFuncionario || $idFuncionario < 1) {
  echo json_encode(['erro' => 'O id de um funcionário deve ser maior ou igual a 1.']);
  exit(400);
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
try {
  require_once "../../dao/Conexao.php";
  $pdo = Conexao::connect();

  if (!isset($_SESSION['funcionario'])) {
    header('Location: ../../controle/control.php?metodo=listarUm&nomeClasse=FuncionarioControle&id_funcionario=' . urlencode($idFuncionario));
    exit();
  } else {
    $func = $_SESSION['funcionario'];
    unset($_SESSION['funcionario']);
    // Adiciona Descrição de escala e tipo
    $func = json_decode($func);
    if ($func) {
      $func = $func[0];
      if ($func->tipo) {
        $stmtTipo = $pdo->prepare("SELECT descricao FROM tipo_quadro_horario WHERE id_tipo=:tipo");
        $stmtTipo->bindValue(':tipo', $func->tipo, PDO::PARAM_INT);
        $stmtTipo->execute();

        $func->tipo_descricao = $stmtTipo->fetch(PDO::FETCH_ASSOC)['descricao'];
      }
      if ($func->escala) {
        $stmtEscala = $pdo->prepare("SELECT descricao FROM escala_quadro_horario WHERE id_escala=:escala");
        $stmtEscala->bindValue(':escala', $func->escala, PDO::PARAM_INT);
        $stmtEscala->execute();

        $func->escala_descricao = $stmtEscala->fetch(PDO::FETCH_ASSOC)['descricao'];
      }
      $_SESSION['data_nasc'] = $func->data_nascimento;
      $_SESSION['data_emissao'] = $func->data_expedicao;
      $func = json_encode([$func]);
    }
  }
  require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

  $situacao = $pdo->query("SELECT * FROM situacao")->fetchAll();
  $cargo = $pdo->query("SELECT * FROM cargo")->fetchAll();
  // Adiciona a Função display_campo($nome_campo, $tipo_campo)
  require_once "../personalizacao_display.php";
  require_once "../../dao/Conexao.php";
  require_once ROOT . "/controle/FuncionarioControle.php";
  require_once ROOT . '/classes/Util.php';
  $cpf = new FuncionarioControle;
  $cpf->listarCPF();
  require_once ROOT . "/controle/AtendidoControle.php";
  $cpf1 = new AtendidoControle;
  $cpf1->listarCPF();
  require_once ROOT . '/controle/TipoRegistroProfissionalControle.php';
  $tipoRegistroProfissionalControle = new TipoRegistroProfissionalControle();
  $registroProfissionalTipos = $tipoRegistroProfissionalControle->listarTodos(1, false, false);
  require_once "../geral/msg.php";
  $oldInput = getSessionFormData();
  $fieldErrors = getSessionFormErrors();
  $openModal = getSessionOpenModal();
  $docfuncional = $pdo->prepare("SELECT * FROM funcionario_docs f JOIN funcionario_docfuncional docf ON f.id_docfuncional = docf.id_docfuncional WHERE id_funcionario =:idFuncionario");

  $docfuncional->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);

  require_once "../../classes/Funcionario.php";
  $dataNascimentoMaxima = Funcionario::getDataNascimentoMaxima();
  $dataNascimentoMinima = Funcionario::getDataNascimentoMinima();

  if (!$docfuncional->execute()) {
    echo json_encode(['erro' => 'Falha ao executar consulta da documentação do funcionário']);
    exit(500);
  }

  $docfuncional = $docfuncional->fetchAll(PDO::FETCH_ASSOC);
  foreach ($docfuncional as $key => $value) {
    $docfuncional[$key]["arquivo"] = gzuncompress($value["arquivo"]);
    // Recebendo informação se o usuário tem o campo 'adm_configurado' como true (1) ou false (0)
    //formatar data
    $data = new DateTime($value['data']);
    $docfuncional[$key]['data'] = $data->format('d/m/Y H:i:s');
  }
  $docfuncional = json_encode($docfuncional);
  $relacionamentos = $cpf->listarRelacionamentos((int)$idFuncionario);
  $dependente = json_encode($relacionamentos['dependentes']);
  $filiacao = json_encode($relacionamentos['filiacoes']);


  // Recebendo informação se o usuário tem o campo 'adm_configurado' como true (1) ou false (0)
  $stmt = $pdo->prepare('SELECT adm_configurado FROM pessoa WHERE id_pessoa=:idPessoa');
  $stmt->bindValue(':idPessoa', $id_pessoa, PDO::PARAM_INT);
  $stmt->execute();
  $adm_configurado = $stmt->fetch(PDO::FETCH_ASSOC)['adm_configurado'];

  // lógica de permissao para cargos
  $stmtAlvo = $pdo->prepare('SELECT p.id_pessoa, p.adm_configurado FROM pessoa p JOIN funcionario f ON p.id_pessoa = f.id_pessoa WHERE f.id_funcionario = :idFuncionario');
  $stmtAlvo->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);
  $stmtAlvo->execute();
  $alvo = $stmtAlvo->fetch(PDO::FETCH_ASSOC);

  $pode_editar_cargo = true;
  if ($alvo['id_pessoa'] == $id_pessoa) {
    $pode_editar_cargo = false;
  }
  if ($alvo['adm_configurado'] == 1 && $adm_configurado != 1) {
    $pode_editar_cargo = false;
  }

  $dataNascimentoMaxima = Funcionario::getDataNascimentoMaxima();
} catch (Exception $e) {
  Util::tratarException($e);
  exit();
}
?>
<!doctype html>
<html class="fixed" lang="pt-br">

<head>
  <!-- Basic -->
  <meta charset="UTF-8">
  <title>Perfil funcionário</title>
  <meta name="keywords" content="HTML5 Admin Template" />
  <meta name="description" content="Porto Admin - Responsive HTML5 Template">
  <meta name="author" content="okler.net">
  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <!-- Web Fonts  -->
  <link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet"
    type="text/css">
  <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
  <!-- Vendor CSS -->
  <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
  <link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
  <link rel="stylesheet" href="../../assets/vendor/magnific-popup/magnific-popup.css" />
  <link rel="stylesheet" href="../../assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
  <link rel="icon" href="<?php display_campo("Logo", 'file'); ?>" type="image/x-icon" id="logo-icon">
  <!-- Theme CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
  <!-- Skin CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
  <!-- Theme Custom CSS -->
  <link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
  <link rel="stylesheet" href="../../css/profile-theme.css" />
  <link rel="stylesheet" href="../../css/modalInfoFuncionario.css" />
  <link rel="stylesheet" href="../../css/modal-upload-arquivo.css" />
  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>
  <script src="../../Functions/onlyNumbers.js"></script>
  <script src="../../Functions/validacoes-cns.js"></script>
  <script src="../../Functions/onlyChars.js"></script>
  <script src="../../Functions/valida_nome.js"></script>
  <script src="../../Functions/mascara.js"></script>
  <script src="../../Functions/lista.js"></script>
  <script src="../../Functions/funcionario_parentesco.js"></script>
  <script src="<?php echo WWW; ?>Functions/testaCPF.js"></script>
  <script src="<?php echo WWW; ?>Functions/cargos.js"></script>
  <script src="<?php echo WWW; ?>Functions/cadastro_rapido.js"></script>
  <script src="<?php echo WWW; ?>Functions/modalControl.js" defer></script>

  <link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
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
  <!-- Css da mensagem de erro do telefone-->
  <link rel="stylesheet" href="../../css/pessoas/funcionarios/profile_funcionario.css">
  <!-- Head Libs -->
  <script src="../../assets/vendor/modernizr/modernizr.js"></script>
  <!-- Vendor -->
  <script src="../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="../../assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
  <script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <script src="../../assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
  <script src="../../assets/vendor/magnific-popup/magnific-popup.js"></script>
  <script src="../../assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>
  <script type="module" src="../../Functions/pessoas/funcionario/profile_funcionario.js" defer></script>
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
  </style>
  <!-- jquery functions -->
  <script>
    function editar_informacoes_pessoais() {
      $("#nomeForm").prop('disabled', false);
      $("#sobrenomeForm").prop('disabled', false);
      $("select[name=gender]").prop('disabled', false);
      $("#emailForm").prop('disabled', false);
      $("#telefone").prop('disabled', false);
      $("#nascimento").prop('disabled', false);
      $("#pai").prop('disabled', false);
      $("#mae").prop('disabled', false);
      $("#sangue").prop('disabled', false);
      $("#cns").prop('disabled', false);
      $("#botaoEditarIP").html('Cancelar');
      $("#botaoSalvarIP").prop('disabled', false);
      $("#botaoEditarIP").removeAttr('onclick');
      $("#botaoEditarIP").attr('onclick', "return cancelar_informacoes_pessoais()");
    }

    function cancelar_informacoes_pessoais() {
      $("#nomeForm").prop('disabled', true);
      $("#sobrenomeForm").prop('disabled', true);
      $("select[name=gender]").prop('disabled', true);
      $("#emailForm").prop('disabled', true);
      $("#telefone").prop('disabled', true);
      $("#nascimento").prop('disabled', true);
      $("#pai").prop('disabled', true);
      $("#mae").prop('disabled', true);
      $("#sangue").prop('disabled', true);
      $("#cns").prop('disabled', true);
      $("#botaoEditarIP").html('Editar');
      $("#botaoSalvarIP").prop('disabled', true);
      $("#botaoEditarIP").removeAttr('onclick');
      $("#botaoEditarIP").attr('onclick', "return editar_informacoes_pessoais()");
    }

    function editar_endereco() {
      $("#cep").prop('disabled', false);
      $("#uf").prop('disabled', false);
      $("#cidade").prop('disabled', false);
      $("#bairro").prop('disabled', false);
      $("#rua").prop('disabled', false);
      $("#complemento").prop('disabled', false);
      $("#ibge").prop('disabled', false);
      $("#numResidencial").prop('disabled', false);
      if ($('#numResidencial').is(':checked')) {
        $("#numero_residencia").prop('disabled', true);
      } else {
        $("#numero_residencia").prop('disabled', false);
      }
      $("#botaoEditarEndereco").html('Cancelar');
      $("#botaoSalvarEndereco").prop('disabled', false);
      $("#botaoEditarEndereco").removeAttr('onclick');
      $("#botaoEditarEndereco").attr('onclick', "return cancelar_endereco()");
    }

    function cancelar_endereco() {
      $("#cep").prop('disabled', true);
      $("#uf").prop('disabled', true);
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

    function editar_documentacao() {
      $("#rg").prop('disabled', false);
      $("#orgao_emissor").prop('disabled', false);
      $("#data_expedicao").prop('disabled', false);
      $("#cpf").prop('disabled', true);
      alert("O cpf não pode ser editado!");
      $("#botaoEditarDocumentacao").html('Cancelar');
      $("#botaoSalvarDocumentacao").prop('disabled', false);
      $("#botaoEditarDocumentacao").removeAttr('onclick');
      $("#botaoEditarDocumentacao").attr('onclick', "return cancelar_documentacao()");
    }

    function cancelar_documentacao() {
      $("#rg").prop('disabled', true);
      $("#orgao_emissor").prop('disabled', true);
      $("#data_expedicao").prop('disabled', true);
      $("#cpf").prop('disabled', true);
      $("#botaoEditarDocumentacao").html('Editar');
      $("#botaoSalvarDocumentacao").prop('disabled', true);
      $("#botaoEditarDocumentacao").removeAttr('onclick');
      $("#botaoEditarDocumentacao").attr('onclick', "return editar_documentacao()");
    }

    let outrosEditando = false;

    function editar_outros() {
      let pode_editar_cargo = <?php echo $pode_editar_cargo ? 'true' : 'false'; ?>;

      $("#pis").prop('disabled', false);
      $("#ctps").prop('disabled', false);
      $("#uf_ctps").prop('disabled', false);
      $("#zona_eleitoral").prop('disabled', false);
      $("#titulo_eleitor").prop('disabled', false);
      $("#secao_titulo_eleitor").prop('disabled', false);
      $("#certificado_reservista_numero").prop('disabled', false);
      $("#certificado_reservista_serie").prop('disabled', false);
      $("#situacao").prop('disabled', false);
      $("#data_admissao").prop('disabled', false);

      if (pode_editar_cargo) {
        $("#cargo").prop('disabled', false);
      }
      $("#tipo_registro").prop('disabled', false);   
      $("#numero_registro").prop('disabled', false);
      $("#uf_registro").prop('disabled', false);

      $("#botaoEditarOutros").html('Cancelar');
      $("#botaoSalvarOutros").prop('disabled', false);
      $("#botaoEditarOutros").removeAttr('onclick');
      $("#botaoEditarOutros").attr('onclick', "return cancelar_outros()");

      outrosEditando = true;
      $(".registro-numero, .registro-uf").prop('disabled', false);
      $(".btn-excluir-registro").show();
      $("#botaoAdicionarRegistroProfissional").show();
      atualizarColunaAcaoRegistroProfissional();
      carregarRegistrosProfissionais(); 
      
      return false;
    }

    function cancelar_outros() {
      $("#pis").prop('disabled', true);
      $("#ctps").prop('disabled', true);
      $("#uf_ctps").prop('disabled', true);
      $("#zona_eleitoral").prop('disabled', true);
      $("#titulo_eleitor").prop('disabled', true);
      $("#secao_titulo_eleitor").prop('disabled', true);
      $("#certificado_reservista_numero").prop('disabled', true);
      $("#certificado_reservista_serie").prop('disabled', true);
      $("#situacao").prop('disabled', true);
      $("#cargo").prop('disabled', true);
      $("#data_admissao").prop('disabled', true);
      $("#botaoEditarOutros").html('Editar');
      $("#botaoSalvarOutros").prop('disabled', true);
      $("#botaoEditarOutros").removeAttr('onclick');
      $("#botaoEditarOutros").attr('onclick', "return editar_outros()");

      outrosEditando = false;
      $(".registro-numero, .registro-uf").prop('disabled', true);
      $(".btn-excluir-registro").hide();
      $("#botaoAdicionarRegistroProfissional").hide();
      atualizarColunaAcaoRegistroProfissional();
    }

    let UFS_BRASIL = {
      AC: "Acre", AL: "Alagoas", AP: "Amapá", AM: "Amazonas", BA: "Bahia",
      CE: "Ceará", DF: "Distrito Federal", ES: "Espírito Santo", GO: "Goiás",
      MA: "Maranhão", MT: "Mato Grosso", MS: "Mato Grosso do Sul", MG: "Minas Gerais",
      PA: "Pará", PB: "Paraíba", PR: "Paraná", PE: "Pernambuco", PI: "Piauí",
      RJ: "Rio de Janeiro", RN: "Rio Grande do Norte", RS: "Rio Grande do Sul",
      RO: "Rondônia", RR: "Roraima", SC: "Santa Catarina", SP: "São Paulo",
      SE: "Sergipe", TO: "Tocantins"
    };

    function montarSelectUf(selecionada) {
      let select = $('<select class="form-control registro-uf"></select>');
      select.append($('<option></option>').val('').text('--'));
      $.each(UFS_BRASIL, function(sigla, nome) {
          let opt = $('<option></option>').val(sigla).text(sigla + " - " + nome);
          if (sigla === selecionada) {
              opt.prop('selected', true);
          }
          select.append(opt);
      });
      return select;
    }
    function exibirErroRegistroProfissional(mensagem) {
      window.alert(mensagem);
    }

    function atualizarColunaAcaoRegistroProfissional() {
      const temRegistros = $('#tabela_registroProfissional tr')
        .not('#registroProfissionalVazio')
        .length > 0;

      const exibirAcao = outrosEditando && temRegistros;
      $('#colunaAcaoRegistroProfissional').toggle(exibirAcao);
      $('.coluna-acao-registro-profissional').toggle(exibirAcao);
    }


    function listar_registroProfissional(lista) {
      if (lista.erro) {
        exibirErroRegistroProfissional(lista.erro);
        return;
      }
      const tbody = $("#tabela_registroProfissional");
      tbody.empty();
      if (!lista.length) {
        tbody.append(
          '<tr id="registroProfissionalVazio">' +
            '<td colspan="3" class="text-center">' +
              'Nenhum registro profissional cadastrado.' +
            '</td>' +
          '</tr>'
        );
        atualizarColunaAcaoRegistroProfissional();
        return;
      }
      $.each(lista, function(i, item) {
        let linha = $("<tr>")
          .attr("id", "registroProfissional" + item.id_registro);
        linha.append($("<td>").text(item.descricao));

        let inputNumero = $(
          '<input type="text" ' +
          'class="form-control registro-numero" ' +
          'maxlength="20" ' +
          'inputmode="numeric" ' +
          'pattern="[0-9]*">'
        )
        .val(item.numero_registro)
        .prop('disabled', !outrosEditando)
        .on('input', function() {
          this.value = this.value.replace(/[^0-9]/g, '');
        });

        linha.append(
          $("<td>").append(inputNumero)
        );

        let selectUf = montarSelectUf(item.uf)
          .prop('disabled', !outrosEditando);

        linha.append(
          $("<td>").append(selectUf)
        );

        let idRegistro = item.id_registro;

        let acoes = $('<td class="coluna-acao-registro-profissional">');

        acoes.append(
          $('<button type="button" class="btn btn-danger btn-excluir-registro" title="Excluir">' +
              '<i class="fas fa-trash-alt"></i>' +
            '</button>')
            .on('click', function() {
              removerRegistroProfissional(idRegistro);
            })
        );

        linha.append(acoes);

        tbody.append(linha);
      });

      atualizarColunaAcaoRegistroProfissional();
    }

    function carregarRegistrosProfissionais() {
      $.ajax({
        type: 'POST',
        url: '../../controle/control.php',
        data: {
          nomeClasse: 'IdentificadorRegistroProfissionalControle',
          metodo: 'listar',
          id_funcionario: '<?= $idFuncionario ?>'
        },
        dataType: 'json',
        success: function(response) {
          listar_registroProfissional(response);
        },
        error: function(xhr, status, error) {
          // Exibe detalhes no Console do Navegador (F12)
          console.error("Status:", xhr.status);
          console.error("Resposta do Servidor:", xhr.responseText);

          let mensagem = 'Erro ao buscar os registros profissionais!';
          if (xhr.responseJSON && xhr.responseJSON.erro) {
            mensagem = xhr.responseJSON.erro;
          } else if (xhr.responseText) {
            mensagem += '\n\nDetalhes: ' + xhr.responseText.substring(0, 200);
          }
          
          exibirErroRegistroProfissional(mensagem);
        }
      });
    }

    function removerRegistroProfissional(idRegistro) {
      if (!window.confirm('Tem certeza que deseja excluir este registro profissional?')) {
        return;
      }

      $.ajax({
        type: 'POST',
        url: '../../controle/control.php',
        data: {
          nomeClasse: 'IdentificadorRegistroProfissionalControle',
          metodo: 'remover',
          id_registro: idRegistro,
          id_funcionario: '<?= $idFuncionario ?>'
        },
        dataType: 'json',
        success: function(response) {
          if (response.erro) {
            exibirErroRegistroProfissional(response.erro);
            return;
          }
          listar_registroProfissional(response);
        },
        error: function() {
          exibirErroRegistroProfissional('Erro ao remover o registro profissional.');
        }
      });

      carregarRegistrosProfissionais();
    }

    function abrirModalRegistroProfissional() {
      $('#tipo_novoRegistro').prop('selectedIndex', 0);
      $('#numero_novoRegistro').val('');
      
      let selectUfModal = montarSelectUf('');
      selectUfModal.attr('id', 'uf_novoRegistro');
      $('#uf_novoRegistro').replaceWith(selectUfModal);
      
      $('#modalRegistroProfissional').modal('show');
    }

    function adicionar_tipo_registroProfissional() {
      let descricao = window.prompt("Cadastre um novo tipo de registro profissional:");
      if (!descricao) return;
      descricao = descricao.trim();
      if (descricao === '') return;

      $.ajax({
        type: 'POST',
        url: '../../controle/control.php',
        data: {
          nomeClasse: 'TipoRegistroProfissionalControle',
          metodo: 'incluir',
          descricao: descricao
        },
        dataType: 'json',
        success: function(response) {
          if (response && response.erro) {
            exibirErroRegistroProfissional(response.erro);
            return;
          }
          carregarTiposRegistroProfissional();
        },
        error: function(xhr) {
          let mensagem = 'Erro ao cadastrar o tipo de registro.';
          if (xhr.responseJSON && xhr.responseJSON.erro) {
            mensagem = xhr.responseJSON.erro;
          }
          exibirErroRegistroProfissional(mensagem);
        }
      });
    }

    function carregarTiposRegistroProfissional() {
      $.ajax({
        type: 'GET',
        url: '../../controle/control.php',
        data: {
          nomeClasse: 'TipoRegistroProfissionalControle',
          metodo: 'listarTodos',
          status: 1
        },
        dataType: 'json',
        success: function(lista) {
          gerarTipoRegistroProfissional(lista);
        },
        error: function() {
          exibirErroRegistroProfissional('Erro ao carregar os tipos de registro profissional.');
        }
      });
    }

    function gerarTipoRegistroProfissional(response) {
      if (!response || response.erro) {
        exibirErroRegistroProfissional(response && response.erro ? response.erro : 'Erro ao carregar os tipos de registro profissional.');
        return;
      }
      let select = $('#tipo_novoRegistro');
      select.empty();
      select.append('<option value="" selected disabled>Selecionar</option>');
      $.each(response, function(i, item) {
        select.append('<option value="' + item.id_registro_profissional_tipo + '">' + item.descricao + '</option>');
      });
    }

    function salvarNovoRegistroProfissional() {
      let idTipo = $('#tipo_novoRegistro').val();
      let numero = $('#numero_novoRegistro').val();
      let uf = $('#uf_novoRegistro').val();

      if (!idTipo || !numero || !numero.trim()) {
        exibirErroRegistroProfissional('Preencha os campos Número e Tipo de Registro.');
        return;
      }

      $.ajax({
        type: 'POST',
        url: '../../controle/control.php',
        data: {
          nomeClasse: 'IdentificadorRegistroProfissionalControle',
          metodo: 'adicionar',
          id_tipo_registro: idTipo,
          numero_registro: numero,
          uf: uf,
          id_funcionario: '<?= $idFuncionario ?>'
        },
        dataType: 'json',
        success: function(response) {
          if (response.erro) {
            exibirErroRegistroProfissional(response.erro);
            return;
          }
          listar_registroProfissional(response);
          $('#closeRegistroProfissionalModal').click();
        },
        error: function() {
          exibirErroRegistroProfissional('Erro ao cadastrar o registro profissional.');
        }
      });
    }

    function coletarEdicoesRegistroProfissional() {
      let edicoes = [];

      $('#tabela_registroProfissional tr').each(function() {
        let $linha = $(this);
        let id = $linha.attr('id');

        if (!id || id === 'registroProfissionalVazio') {
          return;
        }

        edicoes.push({
          idRegistro: id.replace('registroProfissional', ''),
          numero: $linha.find('.registro-numero').val(),
          uf: $linha.find('.registro-uf').val()
        });
      });

      return edicoes;
    }

    function salvarEdicoesRegistroProfissional() {
      let edicoes = coletarEdicoesRegistroProfissional();

      if (!edicoes.length) {
        return $.Deferred().resolve().promise();
      }

      let requisicoes = edicoes.map(function(item) {
        return $.ajax({
          type: 'POST',
          url: '../../controle/control.php',
          data: {
            nomeClasse: 'IdentificadorRegistroProfissionalControle',
            metodo: 'editar',
            id_registro: item.idRegistro,
            numero_registro: item.numero,
            uf: item.uf,
            id_funcionario: '<?= $idFuncionario ?>'
          },
          dataType: 'json'
        });
      });

      return $.when.apply($, requisicoes);
    }

    $(document).on('submit', '#formOutros', function(e) {
      if (!outrosEditando) {
        return true;
      }

      e.preventDefault();
      let formulario = this;

      salvarEdicoesRegistroProfissional()
        .done(function() {
          formulario.submit();
        })
        .fail(function(xhr) {
          let mensagem = 'Erro ao salvar as alterações dos registros profissionais.';
          if (xhr && xhr.responseJSON && xhr.responseJSON.erro) {
            mensagem = xhr.responseJSON.erro;
          }
          exibirErroRegistroProfissional(mensagem);
        });
    });

    $(function() {
      carregarRegistrosProfissionais();
    });

    function alterardate(data) {
      let date = data.split("/")
      return date[2] + "-" + date[1] + "-" + date[0];
    }
    $(function () {
      var funcionario = <?= $func ?>;
      $.each(funcionario, function (i, item) {
        //Informações pessoais
        $("#nomeForm").val(item.nome).prop('disabled', true);
        $("#sobrenomeForm").val(item.sobrenome).prop('disabled', true);
        if (item.sexo == "m") {
          $("select[name=gender]").val('m').prop('disabled', true);
          $("#reservista1").show();
          $("#reservista2").show();
        } else if (item.sexo == "f") {
          $("select[name=gender]").val('f').prop('disabled', true);
        } else {
          $("select[name=gender]").val(item.sexo).prop('disabled', true);
        }
        $("#emailForm").val(item.email || '').prop('disabled', true);
        $("#telefone").val(item.telefone).prop('disabled', true);
        $("#nascimento").val(alterardate(item.data_nascimento)).prop('disabled', true);
        $("#sangue").val(item.tipo_sanguineo).prop('disabled', true);
        $("#cns").val(item.cns || '').prop('disabled', true);
        //Endereço
        $("#cep").val(item.cep).prop('disabled', true);
        $("#uf").val(item.estado).prop('disabled', true);
        $("#cidade").val(item.cidade).prop('disabled', true);
        $("#bairro").val(item.bairro).prop('disabled', true);
        $("#rua").val(item.logradouro).prop('disabled', true);
        $("#complemento").val(item.complemento).prop('disabled', true);
        $("#ibge").val(item.ibge).prop('disabled', true);
        if (item.numero_endereco == 'N?o possui' || item.numero_endereco == null) {
          $("#numResidencial").prop('checked', true).prop('disabled', true);
          $("#numero_residencia").prop('disabled', true);
        } else {
          $("#numero_residencia").val(item.numero_endereco).prop('disabled', true);
          $("#numResidencial").prop('disabled', true);
        }
        //Documentação
        var cpf = item.cpf;
        $("#rg").val(item.registro_geral).prop('disabled', true);
        $("#orgao_emissor").val(item.orgao_emissor).prop('disabled', true);
        $("#data_expedicao").val(alterardate(item.data_expedicao)).prop('disabled', true);
        $("#cpf").val(cpf).prop('disabled', true);
        $("#data_admissao").val(alterardate(item.data_admissao)).prop('disabled', true);
        //Outros
        $("#pis").val(item.pis).prop('disabled', true);
        $("#ctps").val(item.ctps).prop('disabled', true);
        $("#uf_ctps").val(item.uf_ctps).prop('disabled', true);
        $("#zona_eleitoral").val(item.zona).prop('disabled', true);
        $("#titulo_eleitor").val(item.numero_titulo).prop('disabled', true);
        $("#secao_titulo_eleitor").val(item.secao).prop('disabled', true);
        $("#certificado_reservista_numero").val(item.certificado_reservista_numero).prop('disabled', true);
        $("#certificado_reservista_serie").val(item.certificado_reservista_serie).prop('disabled', true);
        $("#situacao").val(item.id_situacao).prop('disabled', true);
        $("#cargo").val(item.id_cargo).prop('disabled', true);
        //CARGA HORÁRIA
        $("#dias_trabalhados").text("Dias trabalhados: " + (item.dias_trabalhados || "Sem informação"));
        if (item.dias_trabalhados == "Plantão") {
          $("#dias_trabalhados").text("Dias trabalhados: " + (item.dias_trabalhados || "Sem informação") + " 12/36");
        }
        $("#dias_folga").text("Dias de folga: " + (item.folga || "Sem informação"));
        $("#total").text("Carga horária diária: " + (item.total || "Sem informação"));
        $("#carga_horaria_mensal").text("Carga horária mensal: " + (item.carga_horaria || "Sem informação"));
        if (item.escala) {
          $("#escala_input").val(item.escala);
        }
        if (item.tipo) {
          $("#tipoCargaHoraria_input").val(item.tipo);
        }
        if (item.entrada1) {
          $("#entrada1_input").val(item.entrada1);
        }
        if (item.saida1) {
          $("#saida1_input").val(item.saida1);
        }
        if (item.entrada2) {
          $("#entrada2_input").val(item.entrada2);
        }
        if (item.saida2) {
          $("#saida2_input").val(item.saida2);
        }
        var dia_trabalhado = (item.dias_trabalhados ? item.dias_trabalhados.split(",") : []);
        var dia_folga = (item.folga ? item.folga.split(",") : []);
        for (var i = 0; i < dia_trabalhado.length; i++) {
          $("#diaTrabalhado_" + dia_trabalhado[i]).prop("checked", true);
        }
        for (var j = 0; j < dia_folga.length; j++) {
          $("#diaFolga_" + dia_folga[j]).prop("checked", true);
        }
      })
    });
    //ARQUIVOS
    $(function () {
      var docfuncional = <?= $docfuncional ?>;
      $.each(docfuncional, function (i, item) {
        $("#doc-tab")
          .append($("<tr>")
            .append($("<td>").text(item.nome_docfuncional))
            .append($("<td>").text(item.data))
            .append($("<td style='display: flex; justify-content: space-evenly;'>")
              .append($("<a href='documento_download.php?id_doc=" + item.id_fundocs + "' title='Visualizar ou Baixar'><button class='btn btn-primary' title='Visualizar ou Baixar'><i class='fas fa-download'></i></button></a>"))
              .append($("<a onclick='removerFuncionarioDocs(" + item.id_fundocs + ")' href='#' title='Excluir'><button class='btn btn-danger' title='Excluir'><i class='fas fa-trash-alt'></i></button></a>"))
            )
          )
      });
    });

    function listarFunDocs(docfuncional) {
      $("#doc-tab").empty();
      $.each(docfuncional, function (i, item) {
        $("#doc-tab")
          .append($("<tr>")
            .append($("<td>").text(item.nome_docfuncional))
            .append($("<td>").text(item.data))
            .append($("<td style='display: flex; justify-content: space-evenly;'>")
              .append($("<a href='documento_download.php?id_doc=" + item.id_fundocs + "' title='Visualizar ou Baixar'><button class='btn btn-primary' title='Visualizar ou Baixar'><i class='fas fa-download'></i></button></a>"))
              .append($("<a onclick='removerFuncionarioDocs(" + item.id_fundocs + ")' href='#' title='Excluir'><button class='btn btn-danger' title='Excluir'><i class='fas fa-trash-alt'></i></button></a>"))
            )
          )
      });
    }
    $(function () {
      $('#datatable-docfuncional').DataTable({
        "order": [
          [0, "asc"]
        ]
      });
    });

    function listarDependentes(dependente) {
      $("#dep-tab").empty();
      $.each(dependente, function (i, dependente) {
        $("#dep-tab")
          .append($("<tr>")
            .append($("<td>").text([dependente.nome, dependente.sobrenome].filter(Boolean).join(" ")))
            .append($("<td>").text(dependente.cpf))
            .append($("<td>").text(dependente.parentesco))
            .append($("<td style='display: flex; justify-content: space-evenly;'>")
              .append($("<a href='profile_dependente.php?id_dependente=" + dependente.id_dependente + "' title='Editar'><button class='btn btn-primary' title='Editar'><i class='fas fa-user-edit'></i></button></a>"))
              .append($("<button class='btn btn-danger' title='Excluir' onclick='removerDependente(" + dependente.id_dependente + ")'><i class='fas fa-trash-alt'></i></button>"))
            )
          )
      });
    }

    function listarFiliacao(filiacao) {
      $("#filiacao-tab").empty();
      $.each(filiacao, function(i, item) {
        const visualizarButton = $("<button type='button' class='btn btn-info' title='Visualizar informações'><i class='fas fa-eye'></i></button>")
          .on('click', function() {
            abrirResumoFiliacao(item, 'filiacao_editar.php?id_funcionario=<?= (int)$idFuncionario ?>');
          });
        const editarButton = $("<button type='button' class='btn btn-primary' title='Editar'><i class='fas fa-user-edit'></i></button>")
          .on('click', function() { editarFiliacao(item); });
        const excluirButton = $("<button type='button' class='btn btn-danger' title='Excluir'><i class='fas fa-trash-alt'></i></button>")
          .on('click', function() { excluirFiliacao(item.id_filiacao); });
        $("#filiacao-tab")
          .append($("<tr>")
            .append($("<td>").text([item.nome, item.sobrenome].filter(Boolean).join(" ")))
            .append($("<td>").text(item.parentesco || "-"))
            .append($("<td>").text({m: "Masculino", f: "Feminino", o: "Outro", n: "Prefiro não informar"}[item.genero] || "-"))
            .append($("<td class='filiacao-acoes'>").append(visualizarButton).append(editarButton).append(excluirButton))
          );
      });
    }

    function prepararNovaFiliacao() {
      $('#filiacaoFormModalLabel').text('Adicionar Filiação');
      $('#filiacao_metodo').val('cadastrar');
      $('#filiacao_genero').val('');
      $('#filiacao_parentesco').val('');
      $('#filiacao_cpf, #id_filiado').val('');
      $('#filiacao_nome, #filiacao_sobrenome, #filiacao_email, #filiacao_telefone').val('');
    }

    function buscarPessoaFiliacao(cpf) {
      const cpfLimpo = String(cpf || '').replace(/\D/g, '');
      $('#id_filiado').val('');
      if (cpfLimpo.length !== 11) {
        return;
      }
      $.getJSON('../../controle/control.php', {
        nomeClasse: 'FiliacaoControle',
        metodo: 'buscarPessoa',
        cpf: cpf
      }).done(function(pessoa) {
        if (String($('#filiacao_cpf').val()).replace(/\D/g, '') !== cpfLimpo) {
          return;
        }
        if (pessoa.id_pessoa) {
          $('#id_filiado').val(pessoa.id_pessoa);
          $('#filiacao_nome').val(pessoa.nome || '');
          $('#filiacao_sobrenome').val(pessoa.sobrenome || '');
          $('#filiacao_genero').val(pessoa.sexo || '');
          $('#filiacao_email').val(pessoa.email || '');
          $('#filiacao_telefone').val(pessoa.telefone || '');
        } else {
          $('#id_filiado').val('');
        }
      });
    }

    function editarFiliacao(filiacao) {
      const idFiliacao = Number(filiacao.id_filiacao);
      if (!idFiliacao) {
        return;
      }

      window.location.href = 'filiacao_editar.php?id_filiacao=' + encodeURIComponent(idFiliacao) + '&id_funcionario=<?= (int)$idFuncionario ?>';
    }

    function abrirResumoFiliacao(item, urlEdicao) {
      const generos = {
        m: 'Masculino',
        f: 'Feminino',
        o: 'Outro',
        n: 'Prefiro não informar'
      };
      const formatarData = function(valor) {
        if (!valor) {
          return '';
        }
        const partes = String(valor).split('-');
        return partes.length === 3 ? partes[2] + '/' + partes[1] + '/' + partes[0] : valor;
      };
      const linhaEndereco = [item.logradouro, item.numero_endereco].filter(Boolean).join(', ');
      const localidade = [item.bairro, item.cidade, item.estado].filter(Boolean).join(' - ');
      const endereco = [
        linhaEndereco,
        item.complemento,
        localidade,
        item.cep ? 'CEP: ' + item.cep : ''
      ].filter(Boolean).join(' | ');
      const valores = {
        nome: [item.nome, item.sobrenome].filter(Boolean).join(' '),
        data_nascimento: formatarData(item.data_nascimento),
        parentesco: item.parentesco || '',
        genero: generos[item.genero] || '',
        email: item.email || '',
        telefone: item.telefone || '',
        endereco: endereco
      };

      $('#filiacaoResumoModal [data-filiacao-resumo]').each(function() {
        const campo = $(this).attr('data-filiacao-resumo');
        const valor = valores[campo] || '';
        $(this).find('[data-filiacao-resumo-valor]').text(valor);
        $(this).toggle(Boolean(valor));
      });

      $('#filiacaoResumoVerMais').attr('href', urlEdicao + '&id_filiacao=' + encodeURIComponent(item.id_filiacao));
      $('#filiacaoResumoModal').modal('show');
    }

    function excluirFiliacao(idFiliacao) {
      if (!window.confirm('Tem certeza que deseja excluir esta filiação?')) {
        return;
      }
      const form = $('<form>', { method: 'post', action: '../../controle/control.php' });
      form.append($('<input>', { type: 'hidden', name: 'nomeClasse', value: 'FiliacaoControle' }));
      form.append($('<input>', { type: 'hidden', name: 'metodo', value: 'excluir' }));
      form.append($('<input>', { type: 'hidden', name: 'id_filiacao', value: idFiliacao }));
      form.append($('<input>', { type: 'hidden', name: 'id_funcionario', value: <?= (int)$idFuncionario ?> }));
      form.append($('<input>', { type: 'hidden', name: 'csrf_token', value: $('input[name="csrf_token"]').first().val() }));
      $('body').append(form);
      form.submit();
    }
    $(function() {
      listarDependentes(<?= $dependente ?>);
      listarFiliacao(<?= $filiacao ?>);
    });
    $(function () {
      $('#datatable-dependente').DataTable({
        "order": [
          [0, "asc"]
        ]
      });
      $('#datatable-filiacao').DataTable({
        "order": [
          [0, "asc"]
        ]
      });
    });
  </script>
  <script type="text/javascript">
    function numero_residencial() {
      if ($("#numResidencial").prop('checked')) {
        $("#numero_residencia").val('');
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

    function validarCPF(strCPF, botão) {
      if (!testaCPF(strCPF)) {
        $('.cpfInvalido').show();
        document.getElementById(botão).disabled = true;
      } else {
        $('.cpfInvalido').hide();
        document.getElementById(botão).disabled = false;
      }
    }
  </script>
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
    $(function () {
      $("#header").load("../header.php");
      $(".menuu").load("../menu.php");
    });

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
  </script>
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
          <h2>Perfil</h2>
          <div class="right-wrapper pull-right">
            <ol class="breadcrumbs">
              <li>
                <a href="../home.php">
                  <i class="fa fa-home"></i>
                </a>
              </li>
              <li><span>Páginas</span></li>
              <li><span>Perfil</span></li>
            </ol>
            <a class="sidebar-right-toggle" aria-label="Alternar painel lateral"><i class="fa fa-chevron-left"></i></a>
          </div>
        </header>
        <!-- start: page -->
        <!-- Mensagem -->
        <?php sessionMsg(); ?>
        <div class="row">
          <div class="col-md-4 col-lg-3">
            <section class="panel">
              <div class="panel-body">
                <div class="thumb-info mb-md">
                  <?php
                  $id_pessoa = $_SESSION['id_pessoa'];

                  //SQL Injection abaixo
                  $stmtImagem = $pdo->prepare("SELECT pessoa.imagem, pessoa.nome FROM pessoa, funcionario  WHERE pessoa.id_pessoa=funcionario.id_pessoa and funcionario.id_funcionario=:idFuncionario");

                  $stmtImagem->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);

                  if (!$stmtImagem->execute()) {
                    $foto = WWW . "img/semfoto.png";
                  } else {
                    $pessoa = $stmtImagem->fetch(PDO::FETCH_ASSOC);
                    if (isset($_SESSION['id_pessoa']) and !empty($_SESSION['id_pessoa'])) {
                      $foto = $pessoa['imagem'];
                      if ($foto != null and $foto != "") {
                        $imagemDecodificada = base64_decode($foto, true);
                        if ($imagemDecodificada !== false) {
                          $finfo = new finfo(FILEINFO_MIME_TYPE);
                          $mimeType = $finfo->buffer($imagemDecodificada) ?: 'image/jpeg';
                          $foto = 'data:' . $mimeType . ';base64,' . $foto;
                        } else {
                          $foto = WWW . "img/semfoto.png";
                        }
                      } else {
                        $foto = WWW . "img/semfoto.png";
                      }
                    }
                  }
                  echo "<img src='$foto' style='margin-bottom: 15px;' id='imagem' class='rounded img-responsive' alt='John Doe'>";
                  ?>
                  <button class="btn btn-info btn-lg" data-toggle="modal" data-target="#myModal" aria-label="Alterar foto de perfil"><i class="fa fa-camera-retro"></i></button>

                  <div class="container">
                    <div class="modal fade" id="myModal" role="dialog">
                      <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                          <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Adicionar uma Foto</h4>
                          </div>
                          <div class="modal-body">
                            <form class="form-horizontal" method="POST" action="../../controle/control.php"
                              enctype="multipart/form-data">
                              <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                              <input type="hidden" name="metodo" value="alterarImagem">
                              <?= Csrf::inputField() ?>
                              <div class="form-group">
                                <label class="col-md-4 control-label" for="imgform">Carregue nova imagem de perfil:</label>
                                <div class="col-md-8">
                                  <input type="file" name="imgperfil" size="60" id="imgform" class="form-control">
                                </div>
                              </div>
                          </div>
                          <div class="modal-footer">
                            <!-- Pegar id funcionário de variável sanitizada -->
                            <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                            <input type="submit" id="formsubmit" value="Alterar imagem">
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
                      <ul class="simple-todo-list"></ul>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          </div>
          <div class="col-md-8 col-lg-8">
            <div class="tabs">
              <ul class="nav nav-tabs tabs-primary">
                <li class="active">
                  <a href="#overview" data-toggle="tab">Informações Pessoais</a>
                </li>
                <li>
                  <a href="#endereco" data-toggle="tab">Endereço</a>
                </li>
                <li>
                  <a href="#documentos" data-toggle="tab">Documentação</a>
                </li>
                <li>
                  <a href="#arquivo" data-toggle="tab">Arquivos</a>
                </li>
                <li>
                  <a href="#outros" data-toggle="tab">Outros</a>
                </li>
                <li>
                  <a href="#beneficio" data-toggle="tab">Remuneração</a>
                </li>
                <li>
                  <a href="#editar_cargaHoraria" data-toggle="tab">Carga Horária</a>
                </li>
                <li>
                  <a href="#filiacao" data-toggle="tab">Filiação</a>
                </li>
                <li>
                  <a href="#dependentes" data-toggle="tab">Dependentes</a>
                </li>
              </ul>
              <div class="tab-content">
                <!--Aba de Informações Pessoais-->
                <div id="overview" class="tab-pane active">
                  <form class="form-horizontal" method="post" action="../../controle/control.php"
                      id="form-informacoes-funcionario">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                    <input type="hidden" name="metodo" value="alterarInfPessoal">
                    <h4 class="mb-xlg">Informações Pessoais</h4>
                    <fieldset>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="nomeForm">Nome</label>
                        <div class="col-md-8">
                          <input type="text" class="form-control" name="nome" id="nomeForm"
                            onkeypress="return Onlychars(event)">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="sobrenomeForm">Sobrenome</label>
                        <div class="col-md-8">
                          <input type="text" class="form-control" name="sobrenome" id="sobrenomeForm"
                            onkeypress="return Onlychars(event)">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="genero">Gênero</label>
                        <div class="col-md-8">
                          <select class="form-control" name="gender" id="genero">
														<option value="" selected disabled>Selecionar</option><option value="m">Masculino</option><option value="f">Feminino</option><option value="o">Outro</option><option value="n">Prefiro não informar</option>
                          </select>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="emailForm">E-mail</label>
                        <div class="col-md-8">
                          <input type="email" class="form-control" name="email" id="emailForm" placeholder="Ex: usuario@email.com">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="telefone">Telefone</label>
                        <div class="col-md-8">
                          <input type="text" class="form-control" maxlength="14" minlength="14" name="telefone"
                            id="telefone" placeholder="Ex: (22)99999-9999" onkeypress="return Onlynumbers(event)"
                            onkeyup="mascara('(##)#####-####',this,event)">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="nascimento">Nascimento</label>
                        <div class="col-md-8">
                          <input type="date" placeholder="dd/mm/aaaa" maxlength="10" class="form-control"
                            name="nascimento" id="nascimento" min="<?= $dataNascimentoMinima ?>"
                            max="<?= $dataNascimentoMaxima ?>" required>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-3 control-label" for="cns">CNS</label>
                        <div class="col-md-8">
                          <input type="text" class="form-control" maxlength="15" name="cns" id="cns"
                            placeholder="Ex: 123456789012345" onkeypress="return Onlynumbers(event)">
                          <small class="form-text text-muted">Cadastro Nacional de Saúde</small>
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-3 control-label" for="sangue">Tipo sanguíneo</label>
                        <div class="col-md-6">
                          <select class="form-control input-lg mb-md" name="sangue" id="sangue">
                            <option selected disabled>Selecionar</option>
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
                      <!-- Pegar id funcionário de variável sanitizada -->
                      <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                      <button type="button" class="btn btn-primary" id="botaoEditarIP"
                        onclick="return editar_informacoes_pessoais()">Editar</button>
                      <input type="submit" class="btn btn-primary" disabled="true" value="Salvar" id="botaoSalvarIP">
                    </fieldset>
                  </form><br>

                  <!-- MODAL QUE SERÁ UTILIZADO CASO A DATA DE NASCIMENTO SEJA ANTERIOR A DATA DE EXPEDIÇÃO -->
                  <div id="customModal" class="custom-modal-overlay">
                    <div class="custom-modal-container">
                      <div class="custom-modal-header">
                        <h3 class="custom-modal-title">Informe a Data</h3>
                        <button class="custom-modal-close">&times;</button>
                      </div>
                      <div class="custom-modal-body">
                        <div class="custom-form-group">
                          <label for="customDataInput" class="custom-form-label">Data de expedição:</label>
                          <input type="date" class="custom-form-input" id="customDataInput" placeholder="dd/mm/aaaa"
                            maxlength="10">
                          <div class="custom-text-error" id="customErrorData">Data inválida! Ela deve ser posterior a
                            data de nascimento</div>
                        </div>
                      </div>
                      <div class="custom-modal-footer">
                        <button class="custom-btn custom-btn-primary" id="customBtnConfirmar">Confirmar</button>
                      </div>
                    </div>
                  </div>

                  <div class="panel-footer">
                    <div class="row">
                      <div class="col-md-9 col-md-offset-3">
                        <?php
                        $funcData = json_decode($func, true)[0];
                        $statusAtual = $funcData['id_situacao'];

                        if ($statusAtual == 2) {
                          echo '<button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalReativar">Reativar</button>';
                        } else {
                          echo '<button type="button" class="btn btn-danger" data-toggle="modal" data-target="#exclusao">Inativar</button>';
                        }
                        ?>
                      </div>
                    </div>
                  </div>
                  <div class="modal fade" id="exclusao" role="dialog">
                    <div class="modal-dialog">
                      <!-- Modal content-->
                      <div class="modal-content">
                        <div class="modal-header">
                          <button type="button" class="close" data-dismiss="modal">×</button>
                          <h3>Inativar um Funcionário</h3>
                        </div>
                        <div class="modal-body">
                          <p> Tem certeza que deseja inativar esse funcionário? Essa ação não poderá ser desfeita e todas as informações referentes a esse funcionário serão perdidas!</p>
                          <!-- Pegar id funcionário de variável sanitizada -->
                          <form action="../../controle/control.php" method="POST">
                            <input type="hidden" name="metodo" value="excluir">
                            <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                            <input type="hidden" name="id_funcionario" value="<?= htmlspecialchars($idFuncionario) ?>">
                            <?= Csrf::inputField() ?>
                            <input type="submit" class="btn btn-success" value="Confirmar">
                            <button button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="modal fade" id="modalReativar" role="dialog">
                    <div class="modal-dialog">
                      <div class="modal-content">
                        <div class="modal-header">
                          <button type="button" class="close" data-dismiss="modal">&times;</button>
                          <h3>Reativar Funcionário</h3>
                        </div>
                        <div class="modal-body">
                          <p>Tem certeza que deseja reativar este funcionário?</p>
                          <form action="../../controle/control.php" method="POST">
                            <input type="hidden" name="metodo" value="reativar">
                            <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                            <input type="hidden" name="id_funcionario" value="<?= htmlspecialchars($idFuncionario) ?>">

                            <?= Csrf::inputField() ?>

                            <input type="submit" class="btn btn-success" value="Confirmar Reativação">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <!-- Aba de remuneração do funcionário -->
                <div id="beneficio" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Remuneração</h2>
                    </header>
                    <div class="panel-body">
                      <h5 class="mb-xlg">Remuneração: R$ <b class="total"></b></h5>
                      <table class="table table-bordered table-striped mb-none" id="datatable-default">
                        <thead>
                          <tr>
                            <th>Remuneração</th>
                            <th>Data Início</th>
                            <th>Data Fim</th>
                            <th>Valor</th>
                            <th>Ação</th>
                          </tr>
                        </thead>
                        <tbody id="tabela_remuneracao"></tbody>
                      </table>
                      <button id="excluir" type="button" class="btn btn-success"
                        onclick="abrirModalRemuneracao(false)">Adicionar</button>
                    </div><br>
                    <div class="modal fade" id="adicionar" role="dialog">
                      <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                          <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal"
                              id="closeRemuneracaoModal">×</button>
                            <h3 id="remuneracaoModalTitle">Adicionar Remuneração</h3>
                          </div>
                          <div class="modal-body">
                            <fieldset id="formRemuneracao">
                              <div class="form-group">
                                <label class="col-md-3 control-label" for="tipo_remuneracao">Tipo</label>
                                <div class="col-md-6" style="display: flex;">
                                  <select class="form-control input-lg mb-md" name="id_tipo" id="tipo_remuneracao"
                                    required>
                                    <option selected disabled>Selecionar</option>
                                    <?php
                                    $tipos = ($pdo->query("SELECT idfuncionario_remuneracao_tipo as id, descricao FROM funcionario_remuneracao_tipo;"))->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($tipos as $key => $tipo) {
                                      echo "<option value='" . $tipo["id"] . "'>" . $tipo["descricao"] . "</option>";
                                    }
                                    ?>
                                  </select>
                                  <a onclick="adicionarTipoRemuneracao()" style="margin: 0 20px;" id="btn_adicionar_tipo_remuneracao" aria-label="Adicionar tipo de remuneração"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                                </div>
                              </div>
                              <div class="form-group">
                                <label class="col-md-3 control-label" for="valor_remuneracao">Valor</label>
                                <div class="col-md-8">
                                  <input type="number" class="form-control" name="valor" id="valor_remuneracao"
                                    onkeypress="return Onlynumbers(event)" required min="0">
                                </div>
                              </div>
                              <div class="form-group">
                                <label class="col-md-3 control-label" for="inicio_remuneracao">Data Inicio</label>
                                <div class="col-md-8">
                                  <input type="date" name="inicio" id="inicio_remuneracao" class="form-control"
                                    required>
                                </div>
                              </div>
                              <div class="form-group">
                                <label class="col-md-3 control-label" for="fim_remuneracao">Data Fim</label>
                                <div class="col-md-8">
                                  <input type="date" name="fim" id="fim_remuneracao" class="form-control" required>
                                  <p id="erro_periodo_remuneracao"
                                    style="display: none; color: #b30000; margin-top: 5px;">A data fim deve ser
                                    posterior ou igual à data início.</p>
                                </div>
                              </div>
                              <!-- Pegar id funcionário de variável sanitizada -->
                              <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                              <input type="hidden" name="action" value="remuneracao_adicionar">
                              <input type="hidden" name="id_remuneracao" value="">
                              <input type="hidden" name="id_funcionario_remuneracao" value="">
                              <button class="btn btn-primary" id="botaoSalvarRemuneracao"
                                onclick="adicionarRemuneracao('formRemuneracao', console.log)">Salvar</button>
                            </fieldset>
                          </div>
                        </div>
                      </div>
                  </section>
                </div>
                <!--Outros-->
                <script>
                  function formatPIS(input) {
                    let value = input.value.replace(/\D/g, '');
                    if (value.length > 11) value = value.substring(0, 11);
                    input.value = value.replace(/(\d{3})(\d{5})(\d{2})(\d{1})/, '$1.$2.$3-$4');
                  }

                  function formatCTPS(input) {
                    let value = input.value.replace(/\D/g, '');
                    if (value.length > 11) value = value.substring(0, 11);
                    input.value = value.replace(/(\d{7})(\d{4})/, '$1/$2');
                  }
                </script>
                <div id="outros" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Outros</h2>
                    </header>
                    <div class="panel-body">
                      <form class="form-horizontal" method="POST" action="../../controle/control.php" id="formOutros">
                        <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                        <input type="hidden" name="metodo" value="alterarOutros">
                        <?= Csrf::inputField() ?>
                        <div class="form-group">
                          <label for="pis" class="col-md-3 control-label">PIS (Número de Identificação do
                            Trabalhador)</label>
                          <div class="col-md-6">
                            <input type="text" id="pis" name="pis" class="form-control" maxlength="14"
                              placeholder="123.45678.91-0" oninput="formatPIS(this)"
                              value="<?= htmlspecialchars($oldInput['pis'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 123.45678.91-0</small>
                          </div>
                        </div>

                        <div class="form-group">
                          <label for="ctps" class="col-md-3 control-label">CTPS (Carteira de Trabalho e Previdência
                            Social)</label>
                          <div class="col-md-6">
                            <input type="text" id="ctps" name="ctps" class="form-control" maxlength="12"
                              placeholder="1234567/8910" oninput="formatCTPS(this)"
                              value="<?= htmlspecialchars($oldInput['ctps'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 1234567/8910</small>
                          </div>
                        </div>

                        <!-- Campo Estado CTPS -->
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="uf_ctps">Estado CTPS</label>
                          <div class="col-md-6">
                            <input type="text" name="uf_ctps" size="60" class="form-control" id="uf_ctps"
                              value="<?= htmlspecialchars($oldInput['uf_ctps'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                          </div>
                        </div>

                        <!-- Campo Título de Eleitor -->
                        <div class="form-group">
                          <label for="titulo_eleitor" class="col-md-3 control-label">Título de Eleitor</label>
                          <div class="col-md-6">
                            <input type="text" name="titulo_eleitor" id="titulo_eleitor" class="form-control"
                              pattern="\d{12}" maxlength="12" placeholder="123456789012"
                              oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                              value="<?= htmlspecialchars($oldInput['titulo_eleitor'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 123456789012</small>
                          </div>
                        </div>

                        <!-- Campo Zona Eleitoral -->
                        <div class="form-group">
                          <label for="zona_eleitoral" class="col-md-3 control-label">Zona Eleitoral</label>
                          <div class="col-md-6">
                            <input type="text" name="zona_eleitoral" id="zona_eleitoral" class="form-control"
                              pattern="\d{3}" maxlength="3" placeholder="123"
                              oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                              value="<?= htmlspecialchars($oldInput['zona_eleitoral'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 123</small>
                          </div>
                        </div>

                        <!-- Campo Seção Eleitoral -->
                        <div class="form-group">
                          <label for="secao_titulo_eleitor" class="col-md-3 control-label">Seção do Título de
                            Eleitor</label>
                          <div class="col-md-6">
                            <input type="text" name="secao_titulo_eleitor" id="secao_titulo_eleitor"
                              class="form-control" pattern="\d{4}" maxlength="4" placeholder="1234"
                              oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                              value="<?= htmlspecialchars($oldInput['secao_titulo_eleitor'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 1234</small>
                          </div>
                        </div>

                        <div class="form-group" id="reservista1" style="display: none">
                          <label class="col-md-3 control-label">Número do certificado reservista</label>
                          <div class="col-md-6">
                            <input type="text" id="certificado_reservista_numero" name="certificado_reservista_numero"
                              class="form-control num_reservista" maxlength="9" pattern="\d*" inputmode="numeric"
                              placeholder="123456789" oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                              value="<?= htmlspecialchars($oldInput['certificado_reservista_numero'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 123456789</small>
                          </div>
                        </div>

                        <div class="form-group" id="reservista2" style="display: none">
                          <label class="col-md-3 control-label">Série do certificado reservista</label>
                          <div class="col-md-6">
                            <input type="text" id="certificado_reservista_serie" name="certificado_reservista_serie"
                              class="form-control serie_reservista" maxlength="3" pattern="\d*" inputmode="numeric"
                              placeholder="001" oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                              value="<?= htmlspecialchars($oldInput['certificado_reservista_serie'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small>Formato: 001</small>
                          </div>
                        </div>

                        <div class="form-group">
                          <label class="col-md-3 control-label" for="data_admissao">Data de Admissão<sup class="obrig">*</sup></label>
                          <div class="col-md-6">
                            <input type="date" placeholder="dd/mm/aaaa" maxlength="10"
                              class="form-control<?= isset($fieldErrors['data_admissao']) ? ' is-invalid' : '' ?>"
                              name="data_admissao" id="data_admissao" max="<?= date('Y-m-d') ?>" required
                              value="<?= htmlspecialchars($oldInput['data_admissao'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (!empty($fieldErrors['data_admissao'])): ?>
                              <div class="invalid-feedback">
                                <?= htmlspecialchars($fieldErrors['data_admissao'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                          </div>

                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" style='text-align: right; margin-top: 10px;'
                            for="situacao">Situação<sup class="obrig">*</sup></label>
                          <div class="col-md-6">
                            <select
                              class="form-control input-lg mb-md<?= !empty($fieldErrors['situacao']) ? ' is-invalid' : '' ?>"
                              name="situacao" id="situacao" required>
                              <option value="" selected disabled>Selecionar</option>
                              <?php
                              foreach ($situacao as $row) {
                                $selected = isset($oldInput['situacao']) && ((string) $row[0] === (string) $oldInput['situacao']) ? ' selected' : '';
                                echo "<option value=\"{$row[0]}\"{$selected}>" . htmlspecialchars($row[1]) . "</option>";
                              }
                              ?>
                            </select>
                            <?php if (!empty($fieldErrors['situacao'])): ?>
                              <div class="invalid-feedback d-block">
                                <?= htmlspecialchars($fieldErrors['situacao'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                          </div>
                          <a href="#" role="button" onclick="adicionar_situacao(); return false;" title="Cadastrar situação" aria-label="Adicionar situação"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" style='text-align: right;  margin-top: 10px;' for="cargo">Cargo<sup class="obrig">*</sup></label>
                          <div class="col-md-6">
                            <select
                              class="form-control input-lg mb-md<?= !empty($fieldErrors['cargo']) ? ' is-invalid' : '' ?>"
                              name="cargo" id="cargo" required>
                              <option value="" selected disabled>Selecionar</option>
                              <?php
                              foreach ($cargo as $row) {
                                // esconde a opção "Administrador" se o usuário logado não for adm
                                if (strtolower($row[1]) == 'administrador' && $adm_configurado != 1) {
                                  continue;
                                }
                                $selectedCargo = isset($oldInput['cargo']) && ((string) $row[0] === (string) $oldInput['cargo']) ? ' selected' : '';
                                echo "<option value=\"{$row[0]}\"{$selectedCargo}>" . htmlspecialchars($row[1]) . "</option>";
                              }
                              ?>
                            </select>
                            <?php if (!empty($fieldErrors['cargo'])): ?>
                              <div class="invalid-feedback d-block">
                                <?= htmlspecialchars($fieldErrors['cargo'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                          </div>
                          <a href="#" role="button" onclick="adicionar_cargo(); return false;" title="Cadastrar cargo" aria-label="Adicionar cargo"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                        </div>

                        <h4>Registro Profissional</h4>
                        <table class="table table-bordered table-striped mb-lg" id="datatable-registroProfissional">
                          <thead>
                            <tr>
                              <th>Tipo</th>
                              <th>Número</th>
                              <th>UF</th>
                              <th id="colunaAcaoRegistroProfissional">Ação</th>
                            </tr>
                          </thead>
                          <tbody id="tabela_registroProfissional"></tbody>
                        </table>
                        <button type="button" class="btn btn-success" id="botaoAdicionarRegistroProfissional" style="display: none;" onclick="abrirModalRegistroProfissional()">Adicionar novo registro</button>

                        <div class="modal fade" id="modalRegistroProfissional" tabindex="-1" role="dialog" aria-labelledby="modalRegistroProfissionalLabel" aria-hidden="true">
                          <div class="modal-dialog" role="document">
                            <div class="modal-content">
                              <div class="modal-header" style="display: block ruby;">
                                <h5 class="modal-title" id="modalRegistroProfissionalLabel">Adicionar novo registro</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="closeRegistroProfissionalModal">
                                  <span aria-hidden="true">&times;</span>
                                </button>
                              </div>
                              <div class="modal-body" style="padding: 15px 25px;">
                                <div class="form-group">
                                  <label for="tipo_novoRegistro" class="col-form-label">Tipo de Registro<sup class="obrig">*</sup></label>
                                  <div style="display: block ruby;">
                                    <select name="id_tipo_registro" id="tipo_novoRegistro" class="form-control" style="width: 300px;">
                                      <option value="" selected disabled>Selecionar</option>
                                      <?php foreach ($registroProfissionalTipos as $tipoRegistro): ?>
                                        <option value="<?= htmlspecialchars($tipoRegistro['id_registro_profissional_tipo'] ?? '') ?>"><?= htmlspecialchars($tipoRegistro['descricao'] ?? '') ?></option>
                                      <?php endforeach; ?>
                                    </select>
                                    <a onclick="adicionar_tipo_registroProfissional()"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw; margin-left: 10px;"></i></a>
                                  </div>
                                </div>
                                <div class="form-group">
                                  <label for="numero_novoRegistro" class="col-form-label">Número<sup class="obrig">*</sup></label>
                                  <input type="text" class="form-control" id="numero_novoRegistro" maxlength="20" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                </div>
                                <div class="form-group">
                                  <label for="uf_novoRegistro" class="col-form-label">UF</label>
                                  <select class="form-control" id="uf_novoRegistro"></select>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                <button type="button" class="btn btn-primary" onclick="salvarNovoRegistroProfissional()">Salvar</button>
                              </div>
                            </div>
                          </div>
                        </div>

                        <!-- Pegar id funcionário de variável sanitizada -->
                        <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                        <button type="button" class="btn btn-primary" id="botaoEditarOutros"
                          onclick="return editar_outros()">Editar</button>
                        <input type="submit" class="btn btn-primary" value="Salvar" id="botaoSalvarOutros"
                          disabled="true">
                      </form>

                      <h4>Informações Adicionais</h4>
                      <table class="table table-bordered table-striped mb-none" id="datatable-addInfo">
                        <thead>
                          <tr>
                            <th>Descrição</th>
                            <th>Dados</th>
                            <th>Ação</th>
                          </tr>
                        </thead>
                        <tbody id="addInfo-tab">
                          <?php
                          try {
                            $stmtInfoAdd = $pdo->prepare("SELECT * FROM funcionario_outrasinfo WHERE funcionario_id_funcionario =:idFuncionario");
                            $stmtInfoAdd->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);
                            $stmtInfoAdd->execute();
                            $infoAdd = $stmtInfoAdd->fetchAll(PDO::FETCH_ASSOC);

                            $tam = count($infoAdd);
                            for ($i = 0; $i < $tam; $i++) {
                              $dado = htmlspecialchars($infoAdd[$i]['dado']);
                              $descricaoId = htmlspecialchars($infoAdd[$i]['funcionario_listainfo_idfuncionario_listainfo']);
                              $idInfoAdicional = $infoAdd[$i]['idfunncionario_outrasinfo'];

                              $stmtDescricao = $pdo->prepare("SELECT descricao FROM funcionario_listainfo WHERE idfuncionario_listainfo =:descricaoId");

                              $stmtDescricao->bindValue(':descricaoId', $descricaoId, PDO::PARAM_INT);
                              $stmtDescricao->execute();
                              $descricao = $stmtDescricao->fetchAll(PDO::FETCH_ASSOC);

                              $nome_desc = htmlspecialchars($descricao[0]['descricao']);
                              echo
                                "
                                  <tr id='informacao$idInfoAdicional'>
                                    <td>$nome_desc</td>
                                    <td>$dado</td>
                                    <td style='display: flex; justify-content: space-evenly;'>
                                      <button onclick='removerDescricao($idInfoAdicional)' title='Excluir' class='btn btn-danger'><i class='fas fa-trash-alt'></i></button>
                                    </td>
                                  </tr>
                                ";
                            }
                          } catch (PDOException $e) {
                            echo json_encode(['erro' => $e->getMessage()]);
                            exit($e->getCode());
                          }
                          ?>
                        </tbody>
                      </table><br>
                      <!-- Button trigger modal -->
                      <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addInfoModal">
                        Adicionar Informação
                      </button>
                      <div class="modal fade" id="addInfoModal" tabindex="-1" role="dialog"
                        aria-labelledby="addInfoModal" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                          <div class="modal-content">
                            <div class="modal-header" style="display: block ruby;">
                              <h5 class="modal-title" id="addInfoModalLabel">Adicionar informação adicional</h5>
                              <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                                id="close_addInfoModal">
                                <span aria-hidden="true">&times;</span>
                              </button>
                            </div>
                            <div class="modal-body">
                              <form id="formInfoAdicional">
                                <div class="form-group">
                                  <label for="descricao_addInfo" class="col-form-label">Descrição</label>
                                  <div style="display: block ruby;">
                                    <select name="id_descricao" id="descricao_addInfo" class="form-control"
                                      style="width: 300px;" required>
                                      <option selected disabled>Selecionar</option>
                                      <?php
                                      $descricao = $pdo->query("SELECT * FROM funcionario_listainfo;")->fetchAll(PDO::FETCH_ASSOC);
                                      foreach ($descricao as $key => $value) {
                                        echo ("<option id='desc' value=" . $value["idfuncionario_listainfo"] . ">" . htmlspecialchars($value["descricao"]) . "</option>");
                                      }
                                      ?>
                                    </select>
                                    <a onclick="adicionar_addInfoDescricao()" aria-label="Adicionar descrição"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw; margin-left: 10px;"></i></a>
                                  </div>
                                </div>
                                <div class="form-group">
                                  <label for="dados_addInfo" class="col-form-label">Dados</label>
                                  <textarea class="form-control" id="dados_addInfo"
                                    style="padding: 6px 12px; height: 120px;" name="dados" maxlength="255"
                                    required></textarea>
                                </div>
                                <input type="text" name="action" value="adicionar" hidden>
                                <!-- Pegar id funcionário de variável sanitizada -->
                                <input type="text" name="id_funcionario" value="<?= $idFuncionario ?>" hidden>
                              </form>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                              <button type="button" class="btn btn-primary" onclick="adicionarAddInfo()">Enviar</button>
                              <script>
                                $(function () {
                                  $('#datatable-addInfo').DataTable({
                                    "order": [
                                      [0, "asc"]
                                    ]
                                  });
                                  //Pegar id funcionário de variável sanitizada
                                  post("informacao_adicional.php", "action='listar'&id_funcionario=<?= $idFuncionario ?>")
                                });

                                function adicionar_addInfoDescricao() {
                                  url = 'informacao_adicional.php';
                                  var situacao = window.prompt("Cadastrar nova descrição:");
                                  if (!situacao) {
                                    return
                                  }
                                  situacao = situacao.trim();
                                  if (situacao == '') {
                                    return
                                  }
                                  post(url, "action=adicionar_descricao&descricao=" + situacao, listarInfoDescricao);
                                }

                                function listarInfoDescricao(lista) {
                                  if (lista["aviso"] || lista["errorInfo"]) {
                                    return false;
                                  }
                                  $('#descricao_addInfo').empty();
                                  $('#descricao_addInfo').append('<option selected disabled>Selecionar</option>');
                                  $.each(lista, function (i, item) {
                                    $('#descricao_addInfo').append('<option value="' + item.idfuncionario_listainfo + '">' + item.descricao + '</option>');
                                  });
                                }

                                function adicionarAddInfo() {
                                  if (submitForm("formInfoAdicional", listarInfoAdicional)) {
                                    $("#close_addInfoModal").click();
                                  }
                                }

                                function removerDescricao(id_descricao) {
                                  let url = "informacao_adicional.php";
                                  let data = "action=remover&id_descricao=" + id_descricao;
                                  post(url, data, listarInfoAdicional);
                                  $("#" + 'informacao' + id_descricao + "").remove();
                                }

                                //Refazer lógica abaixo
                                function listarInfoAdicional(lista) {
                                  //Pegar id funcionário de variável sanitizada
                                  $.ajax({
                                    type: "GET",
                                    url: `../../controle/control.php?nomeClasse=${encodeURIComponent('InformacaoAdicionalControle')}&metodo=${encodeURIComponent('getTodasInformacoesAdicionaisPorIdFuncionario')}&id_funcionario=<?= $idFuncionario ?>`,
                                    dataType: 'json',
                                    success: function (resp) {
                                      let tabela = $("#addInfo-tab");

                                      // Limpa a tabela antes de adicionar os novos dados (se necessário)
                                      tabela.empty();

                                      // Verifica se há dados antes de tentar adicioná-los
                                      if (resp.length > 0) {
                                        resp.forEach(info => {
                                          let idInfoAdicional = info.id;
                                          let nome_desc = info.descricao;
                                          let dado = info.dados;

                                          let linha = `
                                              <tr id="informacao${idInfoAdicional}">
                                                <td>${nome_desc}</td>
                                                <td>${dado}</td>
                                                <td style='display: flex; justify-content: space-evenly;'>
                                                  <button onclick='removerDescricao(${idInfoAdicional})' title='Excluir' class='btn btn-danger'>
                                                    <i class='fas fa-trash-alt'></i>
                                                  </button>
                                                </td>
                                              </tr>
                                            `;

                                          tabela.append(linha);
                                        });
                                      } else {
                                        tabela.append("<tr><td colspan='3' class='text-center'>Nenhuma informação adicional encontrada.</td></tr>");
                                      }
                                    },
                                    error: function (xhr, status, error) {
                                      console.error("Erro ao buscar informações adicionais:", error);
                                    }
                                  });
                                }
                              </script>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </section>
                </div>
                <!-- Aba de carga horária do funcionário -->
                <div id="editar_cargaHoraria" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Carga Horária</h2>
                    </header>
                    <div class="panel-body">
                      <form class="form-horizontal" method="post" action="../../controle/control.php"
                        id="formAlterarCargaHoraria">
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="escala_input">Escala</label>
                          <div class="col-md-6">
                            <select class="form-control input-lg mb-md" name="escala" id="escala_input">
                              <option id="escala_default" selected disabled value="">Selecionar</option>
                              <?php
                              $pdo = Conexao::connect();
                              $escala = $pdo->query("SELECT * FROM escala_quadro_horario;")->fetchAll(PDO::FETCH_ASSOC);
                              foreach ($escala as $key => $value) {
                                echo ("<option id='escala_" . $value["id_escala"] . "' value=" . $value["id_escala"] . ">" . htmlspecialchars($value["descricao"]) . "</option>");
                              }
                              ?>
                            </select>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="tipoCargaHoraria_input">Tipo</label>
                          <div class="col-md-6">
                            <select class="form-control input-lg mb-md" name="tipoCargaHoraria"
                              id="tipoCargaHoraria_input">
                              <option selected disabled value="">Selecionar</option>
                              <?php
                              $pdo = Conexao::connect();
                              $tipoCarga = $pdo->query("SELECT * FROM tipo_quadro_horario;")->fetchAll(PDO::FETCH_ASSOC);
                              foreach ($tipoCarga as $key => $value) {
                                echo ("<option id='tipo_" . $value["id_tipo"] . "' value=" . $value["id_tipo"] . ">" . htmlspecialchars($value["descricao"]) . "</option>");
                              }
                              ;
                              ?>
                            </select>
                            <script>
                              $(document).ready(function() {
                                $("#tipoCargaHoraria_input").on('change', function() {
                                  let selectValor = $(this).val();
                                  if (selectValor == 1) {
                                    //marcar dias trabalhados de segunda a sexta e dias de folga sábado e domingo
                                    $("#diaTrabalhado").hide();
                                    $("#diaFolga").hide();
                                    $("#diaTrabalhado_Seg").prop("checked", true);
                                    $("#diaTrabalhado_Ter").prop("checked", true);
                                    $("#diaTrabalhado_Qua").prop("checked", true);
                                    $("#diaTrabalhado_Qui").prop("checked", true);
                                    $("#diaTrabalhado_Sex").prop("checked", true);
                                    $("#diaFolga_Sab").prop("checked", true);
                                    $("#diaFolga_Dom").prop("checked", true);
                                  } else if (selectValor == 2) {
                                    $("#diaTrabalhado_Seg").prop("checked", false);
                                    $("#diaTrabalhado_Ter").prop("checked", false);
                                    $("#diaTrabalhado_Qua").prop("checked", false);
                                    $("#diaTrabalhado_Qui").prop("checked", false);
                                    $("#diaTrabalhado_Sex").prop("checked", false);
                                    $("#diaFolga_Sab").prop("checked", false);
                                    $("#diaFolga_Dom").prop("checked", false);
                                    $("#diaTrabalhado").show();
                                    $("#diaFolga").show();
                                  }
                                });
                              });
                            </script>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="entrada1_input">Primeira entrada</label>
                          <div class="col-md-3">
                            <input type="time" placeholder="07:25" class="form-control" name="entrada1"
                              id="entrada1_input">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="saida1_input">Primeira saída</label>
                          <div class="col-md-3">
                            <input type="time" placeholder="07:25" class="form-control" name="saida1" id="saida1_input">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="entrada2_input">Segunda entrada</label>
                          <div class="col-md-3">
                            <input type="time" placeholder="07:25" class="form-control" name="entrada2"
                              id="entrada2_input">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="saida2_input">Segunda saída</label>
                          <div class="col-md-3">
                            <input type="time" placeholder="07:25" class="form-control" name="saida2" id="saida2_input">
                          </div>
                        </div>
                        <div id="diaTrabalhado">
                          <div class="text-center">
                            <h3 class="col-md-12">Dias Trabalhados</h3>
                            <div class="btn-group">
                              <label class="btn btn-primary ">
                                <input type="checkbox" id="diaTrabalhado_Seg" name="trabSeg" value="Seg">Seg
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Ter" name="trabTer" value="Ter"> Ter
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Qua" name="trabQua" value="Qua"> Qua
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Qui" name="trabQui" value="Qui"> Qui
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Sex" name="trabSex" value="Sex"> Sex
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Sab" name="trabSab" value="Sab"> Sab
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Dom" name="trabDom" value="Dom"> Dom
                                <span class="fa fa-check"></span>
                              </label>
                              <label class="btn btn-primary">
                                <input type="checkbox" id="diaTrabalhado_Plantão" name="plantao" value="Plantão">
                                Plantão 12/36
                                <span class="fa fa-check"></span>
                              </label>
                            </div>
                          </div>
                        </div>
                        <div class="text-center" id="diaFolga">
                          <h3 class="col-md-12">Dias de Folga</h3>
                          <div class="btn-group ">
                            <label class="btn btn-primary ">
                              <input type="checkbox" id="diaFolga_Seg" name="folgaSeg" value="Seg">Seg
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Ter" name="folgaTer" value="Ter"> Ter
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Qua" name="folgaQua" value="Qua"> Qua
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Qui" name="folgaQui" value="Qui"> Qui
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Sex" name="folgaSex" value="Sex"> Sex
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Sab" name="folgaSab" value="Sab"> Sab
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaFolga_Dom" name="folgaDom" value="Dom"> Dom
                              <span class="fa fa-check"></span>
                            </label>
                            <label class="btn btn-primary">
                              <input type="checkbox" id="diaTrabalhado" name="folgaAlternado" value="Alternado">
                              Alternado
                              <span class="fa fa-check"></span>
                            </label>
                          </div>
                        </div>
                        <div class="">
                          <h3 class="text-center col-md-12">Carga Horária</h3>
                          <ul class="nav nav-children" id="info">
                            <li id="total"> Carga horária diária:</br></li>
                            <li id="carga_horaria_mensal">Carga horária mensal:</li>
                          </ul>
                        </div>
                        <hr class="dotted short">
                        <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                        <input type="hidden" name="metodo" value="alterarCargaHoraria">
                        <?= Csrf::inputField() ?>
                        <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                        <div class="form-group center">
                          <button type="button" class="btn btn-primary" id="botaoEditar_editar_cargaHoraria"
                            onclick="switchForm('editar_cargaHoraria')">Editar</button>
                          <input id="enviarCarga" type="submit" class="btn btn-primary" value="Alterar carga">
                          <input type="reset" class="btn btn-default">
                        </div>
                      </form>
                    </div>
                  </section>
                </div>
                <!-- Aba de documentos do funcionário -->
                <div id="documentos" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Documentos</h2>
                    </header>
                    <div class="panel-body">
                      <!--Documentação-->
                      <hr class="dotted short">
                      <form class="form-horizontal" method="post" action="../../controle/control.php"
                        id="formAlterarDocumentacao">
                        <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                        <input type="hidden" name="metodo" value="alterarDocumentacao">
                        <?= Csrf::inputField() ?>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="rg">Número do RG</label>
                          <div class="col-md-6">
                            <input type="text" class="form-control" name="rg" id="rg"
                              onkeypress="return Onlynumbers(event)" placeholder="Ex: 22.222.222-2"
                              onkeyup="mascara('##.###.###-#',this,event)" required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="orgao_emissor">Órgão Emissor</label>
                          <div class="col-md-6">
                            <input type="text" class="form-control" name="orgao_emissor" id="orgao_emissor"
                              onkeypress="return Onlychars(event)" required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="data_expedicao">Data de expedição</label>
                          <div class="col-md-6">
                            <input type="date" class="form-control" maxlength="10" placeholder="dd/mm/aaaa"
                              name="data_expedicao" id="data_expedicao" max=<?php echo date('Y-m-d'); ?> required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="cpf">Número do CPF</label>
                          <div class="col-md-6">
                            <input type="text" class="form-control" id="cpf" name="cpf" placeholder="Ex: 222.222.222-22"
                              maxlength="14" onblur="validarCPF(this.value, 'enviarEditar')"
                              onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##',this,event)"
                              required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="profileCompany"></label>
                          <div class="col-md-6">
                            <p class="cpfInvalido" style="display: none; color: #b30000">CPF INVÁLIDO!</p>
                          </div>
                        </div>
                        <input type="hidden" id="id_funcionario" name="id_funcionario" value=<?= $idFuncionario ?>>
                        <button type="button" class="btn btn-primary" id="botaoEditarDocumentacao"
                          onclick="return editar_documentacao()">Editar</button>
                        <input id="botaoSalvarDocumentacao" type="submit" class="btn btn-primary" disabled="true"
                          value="Salvar">
                      </form>
                    </div>
                  </section>
                </div>
                <!-- Modal de Validação Carga Horária -->
                <div class="modal fade" id="modalValidacaoCargaHoraria" role="dialog">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"><i class="fas fa-exclamation-circle" style="color: #d9534f;"></i>
                          Validação de Carga Horária</h4>
                      </div>
                      <div class="modal-body">
                        <p id="modalMensagem"></p>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Entendi</button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Modal de Sucesso Carga Horária -->
                <div class="modal fade" id="modalSucessoCargaHoraria" role="dialog">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"><i class="fas fa-check-circle" style="color: #5cb85c;"></i> Sucesso</h4>
                      </div>
                      <div class="modal-body">
                        <p>Carga horária atualizada com sucesso!</p>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal"
                          onclick="location.reload()">Fechar</button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Aba de arquivos -->
                <div id="arquivo" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Arquivos</h2>
                    </header>
                    <div class="panel-body">
                      <table class="table table-bordered table-striped mb-none" id="datatable-docfuncional">
                        <thead>
                          <tr>
                            <th>Arquivo</th>
                            <th>Data</th>
                            <th>Ação</th>
                          </tr>
                        </thead>
                        <tbody id="doc-tab"></tbody>
                      </table><br>
                      <?php
                      $tiposDocumentoFuncionario = [];
                      try {
                        $stmtTiposDocumentoFuncionario = $pdo->prepare("SELECT * FROM funcionario_docfuncional ORDER BY nome_docfuncional ASC");
                        $stmtTiposDocumentoFuncionario->execute();
                        $tiposDocumentoFuncionario = $stmtTiposDocumentoFuncionario->fetchAll(PDO::FETCH_ASSOC);
                      } catch (PDOException $e) {
                        error_log("Erro: Falha ao buscar tipos de documento do funcionario: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
                      }
                      $uploadMaxFilesize = ini_get('upload_max_filesize');
                      $uploadMaxFilesizeFormatado = preg_replace('/^(\d+(?:[.,]\d+)?)\s*([KMG])$/i', '$1 $2B', (string) $uploadMaxFilesize);
                      $converterTamanhoParaBytes = static function ($valor) {
                        $valor = trim((string) $valor);
                        if ($valor === '') {
                          return 0;
                        }

                        $numero = (float) $valor;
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

                        return (int) $numero;
                      };
                      $uploadMaxFilesizeBytes = $converterTamanhoParaBytes($uploadMaxFilesize);
                      $modalUploadConfig = [
                        'button' => [
                          'label' => 'Adicionar',
                          'onclick' => 'gerarDocFuncional()'
                        ],
                        'modal' => [
                          'id' => 'docFormModal',
                          'label_id' => 'docFormModalLabel',
                          'title' => 'Adicionar arquivo'
                        ],
                        'form' => [
                          'id' => 'funcionarioDocForm',
                          'action' => 'documento_upload.php?id_funcionario=' . (int) $idFuncionario,
                          'method' => 'post',
                          'enctype' => 'multipart/form-data',
                          'hidden_fields' => [
                            'id_funcionario' => (int) $idFuncionario
                          ]
                        ],
                        'select' => [
                          'id' => 'id_docfuncional',
                          'name' => 'id_docfuncional',
                          'label' => 'Tipo de arquivo',
                          'placeholder' => 'Selecionar',
                          'options' => $tiposDocumentoFuncionario,
                          'value_key' => 'id_docfuncional',
                          'label_key' => 'nome_docfuncional',
                          'add_button_onclick' => 'adicionarDocFuncional()',
                          'add_button_title' => 'Adicionar tipo de arquivo'
                        ],
                        'file' => [
                          'id' => 'arquivoDocumentoFuncionario',
                          'name' => 'arquivo',
                          'label' => 'Arquivo',
                          'accept' => '.png,.jpeg,.jpg,.pdf,.docx,.doc,.odp',
                          'help' => 'PNG, JPG, PDF, DOC, DOCX e ODP.',
                          'max_size_bytes' => $uploadMaxFilesizeBytes
                        ]
                      ];
                      require dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'modal_upload_arquivo.php';
                      unset($modalUploadConfig, $tiposDocumentoFuncionario, $uploadMaxFilesize, $uploadMaxFilesizeBytes, $converterTamanhoParaBytes);
                      ?>
                    </div>
                  </section>
                </div>
                <!-- Aba de filiação do funcionário -->
                <div id="filiacao" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down"></a>
                      </div>
                      <h2 class="panel-title">Filiação</h2>
                    </header>
                    <div class="panel-body">
                      <table class="table table-bordered table-striped mb-none" id="datatable-filiacao">
                        <thead>
                          <tr>
                            <th>Nome</th>
                            <th>Parentesco</th>
                            <th>Gênero</th>
                            <th>Ação</th>
                          </tr>
                        </thead>
                        <tbody id="filiacao-tab"></tbody>
                      </table><br>
                      <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#filiacaoFormModal" onclick="prepararNovaFiliacao()">
                        Adicionar Filiação
                      </button>
                    </div>
                  </section>
                </div>

                <div class="modal fade" id="filiacaoResumoModal" tabindex="-1" role="dialog" aria-labelledby="filiacaoResumoModalLabel" aria-hidden="true">
                  <div class="modal-dialog" role="document">
                    <div class="modal-content">
                      <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="filiacaoResumoModalLabel">Resumo da Filiação</h4>
                      </div>
                      <div class="modal-body form-horizontal">
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="nome" style="display: none;">
                          <label class="col-md-4 control-label">Nome:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="data_nascimento" style="display: none;">
                          <label class="col-md-4 control-label">Data de nascimento:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="parentesco" style="display: none;">
                          <label class="col-md-4 control-label">Parentesco:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="genero" style="display: none;">
                          <label class="col-md-4 control-label">Gênero:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="email" style="display: none;">
                          <label class="col-md-4 control-label">E-mail:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="telefone" style="display: none;">
                          <label class="col-md-4 control-label">Telefone:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                        <div class="form-group filiacao-resumo-campo" data-filiacao-resumo="endereco" style="display: none;">
                          <label class="col-md-4 control-label">Endereço:</label>
                          <div class="col-md-8"><p class="form-control-static" data-filiacao-resumo-valor></p></div>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <a href="#" class="btn btn-primary" id="filiacaoResumoVerMais">Ver mais informações</a>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="modal fade" id="filiacaoFormModal" tabindex="-1" role="dialog" aria-labelledby="filiacaoFormModalLabel" aria-hidden="true">
                  <div class="modal-dialog" role="document">
                    <div class="modal-content">
                      <div class="modal-header" style="display: flex; justify-content: space-between;">
                        <h5 class="modal-title" id="filiacaoFormModalLabel">Adicionar Filiação</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                      </div>
                      <form action="../../controle/control.php" method="post" id="form-filiacao">
                        <?= Csrf::inputField() ?>
                        <input type="hidden" name="nomeClasse" value="FiliacaoControle">
                        <input type="hidden" name="metodo" id="filiacao_metodo" value="cadastrar">
                        <input type="hidden" name="id_funcionario" value="<?= (int)$idFuncionario ?>">
                        <input type="hidden" name="id_filiado" id="id_filiado">
                        <div class="modal-body" style="padding: 15px 40px">
                          <div class="form-group">
                            <label for="filiacao_cpf">CPF</label>
                            <input type="text" class="form-control" name="cpf" id="filiacao_cpf" maxlength="14" onkeypress="return Onlynumbers(event)" onkeyup="mascara('###.###.###-##', this, event)" onblur="buscarPessoaFiliacao(this.value)">
                          </div>
                          <div class="form-group">
                            <label for="filiacao_nome">Nome<sup class="obrig">*</sup></label>
                            <input type="text" class="form-control" name="nome" id="filiacao_nome" onkeypress="return Onlychars(event)" required>
                          </div>
                          <div class="form-group">
                            <label for="filiacao_sobrenome">Sobrenome<sup class="obrig">*</sup></label>
                            <input type="text" class="form-control" name="sobrenome" id="filiacao_sobrenome" onkeypress="return Onlychars(event)" required>
                          </div>
                          <div class="form-group">
                            <label for="filiacao_parentesco">Parentesco<sup class="obrig">*</sup></label>
                            <select class="form-control" name="id_parentesco" id="filiacao_parentesco" required>
                              <option value="" selected disabled>Selecionar...</option>
                              <?php foreach ($pdo->query("SELECT id_parentesco, descricao FROM parentesco ORDER BY descricao")->fetchAll(PDO::FETCH_ASSOC) as $parentesco): ?>
                                <option value="<?= (int)$parentesco['id_parentesco'] ?>"><?= htmlspecialchars($parentesco['descricao'], ENT_QUOTES, 'UTF-8') ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="form-group">
                            <label for="filiacao_genero">Gênero</label>
                            <select class="form-control" name="genero" id="filiacao_genero">
                              <option value="" selected disabled>Selecionar...</option>
                              <option value="m">Masculino</option>
                              <option value="f">Feminino</option>
                              <option value="o">Outro</option>
                              <option value="n">Prefiro não informar</option>
                            </select>
                          </div>
                          <div class="form-group">
                            <label for="filiacao_email">E-mail</label>
                            <input type="email" class="form-control" name="email" id="filiacao_email">
                          </div>
                          <div class="form-group">
                            <label for="filiacao_telefone">Telefone</label>
                            <input type="text" class="form-control" name="telefone" id="filiacao_telefone" maxlength="14" onkeypress="return Onlynumbers(event)" onkeyup="mascara('(##)#####-####', this, event)">
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                          <button type="submit" class="btn btn-primary">Salvar</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
                <!-- Aba dependentes -->
                <div id="dependentes" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Dependentes</h2>
                    </header>
                    <div class="panel-body">
                      <table class="table table-bordered table-striped mb-none" id="datatable-dependente">
                        <thead>
                          <tr>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Parentesco</th>
                            <th>Ação</th>
                          </tr>
                        </thead>
                        <tbody id="dep-tab"></tbody>
                      </table><br>
                      <!-- Button trigger modal -->
                      <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#depFormModal">
                        Adicionar Dependente
                      </button>
                    </div>

                    <!-- Modal Form Dependentes to Cpf -->
                    <div class="modal fade" id="depFormModal" tabindex="-1" role="dialog"
                      aria-labelledby="depFormModalLabel" aria-hidden="true">
                      <div class="modal-dialog" role="document">
                        <div class="modal-content">
                          <div class="modal-header" style="display: flex;justify-content: space-between;">
                            <h5 class="modal-title" id="exampleModalLabel">Adicionar Dependente</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                              <span aria-hidden="true">&times;</span>
                            </button>
                          </div>
                          <!-- Ask for CPF -->
                          <form action='dependente_cadastrar.php' method='post' id='funcionarioDepForm'>
                            <div class="modal-body" style="padding: 15px 40px">
                              <div class="form-group" style="display: grid;">
                                <div class="form-group">
                                  <label class="col-md-3 control-label" for="cpf">CPF<sup class="obrig">*</sup></label>
                                  <div class="col-md-6">
                                    <input type="text"
                                      class="form-control<?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? ' is-invalid' : '' ?>"
                                      id="cpf" name="cpf" placeholder="Ex: 222.222.222-22" maxlength="14"
                                      onblur="validarCPF(this.value, 'enviarDependente')"
                                      onkeypress="return Onlynumbers(event)"
                                      onkeyup="mascara('###.###.###-##',this,event)" required
                                      value="<?= $openModal === 'depFormModal' ? htmlspecialchars($oldInput['cpf'] ?? '', ENT_QUOTES, 'UTF-8') : '' ?>">
                                  </div>
                                </div>
                                <div class="form-group">
                                  <label class="col-md-3 control-label" for="profileCompany"></label>
                                  <div class="col-md-6">
                                    <p class="cpfInvalido"
                                      style="display: <?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? 'block' : 'none' ?>; color: #b30000">
                                      <?= !empty($fieldErrors['cpf']) && $openModal === 'depFormModal' ? htmlspecialchars($fieldErrors['cpf'], ENT_QUOTES, 'UTF-8') : 'CPF INVÁLIDO!' ?>
                                    </p>
                                  </div>
                                </div>
                                <div class="form-group">
                                  <label class="col-md-3 control-label" for="parentesco">Parentesco<sup
                                      class="obrig">*</sup></label>
                                  <div class="col-md-6" style="display: flex;">
                                    <select name="id_parentesco" id="parentesco"
                                      class="<?= !empty($fieldErrors['id_parentesco']) && $openModal === 'depFormModal' ? 'is-invalid' : '' ?>">
                                      <option selected disabled>Selecionar...</option>
                                    </select>
                                    <a onclick="adicionarParentesco()" style="margin: 0 20px;" aria-label="Adicionar parentesco"><i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i></a>
                                  </div>
                                </div>
                                <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?> readonly>
                                <?php if (!empty($fieldErrors['id_parentesco']) && $openModal === 'depFormModal'): ?>
                                  <p class="help-block text-danger">
                                    <?= htmlspecialchars($fieldErrors['id_parentesco'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                  <input id="enviarDependente" type="submit" value="Enviar" class="btn btn-primary">
                                </div>
                              </div>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                  </section>
                </div>
                <!-- Aba endereço -->
                <div id="endereco" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down" aria-label="Recolher ou expandir seção"></a>
                      </div>
                      <h2 class="panel-title">Endereço</h2>
                    </header>
                    <div class="panel-body">
                      <!--Endereço-->
                      <hr class="dotted short">
                      <form class="form-horizontal" method="post" action="../../controle/control.php"
                        id="formAlterarEndereco">
                        <input type="hidden" name="nomeClasse" value="FuncionarioControle">
                        <input type="hidden" name="metodo" value="alterarEndereco">
                        <?= Csrf::inputField() ?>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="cep">CEP</label>
                          <div class="col-md-8">
                            <input type="text" name="cep" value="" size="10" class="form-control" id="cep" maxlength="9"
                              placeholder="Ex: 22222-222" inputmode="numeric" onblur="pesquisacep(this.value)"
                              oninput="formatarCep(this)">
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="uf">Estado</label>
                          <div class="col-md-8">
                            <input type="text" name="uf" size="60" class="form-control" id="uf">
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
                          <label class="col-md-3 control-label" for="numero_residencia">Número residencial</label>
                          <div class="col-md-4">
                            <input type="number" min="0" oninput="this.value = Math.abs(this.value)"
                              class="form-control" name="numero_residencia" id="numero_residencia">
                          </div>
                          <div class="col-md-3">
                            <label>Não possuo número
                              <input type="checkbox" id="numResidencial" name="naoPossuiNumeroResidencial"
                                style="margin-left: 4px" onclick="return numero_residencial()">
                            </label>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-3 control-label" for="complemento">Complemento</label>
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
                          <input type="hidden" name="id_funcionario" value=<?= $idFuncionario ?>>
                          <button type="button" class="btn btn-primary" id="botaoEditarEndereco"
                            onclick="return editar_endereco()">Editar</button>
                          <input id="botaoSalvarEndereco" type="submit" class="btn btn-primary" disabled="true"
                            value="Salvar">
                        </div>
                    </div>
                    </form>
                </div>
      </section>
    </div>
    <!-- end: page -->
    </div>
    </div>
    </div>
  </section>
  </div>
  </section>
  <!-- Vendor -->
  <script src="../../assets/vendor/select2/select2.js"></script>
  <script src="../../assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
  <script src="../../assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
  <script src="../../assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
  <script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
  <!-- Theme Base, Components and Settings -->
  <script src="../../assets/javascripts/theme.js"></script>
  <!-- Theme Custom -->
  <script src="../../assets/javascripts/theme.custom.js"></script>
  <!-- Metodo Post -->
  <script src="../geral/post.js"></script>
  <!-- Theme Initialization Files -->
  <script src="../../assets/javascripts/theme.init.js"></script>
  <!-- Examples -->
  <script src="../../assets/javascripts/tables/examples.datatables.default.js"></script>
  <script src="../../assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
  <script src="../../assets/javascripts/tables/examples.datatables.tabletools.js"></script>
  <script>
    function submitForm(idForm, callback = function () {
      return true;
    }) {
      var data = getFormPostParams(idForm);
      var url;
      var data_nova;
      switch (idForm) {
        case "formRemuneracao":
          url = "remuneracao.php";
          var action = $("#" + idForm + " input[name='action']").val() || 'remuneracao_adicionar';
          var idTipo = $("#" + idForm + " select[name='id_tipo']").val();
          var valor = $("#" + idForm + " input[name='valor']").val();
          var inicio = $("#" + idForm + " input[name='inicio']").val();
          var fim = $("#" + idForm + " input[name='fim']").val();
          var idFuncionario = $("#" + idForm + " input[name='id_funcionario']").val();
          data_nova = "id_tipo=" + encodeURIComponent(idTipo) + "&valor=" + encodeURIComponent(valor) + "&inicio=" + encodeURIComponent(inicio) + "&fim=" + encodeURIComponent(fim) + "&action=" + encodeURIComponent(action) + "&id_funcionario=" + encodeURIComponent(idFuncionario);
          if (action === 'remuneracao_editar') {
            var idRemuneracao = $("#" + idForm + " input[name='id_remuneracao']").val();
            var idFuncionarioRemuneracao = $("#" + idForm + " input[name='id_funcionario_remuneracao']").val();
            data_nova += "&id_remuneracao=" + encodeURIComponent(idRemuneracao) + "&id_funcionario_remuneracao=" + encodeURIComponent(idFuncionarioRemuneracao);
          }
          break;
        case "formInfoAdicional":
          url = "informacao_adicional.php";
          data_nova = "id_descricao=" + data[0] + "&dados=" + data[1] + "&action=adicionar&id_funcionario=" + data[3];
          break;
        default:
          console.warn("Não existe nenhuma URL registrada para o formulário com o seguinte id: " + idForm);
          return false;
          break;
      }
      if (!data) {
        window.alert("Preencha todos os campos obrigatórios antes de prosseguir!");
        return false;
      }
      post(url, data_nova, callback);
      return true;
    }

    function exibirErroRemuneracao(mensagem) {
      window.alert(mensagem);
      return false;
    }

    function limparErroPeriodoRemuneracao() {
      $('#erro_periodo_remuneracao').hide().text('A data fim deve ser posterior ou igual à data início.');
    }

    function exibirErroPeriodoRemuneracao(mensagem) {
      $('#erro_periodo_remuneracao').text(mensagem).show();
      return false;
    }

    function validarPeriodoRemuneracao() {
      var dataInicio = $('#inicio_remuneracao').val();
      var dataFim = $('#fim_remuneracao').val();

      if (!dataInicio || !dataFim) {
        limparErroPeriodoRemuneracao();
        return true;
      }

      if (dataFim < dataInicio) {
        return exibirErroPeriodoRemuneracao('A data fim deve ser posterior ou igual à data início.');
      }

      limparErroPeriodoRemuneracao();
      return true;
    }

    function destruirTabelaRemuneracao() {
      if ($.fn.DataTable.isDataTable('#datatable-default')) {
        $('#datatable-default').DataTable().destroy();
      }
    }

    function inicializarTabelaRemuneracao() {
      $('#datatable-default').DataTable({
        "order": [
          [1, "desc"]
        ]
      });
    }

    function listar_remuneracao(lista) {
      if (lista.erro) {
        exibirErroRemuneracao(lista.erro);
        return;
      }

      destruirTabelaRemuneracao();

      $("#tabela_remuneracao").empty();

      var total = 0;

      $.each(lista, function (i, item) {
        total += parseFloat(item.valor) || 0;

        $("#tabela_remuneracao")
          .append($("<tr>")
            .append($("<td>").text(item.descricao))
            .append($("<td>").text(item.inicio))
            .append($("<td>").text(item.fim))
            .append($("<td class='tabela'>").text(item.valor))
            .append($("<td style='display: flex; justify-content: space-evenly;'>")
              .append($("<button onclick='abrirModalRemuneracao(true, " + item.id_remuneracao + ", " + item.id_tipo + ", \"" + item.inicio + "\", \"" + item.fim + "\", " + item.valor + ")' title='Editar' class='btn btn-primary'><i class='fas fa-edit'></i></button>"))
              .append($("<button onclick='removerRemuneracao(" + item.id_remuneracao + ")' title='Excluir' class='btn btn-danger'><i class='fas fa-trash-alt'></i></button>"))
            )
          );
      });

      $('.total').html(total);
      inicializarTabelaRemuneracao();
    }

    function abrirModalRemuneracao(isEdit, idRemuneracao, idTipo, inicio, fim, valor) {
      $('#tipo_remuneracao').prop('selectedIndex', 0);
      $('#valor_remuneracao, #inicio_remuneracao, #fim_remuneracao').val('');
      $('#formRemuneracao input[name="id_remuneracao"]').val('');
      $('#formRemuneracao input[name="id_funcionario_remuneracao"]').val('');
      $('#formRemuneracao input[name="action"]').val('remuneracao_adicionar');
      $('#botaoSalvarRemuneracao').text('Salvar');
      $('#remuneracaoModalTitle').text('Adicionar Remuneração');
      $('#erro_periodo_remuneracao').hide();

      if (isEdit) {
        $('#formRemuneracao input[name="action"]').val('remuneracao_editar');
        $('#formRemuneracao input[name="id_remuneracao"]').val(idTipo);
        $('#formRemuneracao input[name="id_funcionario_remuneracao"]').val(idRemuneracao);
        $('#tipo_remuneracao').val(idTipo);
        $('#valor_remuneracao').val(valor);
        $('#inicio_remuneracao').val(inicio);
        $('#fim_remuneracao').val(fim);
        $('#botaoSalvarRemuneracao').text('Atualizar');
        $('#remuneracaoModalTitle').text('Editar Remuneração');
      }

      $('#adicionar').modal('show');
    }

    function adicionarRemuneracao() {
      if (!validarPeriodoRemuneracao()) {
        return false;
      }

      return submitForm('formRemuneracao', function (response) {
        if (response.erro) {
          exibirErroRemuneracao(response.erro);
          return;
        }

        listar_remuneracao(response);
        $('#closeRemuneracaoModal').click();
        $('#formRemuneracao').find('input[type="date"], input[type="number"]').val('');
        $('#tipo_remuneracao').prop('selectedIndex', 0);
        limparErroPeriodoRemuneracao();
      });
    }

    function adicionarTipoRemuneracao() {
      url = 'remuneracao.php';
      var descricao = window.prompt("Cadastre um novo tipo de Remuneração:");
      if (!descricao) {
        return
      }
      descricao = descricao.trim();
      if (descricao == '') {
        return
      }
      data = "action=tipo_adicionar&descricao=" + descricao;
      post(url, data, gerarTipoRemuneracao);
    }

    function removerRemuneracao(id) {
      if (!confirm('Tem certeza que deseja excluir esta remuneração?')) {
        return;
      }
      var url = "remuneracao.php";
      var data = "action=remover&id_remuneracao=" + id + "&id_funcionario=<?= $idFuncionario ?>";
      post(url, data, listar_remuneracao);
    }

    function gerarTipoRemuneracao(response) {
      var documento = response;
      if (response["aviso"] || response["errorInfo"]) {
        return false;
      }
      $('#tipo_remuneracao').empty();
      $('#tipo_remuneracao').append('<option selected disabled>Selecionar</option>');
      $.each(documento, function (i, item) {
        $('#tipo_remuneracao').append('<option value="' + item.id + '">' + item.descricao + '</option>');
      });
    }
    $(function () {
      $('#inicio_remuneracao, #fim_remuneracao').on('change', validarPeriodoRemuneracao);
      destruirTabelaRemuneracao();
      post("remuneracao.php", "action=listar&id_funcionario=<?= $idFuncionario ?>", listar_remuneracao);
    })

    function funcao3() {
      //refazer validação do frontend

      var idfunc = <?= $idFuncionario ?>;
      var cpfs = <?php echo $_SESSION['cpf_funcionario']; ?>;
      var cpf_funcionario = $("#cpf").val();
      var cpf_funcionario_correto = cpf_funcionario.replace(".", "");
      var cpf_funcionario_correto1 = cpf_funcionario_correto.replace(".", "");
      var cpf_funcionario_correto2 = cpf_funcionario_correto1.replace(".", "");
      var cpf_funcionario_correto3 = cpf_funcionario_correto2.replace("-", "");
      var apoio = 0;
      var cpfs1 = <?php echo $_SESSION['cpf_atendido']; ?>;

      $.each(cpfs, function (i, item) {
        if (item.cpf == cpf_funcionario_correto3 && item.id != idfunc) {
          alert("Alteração não realizada! O CPF informado já está cadastrado no sistema");
          apoio = 1;
          return false;
        }
      });

      $.each(cpfs1, function (i, item) {
        if (item.cpf == cpf_funcionario_correto3) {
          alert("Cadastro não realizado! O CPF informado já está cadastrado no sistema");
          apoio = 1;
          return false;
        }
      });

      const data_nasc = new Date($('#nascimento').val());
      const data_exp = new Date($('#data_expedicao').val());
      if (data_exp <= data_nasc) {
        alert("Edição não efetuada. A data de expedição não pode ser anterior ou igual à de nascimento");
        apoio = 1;
        return false;
      }

      return true;
    }

    $('#formAlterarDocumentacao').on('submit', function (e) {
      if (!funcao3()) {
        e.preventDefault();
      }
    });
    $('#formAlterarEndereco').on('submit', function (e) {
      if (!funcao3()) {
        e.preventDefault();
      }
    });

    $('#customBtnConfirmar').on('click', function () {
      const data_nasc = new Date($('#nascimento').val());
      const data = $('#nascimento').val();
      const data_exp = new Date($('#customDataInput').val());
      if (data_exp > data_nasc) {

        let funcionario = <?= $func ?>;
        const cpf = funcionario[0].cpf;

        $("#data_expedicao").val($(customDataInput).val()).prop('disabled', false);
        $("#rg").val(funcionario[0].registro_geral).prop('disabled', false);
        $("#orgao_emissor").val(funcionario[0].orgao_emissor).prop('disabled', false);
        $("#cpf").val(cpf).prop('disabled', false);
        $("#data_admissao").val(alterardate(funcionario[0].data_admissao)).prop('disabled', false);

        $('#formAlterarDocumentacao').submit()
        alert("Agora é possível alterar a data de nascimento para a data desejada!")
      } else {
        customErrorData.style.display = 'block';
        customDataInput.focus();
      }
    });
    // Evento de submit do formulário
    $('#form-informacoes-funcionario').on('submit', function (e) {
      if (!funcao3()) {
        e.preventDefault();
        showCustomModal();
      }
    });

    function gerarDocFuncional() {
      url = 'documento_listar.php';
      $.ajax({
        data: '',
        type: "POST",
        url: url,
        async: true,
        success: function (response) {
          var documento = response;
          $('#id_docfuncional').empty();
          $('#id_docfuncional').append('<option selected disabled>Selecionar...</option>');
          $.each(documento, function (i, item) {
            $('#id_docfuncional').append('<option value="' + item.id_docfuncional + '">' + item.nome_docfuncional + '</option>');
          });
        },
        dataType: 'json'
      });
    }

    function adicionarDocFuncional() {
      url = 'documento_adicionar.php';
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
        success: function (response) {
          gerarDocFuncional();
        },
        dataType: 'text'
      })
    }

    let timeoutErroModalDocumentoFuncionario = null;

    function exibirErroModalDocumentoFuncionario(mensagem) {
      const campoErro = document.getElementById('atendidoDocFormError');
      const textoErro = document.getElementById('atendidoDocFormErrorText');
      if (!campoErro) {
        return;
      }

      if (timeoutErroModalDocumentoFuncionario) {
        clearTimeout(timeoutErroModalDocumentoFuncionario);
      }

      if (textoErro) {
        textoErro.textContent = mensagem;
      }

      campoErro.classList.add('in');

      timeoutErroModalDocumentoFuncionario = setTimeout(function () {
        limparErroModalDocumentoFuncionario();
      }, 5000);
    }

    function limparErroModalDocumentoFuncionario() {
      const campoErro = document.getElementById('atendidoDocFormError');
      const textoErro = document.getElementById('atendidoDocFormErrorText');
      if (!campoErro) {
        return;
      }

      campoErro.classList.remove('in');

      if (textoErro) {
        textoErro.textContent = '';
      }

      if (timeoutErroModalDocumentoFuncionario) {
        clearTimeout(timeoutErroModalDocumentoFuncionario);
        timeoutErroModalDocumentoFuncionario = null;
      }
    }

    function limparErroModalDocumento() {
      limparErroModalDocumentoFuncionario();
    }

    function verificaTipoDocumentoFuncionario() {
      const tipo = document.getElementById('id_docfuncional');
      const arquivo = document.getElementById('arquivoDocumentoFuncionario');

      limparErroModalDocumentoFuncionario();

      if (!tipo || !tipo.value || Number(tipo.value) < 1) {
        exibirErroModalDocumentoFuncionario('Selecione um tipo de documento adequado antes de prosseguir.');
        return false;
      }

      if (arquivo && arquivo.files && arquivo.files.length > 0) {
        const tamanhoMaximo = Number(arquivo.dataset.maxSizeBytes || 0);
        if (tamanhoMaximo > 0 && arquivo.files[0].size > tamanhoMaximo) {
          exibirErroModalDocumentoFuncionario('O arquivo selecionado excede o limite permitido de <?= addslashes($uploadMaxFilesizeFormatado) ?>.');
          return false;
        }
      }

      return true;
    }

    $('#funcionarioDocForm').on('submit', function (ev) {
      ev.preventDefault();

      if (!verificaTipoDocumentoFuncionario()) {
        return false;
      }

      const form = this;
      const formData = new FormData(form);

      $.ajax({
        url: form.action,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function (response) {
          if (!response || response.status !== 'sucesso') {
            exibirErroModalDocumentoFuncionario((response && response.mensagem) || 'Erro ao enviar o documento.');
            return;
          }

          listarFunDocs(response.documentos || []);
          limparErroModalDocumentoFuncionario();
          form.reset();
          $('#docFormModal').modal('hide');
        },
        error: function (xhr) {
          let mensagem = 'Erro ao enviar o documento.';

          if (xhr.responseJSON && xhr.responseJSON.mensagem) {
            mensagem = xhr.responseJSON.mensagem;
          }

          exibirErroModalDocumentoFuncionario(mensagem);
        }
      });

      return false;
    });

    function verificaSucesso(response) {
      if (response.erro) {
        window.alert(response.erro);
        return false;
      }
      if ($.fn.DataTable.isDataTable('#datatable-dependente')) {
        $('#datatable-dependente').DataTable().destroy();
      }
      listarDependentes(response);
      $('#datatable-dependente').DataTable({ order: [[0, 'asc']] });
    }

    function removerDependente(id_dep) {
      let url = "dependente_remover.php";
      let data = "id_funcionario=<?= $idFuncionario ?>&id_dependente=" + id_dep;
      post(url, data, verificaSucesso);
    }

    function removerFuncionarioDocs(id_doc) {
      if (!window.confirm("Tem certeza que deseja remover esse documento?")) {
        return false;
      }
      let url = "documento_excluir.php?id_doc=" + id_doc + "&id_funcionario=<?= $idFuncionario ?>";
      let data = "";
      post(url, data, listarFunDocs);
    }
  </script>
  <!-- JavaScript Custom -->
  <script src="../geral/post.js"></script>
  <script src="../geral/formulario.js"></script>
  <script src="../../Functions/cep_form_validation.js"></script>
  <script>
    var formState = [];

    function switchButton(idForm) {
      if (!formState[idForm]) {
        $("#botaoEditar_" + idForm).text("Editar").prop("class", "btn btn-primary");
      } else {
        $("#botaoEditar_" + idForm).text("Cancelar").prop("class", "btn btn-danger");
      }
    }

    function switchForm(idForm, setState = null) {
      if (setState !== null) {
        formState[idForm] = !setState;
      }
      if (formState[idForm]) {
        formState[idForm] = false;
        disableForm(idForm);
      } else {
        formState[idForm] = true;
        enableForm(idForm);
      }
      switchButton(idForm);
    }

    switchForm("editar_cargaHoraria", false);
    inicializarValidacaoCepFormulario({
      formId: "formAlterarEndereco"
    });

    // Função auxiliar para exibir modal de erro
    function exibirErroValidacao(mensagem) {
      document.getElementById('modalMensagem').textContent = mensagem;
      $('#modalValidacaoCargaHoraria').modal('show');
    }

    // Function para converter HH:mm para minutos
    function converterParaMinutos(hora) {
      if (!hora) return null;
      const [h, m] = hora.split(':').map(Number);
      return h * 60 + m;
    }

    // Validação de Carga Horária
    document.getElementById('formAlterarCargaHoraria').addEventListener('submit', function (event) {
      event.preventDefault();

      let entrada1 = document.getElementById('entrada1_input').value;
      let saida1 = document.getElementById('saida1_input').value;
      let entrada2 = document.getElementById('entrada2_input').value;
      let saida2 = document.getElementById('saida2_input').value;

      // Validar primeiro período
      if ((entrada1 && !saida1) || (!entrada1 && saida1)) {
        exibirErroValidacao('Primeiro período: Entrada e saída devem ser preenchidas juntas.');
        return false;
      }

      // Validar segundo período
      if ((entrada2 && !saida2) || (!entrada2 && saida2)) {
        exibirErroValidacao('Segundo período: Entrada e saída devem ser preenchidas juntas.');
        return false;
      }

      // Validar horários do primeiro período
      if (entrada1 && saida1) {
        let entradaMin = converterParaMinutos(entrada1);
        let saidaMin = converterParaMinutos(saida1);

        if (entradaMin === saidaMin) {
          exibirErroValidacao('Entrada e saída do primeiro período não podem ser iguais.');
          return false;
        }
      }

      // Validar horários do segundo período
      if (entrada2 && saida2) {
        let entradaMin = converterParaMinutos(entrada2);
        let saidaMin = converterParaMinutos(saida2);

        if (entradaMin === saidaMin) {
          exibirErroValidacao('Entrada e saída do segundo período não podem ser iguais.');
          return false;
        }
      }

      // Validar que há pelo menos 1 dia trabalhado (exceto para plantão)
      let diasTrabalhados = document.querySelectorAll('input[id^="diaTrabalhado_"]:not([id$="Plantão"]):checked');
      let plantao = document.querySelector('input[name="plantao"]:checked');
      let nenhum_dia_selecionado = diasTrabalhados.length === 0 && !plantao;

      if (nenhum_dia_selecionado) {
        exibirErroValidacao('É necessário selecionar pelo menos 1 dia trabalhado ou um plantão.');
        return false;
      }

      // Validar que plantão não é combinado com outros dias
      if (plantao && diasTrabalhados.length > 0) {
        exibirErroValidacao('Plantão não pode ser combinado com outros dias trabalhados.');
        return false;
      }

      // Se houve ao menos 1 horário preenchido, validar que não são todas folgas
      let temHorario = (entrada1 && saida1) || (entrada2 && saida2);
      if (!temHorario && !plantao) {
        exibirErroValidacao('É necessário informar pelo menos um período de trabalho (entrada e saída).');
        return false;
      }

      // Se passou em todas as validações, enviar via AJAX
      enviarFormularioCargaHoraria();
    });

    // Função para enviar o formulário via AJAX
    function enviarFormularioCargaHoraria() {
      const form = document.getElementById('formAlterarCargaHoraria');
      const formData = new FormData(form);

      fetch('../../controle/control.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.status === 'sucesso') {
            $('#modalSucessoCargaHoraria').modal('show');
          } else if (data.status === 'erro') {
            exibirErroValidacao(data.mensagem);
          } else {
            exibirErroValidacao('Erro desconhecido ao atualizar carga horária.');
          }
        })
        .catch(error => {
          exibirErroValidacao('Erro na comunicação com o servidor: ' + error);
        });
    }

    <?php if ($openModal === 'filiacaoFormModal'): ?>
      const dadosFiliacao = <?= json_encode($oldInput, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      for (const [campo, valor] of Object.entries(dadosFiliacao)) {
        $('#form-filiacao').find('[name="' + campo + '"]').val(valor);
      }
      $('.nav-tabs a[href="#filiacao"]').tab('show');
      $('#filiacaoFormModal').modal('show');
    <?php elseif ($openModal === 'depFormModal'): ?>
      $('.nav-tabs a[href="#dependentes"]').tab('show');
      $('#depFormModal').modal('show');
    <?php endif; ?>
  </script>

  <script>
    //Carregar os parentescos no select do modal de dependentes
    document.addEventListener('DOMContentLoaded', function () {
      gerarParentesco(<?= json_encode($openModal === 'depFormModal' ? ($oldInput['id_parentesco'] ?? null) : null) ?>);

      const btnCadastrarParentesco = document.getElementById('enviarDependente');
      if (btnCadastrarParentesco) {
        btnCadastrarParentesco.addEventListener('click', setParentescoSelecionado);
      }
    });
  </script>
  <div align="right">
    <iframe src="https://www.wegia.org/software/footer/pessoa.html" width="200" height="60" style="border:none;" title="Rodapé"></iframe>
  </div>
</body>

</html>
