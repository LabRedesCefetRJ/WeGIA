<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if(session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../index.php");
    exit();
}else{
    session_regenerate_id();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

require_once "../../dao/Conexao.php";
$pdo = Conexao::connect();

$id_pessoa = $_SESSION['id_pessoa'];

// Usando prepared statements para a primeira consulta
$stmt = $pdo->prepare("SELECT id_cargo FROM funcionario WHERE id_pessoa = :id_pessoa");
$stmt->bindParam(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
$stmt->execute();

$id_cargo = $stmt->fetchColumn();

if ($id_cargo !== false) {
    // Usando prepared statements para a segunda consulta
    $stmt = $pdo->prepare("
        SELECT p.id_acao 
        FROM permissao p 
        JOIN acao a ON p.id_acao = a.id_acao 
        JOIN recurso r ON p.id_recurso = r.id_recurso 
        WHERE p.id_cargo = :id_cargo AND r.id_recurso = '51'
    ");
    $stmt->bindParam(':id_cargo', $id_cargo, PDO::PARAM_INT);
    $stmt->execute();

    $permissao = $stmt->fetchColumn();

    if ($permissao === false || $permissao < 7) {
        $msg = "Você não tem as permissões necessárias para essa página.";
        header("Location: ../home.php?msg_c=" . urlencode($msg));
        exit();
    }
} else {
    $msg = "Você não tem as permissões necessárias para essa página.";
    header("Location: ../home.php?msg_c=" . urlencode($msg));
    exit();
}

      

// caso paciente ser atendido //
$nome = $pdo->query("SELECT p.id_pessoa, p.nome, p.sobrenome FROM pessoa p JOIN atendido a ON(p.id_pessoa=a.pessoa_id_pessoa) WHERE a.atendido_status_idatendido_status = 1")->fetchAll(PDO::FETCH_ASSOC);

$idsPessoas = $pdo->query("SELECT p.id_pessoa FROM pessoa p JOIN atendido a ON(p.id_pessoa=a.pessoa_id_pessoa) WHERE a.atendido_status_idatendido_status = 1")->fetchAll(PDO::FETCH_ASSOC);

$idsPessoasFichasMedicas = $pdo->query("SELECT id_pessoa FROM saude_fichamedica")->fetchAll(PDO::FETCH_ASSOC);

$idPes = array();
$idPesCadastradas = array();
$idsVerificados = array();
$nomesCertos = array();

// add o id pessoa da pessoa em um array//
foreach($idsPessoas as $valor){
    array_push($idPes, $valor['id_pessoa']);
}

// add o id da saude num array//
foreach($idsPessoasFichasMedicas as $value){
    array_push($idPesCadastradas, $value['id_pessoa']);
}

//pego um array e se não tiver no array cadastrado, add no verificado//
foreach($idPes as $val){
    if(!in_array($val, $idPesCadastradas))
     {
         array_push($idsVerificados, $val);
     }
}

// pego o id, nome e sobrenome e se o tiver dentro do verificado, add ele aos nomes
//certos
foreach($nome as $va)
{
    if(in_array($va["id_pessoa"], $idsVerificados))
    {
        array_push($nomesCertos, $va);
    }
}

// caso o paciente seja funcionario //
$nome_funcionario = $pdo->query("SELECT p.id_pessoa, p.nome, p.sobrenome FROM pessoa p JOIN funcionario f ON(p.id_pessoa=f.id_pessoa) WHERE p.id_pessoa != 1 AND f.id_situacao = 1")->fetchAll(PDO::FETCH_ASSOC);

$idsPessoas2 = $pdo->query("SELECT p.id_pessoa FROM pessoa p JOIN funcionario f ON(p.id_pessoa=f.id_pessoa) WHERE p.id_pessoa != 1 AND f.id_situacao = 1")->fetchAll(PDO::FETCH_ASSOC);

$idsPessoasFichasMedicas2 = $pdo->query("SELECT id_pessoa FROM saude_fichamedica")->fetchAll(PDO::FETCH_ASSOC);

$idFun = array();
$idPesCadastradas2 = array();
$idsVerificados2 = array();
$nomesCertos2 = array();

foreach($idsPessoas2 as $valor2){
    array_push($idFun, $valor2['id_pessoa']);
}

foreach($idsPessoasFichasMedicas2 as $value2){
    array_push($idPesCadastradas2, $value2['id_pessoa']);
}

foreach($idFun as $val2){
    if(!in_array($val2, $idPesCadastradas2))
     {
         array_push($idsVerificados2, $val2);
     }
}

foreach($nome_funcionario as $va2)
{
    if(in_array($va2["id_pessoa"], $idsVerificados2))
    {
        array_push($nomesCertos2, $va2);
    }
}

require_once ROOT."/controle/SaudeControle.php";
require_once ROOT."/html/personalizacao_display.php";

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'controle' . DIRECTORY_SEPARATOR . 'AtendimentoPacienteControle.php';

$atendimentoPacienteControle = new AtendimentoPacienteControle();

$medtiposmedicacoes = $atendimentoPacienteControle->listarTipoMedicacao();
$medtiposuso = $atendimentoPacienteControle->listarTipoUsoMedicacao();
?>

<!DOCTYPE html>
<html class="fixed">
<head>
    <!-- Basic -->
    <meta charset="UTF-8">

    <title>Cadastro ficha médica</title>
        
    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700,800|Shadows+Into+Light" rel="stylesheet" type="text/css">
    <!-- Vendor CSS -->
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/bootstrap/css/bootstrap.css" />
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/magnific-popup/magnific-popup.css" />
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/bootstrap-datepicker/css/datepicker3.css" />
    <link rel="icon" href="<?php display_campo("Logo",'file');?>" type="image/x-icon" id="logo-icon">
 
    <!-- Specific Page Vendor CSS -->
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/select2/select2.css" />
    <link rel="stylesheet" href="<?php echo WWW;?>assets/vendor/jquery-datatables-bs3/assets/css/datatables.css" />

    <!-- Theme CSS -->
    <link rel="stylesheet" href="<?php echo WWW;?>assets/stylesheets/theme.css" />

    <!-- Skin CSS -->
    <link rel="stylesheet" href="<?php echo WWW;?>assets/stylesheets/skins/default.css" />

    <!-- Theme Custom CSS -->
    <link rel="stylesheet" href="<?php echo WWW;?>assets/stylesheets/theme-custom.css"> 

    <!-- Head Libs -->
    <script src="<?php echo WWW;?>assets/vendor/modernizr/modernizr.js"></script>

    <!-- Vermelho dos campos obrigatórios -->
    <style type="text/css">
	  .obrig {
      color: rgb(255, 0, 0);
         }
    </style>
        
    <!-- Vendor -->
    <script src="<?php echo WWW;?>assets/vendor/jquery/jquery.min.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/bootstrap/js/bootstrap.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/nanoscroller/nanoscroller.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/magnific-popup/magnific-popup.js"></script>
    <script src="<?php echo WWW;?>assets/vendor/jquery-placeholder/jquery.placeholder.js"></script>
        
    <!-- Specific Page Vendor -->
    <script src="<?php echo WWW;?>assets/vendor/jquery-autosize/jquery.autosize.js"></script>
        
    <!-- Theme Base, Components and Settings -->
    <script src="<?php echo WWW;?>assets/javascripts/theme.js"></script>
        
    <!-- Theme Custom -->
    <script src="<?php echo WWW;?>assets/javascripts/theme.custom.js"></script>
        
    <!-- Theme Initialization Files -->
    <script src="<?php echo WWW;?>assets/javascripts/theme.init.js"></script>


    <!-- javascript functions -->
    <script src="<?php echo WWW;?>Functions/onlyNumbers.js"></script>
    <script src="<?php echo WWW;?>Functions/onlyChars.js"></script>
    <script src="<?php echo WWW;?>Functions/mascara.js"></script>

    <!-- jkeditor -->
    <script src="<?php echo WWW;?>assets/vendor/ckeditor/ckeditor.js"></script>
        
    <!-- jquery functions -->

    <script>
        let _fichaMedicaMsgTimer = null;

        function mostrarMensagemFichaMedica(mensagem, tipo = "danger") {
            const wrapper = document.getElementById("msg-ficha-medica-wrapper");
            const alerta = document.getElementById("msg-ficha-medica");
            const texto = document.getElementById("msg-ficha-medica-texto");
            if (!wrapper || !alerta || !texto) return;
            clearTimeout(_fichaMedicaMsgTimer);
            wrapper.classList.remove("hidden");
            alerta.classList.remove("alert-success", "alert-danger", "alert-warning");
            alerta.classList.add("alert-" + tipo);
            texto.textContent = mensagem;
            wrapper.style.display = "block";
            alerta.classList.remove("is-visible");
            void alerta.offsetWidth;
            alerta.classList.add("is-visible");
            wrapper.scrollIntoView({ behavior: "smooth", block: "center" });
            _fichaMedicaMsgTimer = setTimeout(ocultarMensagemFichaMedica, 10000);
        }

        function ocultarMensagemFichaMedica() {
            clearTimeout(_fichaMedicaMsgTimer);
            const wrapper = document.getElementById("msg-ficha-medica-wrapper");
            const alerta = document.getElementById("msg-ficha-medica");
            if (!alerta || !wrapper) return;
            alerta.classList.remove("is-visible");
            setTimeout(() => {
                wrapper.classList.add("hidden");
            }, 350);
        }

        $(function(){
            var funcionario=[];
            $.each(funcionario,function(i,item){
                $("#destinatario")
                    .append($("<option id="+item.id_pessoa+" value="+item.id_pessoa+" name="+item.id_pessoa+">"+item.nome+" "+item.sobrenome+"</option>"));
            });
            $("#header").load("../header.php");
            $(".menuu").load("../menu.php");

            var editor = CKEDITOR.replace('despacho');
            editor.on('required', function(e){
                mostrarMensagemFichaMedica("Por favor, informe o prontuário público!");
                e.cancel();
            });

            // Event listener para fechar o alerta ao clicar no X
            document.getElementById('btn-fechar-msg-ficha').addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                ocultarMensagemFichaMedica();
            });
            
        });
    </script>    
    
    

    <style type="text/css">
        .select{
            position: absolute;
            width: 235px;
        }
        .select-table-filter{
            width: 140px;
            float: left;
        }
        .panel-body{
            margin-bottom: 15px;
        }

        #msg-ficha-medica {
            opacity: 0;
            transform: translateY(-8px);
            transition: opacity 0.35s ease, transform 0.35s ease;
            pointer-events: none;
        }

        #msg-ficha-medica.is-visible {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        #msg-ficha-medica-wrapper.hidden {
            display: none !important;
        }
        img{
        	margin-left:10px;
        }
        #div_texto
        {
            width: 100%;
        }
        #cke_despacho
        {
            height: 500px;
        }
        .cke_inner
        {
            height: 500px;
        }
        #cke_1_contents
        {
            height: 455px !important;
        }
        .col-md-3 {
            width: 10%;
        }

        #panel-medicacoes-anteriores .col-md-3 {
            width: 25%;
            padding-left: 15px;
            padding-right: 15px;
        }

        #panel-medicacoes-anteriores .col-md-6,
        #panel-medicacoes-anteriores .col-md-8 {
            padding-left: 15px;
            padding-right: 15px;
        }

        #panel-medicacoes-anteriores .horario-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
        }

        #panel-medicacoes-anteriores .horario-item input[type="time"] {
            max-width: 180px;
        }

        #panel-medicacoes-anteriores .btn-horario {
            flex-shrink: 0;
            padding: 6px 12px;
        }

        #panel-medicacoes-anteriores .form-group {
            margin-bottom: 15px;
        }
    </style>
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
                    <h2>Cadastro ficha médica</h2>
                    <div class="right-wrapper pull-right">
                        <ol class="breadcrumbs">
                            <li>
                                <a href="../home.php">
                                    <i class="fa fa-home"></i>
                                </a>
                            </li>
                            <li><span>Cadastro ficha médica</span></li>
                        </ol>
                        <a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
                    </div>
                </header>
               

                <div class="row">
                    <div class="col-md-8 col-lg-12">
                        <div class="tabs">
                            <ul class="nav nav-tabs tabs-primary">
                                <li class="active">
                                    <a href="#overview" data-toggle="tab">Cadastro ficha médica</a>
                                </li>
                            </ul>
                            <div class="tab-content">
                                <div id="overview" class="tab-pane active">
                                    <form class="form-horizontal"  id="doc" method="POST" action="../../controle/control.php">
                                    <section class="panel">  
                                        <header class="panel-heading">
                                            <div class="panel-actions">
                                                <a href="#" class="fa fa-caret-down"></a>
                                            </div>
                                            <h2 class="panel-title">Informações Pessoais</h2>
                                        </header>
                                        <div class="panel-body">    
                                            <div class="form-group" id="msg-ficha-medica-wrapper" style="display: none; width: 100%; margin-bottom: 15px; margin-top: 10px; padding: 0; margin-left: 0; margin-right: 0;">
                                                <div id="msg-ficha-medica" class="alert alert-danger alert-dismissible" role="alert" style="width: 100%; margin: 0; margin-left: 0; margin-right: 0;">
                                                    <button type="button" class="close" id="btn-fechar-msg-ficha" aria-label="Fechar">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                    <span id="msg-ficha-medica-texto"></span>
                                                </div>
                                            </div>

                                            <h5 class="obrig">Campos Obrigatórios(*)</h5>

                                            <div class="form-group" id="teste">
                                                <label class="col-md-3 control-label" for="profileLastName" style="padding-left:29px;">Selecione:<sup class="obrig">*</sup></label> 
                                                <div class="col-md-8">
                                                <label><input type="radio" name="gender" id="bolinha_atendido" value="atendido" style="margin-top: 10px; margin-left: 15px;" onclick="return exibirAtendido()" required>  Atendido</label>
                                                <label><input type="radio" name="gender" id="bolinha_funcionario" value="f" style="margin-top: 10px; margin-left: 15px;" onclick="return exibirFuncionario()" required>  Funcionário </label>
                                                </div>
                                            </div>
                                
                                            <div class="form-group">
                                                <div id="clicado" style="display:none;">
                                                    <label class="col-md-3 control-label" for="inputSuccess" style="padding-left:29px;">Paciente:<sup class="obrig">*</sup></label>
                                                    <div class="col-md-6">
                                                        <select class="form-control input-lg mb-md" name="idPessoa" id="nome" required>
                                                            <option selected disabled>Selecionar</option>
                                                            
                                                        </select><br>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <div class='col-md-6' id='div_texto' style="height: 499px;">
                                                    <label for="texto" id="etiqueta_despacho" style="padding-left: 15px;">Prontuário público:<sup class="obrig">*</sup></label>
                                                    <textarea cols='30' rows='5' required id='despacho' name='texto' class='form-control'></textarea>
                                                </div>
                                            </div>

                                            <section class="panel" id="panel-medicacoes-anteriores">
                                                <header class="panel-heading">
                                                    <div class="panel-actions">
                                                        <a href="#" class="fa fa-caret-down"></a>
                                                    </div>
                                                    <h2 class="panel-title">Medicações de uso anterior</h2>
                                                </header>
                                                <div class="panel-body">
                                                    <h5>Medicações que o paciente já fazia uso antes de entrar na instituição</h5>

                                                    <div class="form-group" id="primeira_medicacao">
                                                        <div class="form-group">
                                                            <label class="col-md-3 control-label" for="tipo_medicacao">
                                                                Tipo Medicação:<sup class="obrig">*</sup>
                                                            </label>
                                                            <div class="col-md-6">
                                                                <select class="form-control input-lg mb-md" name="tipo_medicacao_ficha" id="tipo_medicacao" onchange="return exibir_campos()">
                                                                    <option value="" selected>Selecionar</option>
                                                                    <?php foreach ($medtiposmedicacoes as $medtipomedicacao): ?>
                                                                        <option value="<?= htmlspecialchars((string) $medtipomedicacao['id_tipo_medicacao'], ENT_QUOTES, 'UTF-8') ?>">
                                                                            <?= htmlspecialchars($medtipomedicacao['descricao'], ENT_QUOTES, 'UTF-8') ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <label class="col-md-3 control-label" for="inputSuccess">Medicamento:<sup class="obrig">*</sup></label>
                                                        <div class="col-md-8">
                                                            <input type="text" class="form-control" name="nome_medicacao" id="nome_medicacao">
                                                        </div>
                                                    </div>

                                                    <div class="form-group">
                                                        <label class="col-md-3 control-label" for="profileCompany">Dosagem:<sup class="obrig">*</sup></label>
                                                        <div class="col-md-8">
                                                            <input type="text" class="form-control" name="dosagem_ficha" id="dosagem">
                                                        </div>
                                                    </div>

                                                    <div id="campos-med-comum" style="display: none">
                                                        <div class="form-group">
                                                            <label class="col-md-3 control-label">Horários:<sup class="obrig">*</sup></label>
                                                            <div class="col-md-8" id="container_horarios_atd" style="overflow:visible;">
                                                                <div class="horario-item">
                                                                    <input type="time" class="form-control horario_medicacao_atd" name="horario_medicacao[]">
                                                                    <button type="button" class="btn btn-success btn-horario" id="btn_add_horario_atd" title="Adicionar horário"><i class="fas fa-plus"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="form-group">
                                                            <label class="col-md-3 control-label" for="profileCompany">Duração:</label>
                                                            <div class="col-md-8">
                                                                <input type="text" class="form-control" name="duracao_medicacao" id="duracao_medicacao">
                                                            </div>
                                                        </div>

                                                        <div class="form-group">
                                                            <label class="col-md-3 control-label" for="tipo_uso_medicacao">
                                                                Tipo de Uso:<sup class="obrig">*</sup>
                                                            </label>
                                                            <div class="col-md-6">
                                                                <select class="form-control input-lg mb-md" name="tipo_uso_medicacao" id="tipo_uso_medicacao" onchange="return solicitar_data_termino()">
                                                                    <option value="" selected disabled>Selecionar</option>
                                                                    <?php foreach ($medtiposuso as $medtipouso): ?>
                                                                        <option value="<?= htmlspecialchars((string) $medtipouso['id_tipo_uso'], ENT_QUOTES, 'UTF-8') ?>">
                                                                            <?= strtoupper(htmlspecialchars($medtipouso['descricao'], ENT_QUOTES, 'UTF-8')) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="form-group" id="data_termino_med" style="display: none">
                                                        <div class="form-group">
                                                            <label class="col-md-3 control-label" for="data_termino_medicacao">
                                                                Data Término:<sup class="obrig">*</sup>
                                                            </label>
                                                            <div class="col-md-6">
                                                                <input type="date" placeholder="dd/mm/aaaa" maxlength="10" class="form-control" name="data_termino" id="data_termino_medicacao" min="<?php echo date('Y-m-d'); ?>" value="">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <br>
                                                    <div id="mensagem-medicacao" class="alert alert-danger alert-dismissible" role="alert" style="display: none;">
                                                        <button type="button" class="close" aria-label="Fechar" onclick="ocultarMensagemMedicacao(); return false;">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                        <span id="mensagem-medicacao-texto"></span>
                                                    </div>
                                                    <br>
                                                    <button type="button" class="btn btn-success" id="botao">Cadastrar medicação</button>

                                                    <br>
                                                    <hr class="dotted short">
                                                    <div class="table-responsive">
                                                        <table class="table table-bordered table-striped mb-none" id="tabmed">
                                                            <thead>
                                                                <tr style="font-size:15px;">
                                                                    <th>Tipo Medicação</th>
                                                                    <th>Medicação</th>
                                                                    <th>Dosagem</th>
                                                                    <th>Horário</th>
                                                                    <th>Duração</th>
                                                                    <th>Tipo de Uso</th>
                                                                    <th>Data de Término</th>
                                                                    <th>Ação</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody style="font-size:15px">
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </section>
                                            <br>
                                            <div class="panel-footer">
                                                <div class='row'>
                                                    <div class="col-md-9 col-md-offset-3">
                                                        <input type="hidden" name="nomeClasse" value="SaudeControle">
                                                        <input type="hidden" name="metodo" value="incluir">
                                                        <input type="hidden" name="medicacoes_anteriores" value="[]">
                                                        <input id="enviar" type="submit" class="btn btn-primary" value="Enviar">
                                                    </div>
                                                </div>
                                                </form>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                            </div> 
                        </div>
                    </div>
                </div>
            
            </section>
        </div>
    </section>
    <?php
          $nomesCertos = json_encode($nomesCertos);
          $nomesCertos2 = json_encode($nomesCertos2);
    ?>
    <script>
       
        function exibirAtendido(){

            var atendido = <?= $nomesCertos ?>;
            $("#nome").empty();
            $.each(atendido, function(i, item){
                $("#nome").append($("<option value="+item.id_pessoa +">").text(item.nome + " " + item.sobrenome));
            })
            $("#clicado").show(); 
        }

        function exibirFuncionario(){
            
            var funcionario = <?= $nomesCertos2 ?>;
            $("#nome").empty();
            $.each(funcionario, function(i, item){
                $("#nome").append($("<option value="+item.id_pessoa +">").text(item.nome + " " + item.sobrenome));
            })
            $("#clicado").show();
        }

    </script>

    <script>
        let _mensagemMedicacaoTimer = null;

        function mostrarMensagemMedicacao(mensagem, tipo = "danger") {
            const alerta = document.getElementById("mensagem-medicacao");
            const texto = document.getElementById("mensagem-medicacao-texto");
            if (!alerta || !texto) return;
            clearTimeout(_mensagemMedicacaoTimer);
            alerta.classList.remove("alert-success", "alert-danger", "alert-warning");
            alerta.classList.add("alert-" + tipo);
            texto.textContent = mensagem;
            alerta.style.display = "block";
            alerta.scrollIntoView({ behavior: "smooth", block: "center" });
            _mensagemMedicacaoTimer = setTimeout(ocultarMensagemMedicacao, 10000);
        }

        function ocultarMensagemMedicacao() {
            clearTimeout(_mensagemMedicacaoTimer);
            const alerta = document.getElementById("mensagem-medicacao");
            if (alerta) alerta.style.display = "none";
        }

        function exibir_campos() {
            const tipoMedicacao = document.getElementById('tipo_medicacao')?.value;
            const camposComuns = document.getElementById('campos-med-comum');

            const inputDuracao = document.getElementById('duracao_medicacao');
            const selectTipoUso = document.getElementById('tipo_uso_medicacao');

            if (!camposComuns || !inputDuracao || !selectTipoUso) {
                return;
            }

            // Tipo 1 = SOS: não exige horários, duração ou tipo de uso.
            const exigeHorarios = tipoMedicacao !== "" && Number(tipoMedicacao) !== 1;

            camposComuns.style.display = exigeHorarios ? 'block' : 'none';

            document.querySelectorAll('.horario_medicacao_atd').forEach(input => {
                input.required = exigeHorarios;

                if (!exigeHorarios) {
                    input.value = '';
                }
            });

            // Duração é sempre opcional.
            inputDuracao.required = false;
            selectTipoUso.required = exigeHorarios;

            if (!exigeHorarios) {
                inputDuracao.value = '';
                selectTipoUso.value = '';
            }

            solicitar_data_termino();
        }

        function solicitar_data_termino() {
            const tipoMedicacao = document.getElementById('tipo_medicacao')?.value;
            const tipoUso = document.getElementById('tipo_uso_medicacao')?.value;
            const divDataTermino = document.getElementById('data_termino_med');
            const inputDataTermino = document.getElementById('data_termino_medicacao');

            if (!divDataTermino || !inputDataTermino) {
                return;
            }

            // Tipo de uso 1 = Contínuo, não tem data de término.
            const exigeDataTermino = tipoMedicacao !== "" && tipoMedicacao > 1 && tipoUso !== "" && tipoUso !== "1";

            divDataTermino.style.display = exigeDataTermino ? 'block' : 'none';
            inputDataTermino.required = exigeDataTermino;

            if (!exigeDataTermino) {
                inputDataTermino.value = '';
            }
        }

        function adicionarCampoHorario() {
            const container = document.getElementById('container_horarios_atd');

            if (!container) {
                return;
            }

            const div = document.createElement('div');
            div.className = 'horario-item';

            div.innerHTML = `
                <input type="time" class="form-control horario_medicacao_atd" name="horario_medicacao[]">
                <button type="button" class="btn btn-danger btn-horario remover-horario-atd" title="Remover horário">
                    <i class="fas fa-minus"></i>
                </button>
            `;

            container.appendChild(div);
        }

        $(function() {
            function lerCamposMedicacao() {
                const horarios = Array.from(document.querySelectorAll('.horario_medicacao_atd'))
                    .map(input => input.value.trim())
                    .filter(horario => horario !== "");

                return {
                    id_tipo_medicacao: $("#tipo_medicacao").val() || "",
                    tipo_medicacao_descricao: $("#tipo_medicacao option:selected").text(),
                    nome_medicacao: $("#nome_medicacao").val().trim(),
                    dosagem: $("#dosagem").val().trim(),
                    horarios: horarios,
                    tempo: $("#duracao_medicacao").val().trim(),
                    id_tipo_uso: $("#tipo_uso_medicacao").val() || "",
                    tipo_uso_descricao: $("#tipo_uso_medicacao option:selected").text(),
                    data_termino: $("#data_termino_medicacao").val() || ""
                };
            }

            function limparCamposMedicacao() {
                $("#tipo_medicacao").val("");
                $("#nome_medicacao").val("");
                $("#dosagem").val("");
                $("#duracao_medicacao").val("");
                $("#tipo_uso_medicacao").val("");
                $("#data_termino_medicacao").val("");

                // Restaura a exibição inicial dos campos.
                exibir_campos();

                const container = document.getElementById('container_horarios_atd');
                container.innerHTML = `
                    <div class="horario-item">
                        <input type="time" class="form-control horario_medicacao_atd" name="horario_medicacao[]">
                        <button type="button" class="btn btn-success btn-horario" id="btn_add_horario_atd" title="Adicionar horário"><i class="fas fa-plus"></i></button>
                    </div>`;
                container.querySelector('#btn_add_horario_atd').addEventListener('click', adicionarCampoHorario);
            }

            function camposObrigatoriosPreenchidos(medicacao) {
                return (
                    medicacao.id_tipo_medicacao !== "" &&
                    medicacao.nome_medicacao !== "" &&
                    medicacao.dosagem !== ""
                );
            }

            function possuiHorarioDuplicado(horarios) {
                const horariosJaInformados = new Set();
                return horarios.some(horario => {
                    if (horariosJaInformados.has(horario)) {
                        return true;
                    }
                    horariosJaInformados.add(horario);
                    return false;
                });
            }

            function todosCamposMedicacaoPreenchidos(medicacao) {
                const camposBasicosPreenchidos =
                    medicacao.id_tipo_medicacao !== "" &&
                    medicacao.nome_medicacao !== "" &&
                    medicacao.dosagem !== "" &&
                    medicacao.horarios.length > 0 &&
                    medicacao.id_tipo_uso !== "";

                if (!camposBasicosPreenchidos) {
                    return false;
                }

                if (Number(medicacao.id_tipo_uso) !== 1 && medicacao.data_termino === "") {
                    return false;
                }

                return true;
            }

            function algumCampoMedicacaoPreenchido(medicacao) {
                return (
                    medicacao.id_tipo_medicacao !== "" ||
                    medicacao.nome_medicacao !== "" ||
                    medicacao.dosagem !== "" ||
                    medicacao.horarios.length > 0 ||
                    medicacao.tempo !== "" ||
                    medicacao.id_tipo_uso !== "" ||
                    medicacao.data_termino !== ""
                );
            }

            function adicionarLinhaMedicacao(medicacao) {
                const horarioTexto = medicacao.horarios.join(", ");

                $("#tabmed tbody").append(
                    $("<tr>")
                        .addClass("tabmed")
                        .data("medicacao", {
                            id_tipo_medicacao: medicacao.id_tipo_medicacao,
                            nome_medicacao: medicacao.nome_medicacao,
                            dosagem: medicacao.dosagem,
                            horarios: medicacao.horarios,
                            tempo: medicacao.tempo,
                            id_tipo_uso: medicacao.id_tipo_uso,
                            data_termino: medicacao.data_termino
                        })
                        .append($("<td>").text(medicacao.tipo_medicacao_descricao))
                        .append($("<td>").text(medicacao.nome_medicacao))
                        .append($("<td>").text(medicacao.dosagem))
                        .append($("<td>").text(horarioTexto))
                        .append($("<td>").text(medicacao.tempo))
                        .append($("<td>").text(medicacao.tipo_uso_descricao))
                        .append($("<td>").text(medicacao.data_termino))
                        .append(
                            $("<td style='display: flex; justify-content: space-evenly;'>").append(
                                $("<button type='button' class='btn btn-danger'><i class='fas fa-trash-alt'></i></button>")
                            )
                        )
                );
            }

            function atualizarAcervoInputPelaTabela() {
                const tabelaMedicacao = [];

                $("#tabmed tbody tr.tabmed").each(function() {
                    const medicacao = $(this).data("medicacao");

                    if (medicacao) {
                        tabelaMedicacao.push(medicacao);
                    }
                });

                $("input[name=medicacoes_anteriores]").val(JSON.stringify(tabelaMedicacao));

                return tabelaMedicacao;
            }

            document.getElementById('btn_add_horario_atd').addEventListener('click', adicionarCampoHorario);

            document.getElementById('container_horarios_atd').addEventListener('click', function(e) {
                const btn = e.target.closest('.remover-horario-atd');
                if (btn) {
                    btn.closest('.horario-item').remove();
                }
            });

            $("#botao").on("click", function() {
                const medicacao = lerCamposMedicacao();

                if (Number(medicacao.id_tipo_medicacao) !== 1 && possuiHorarioDuplicado(medicacao.horarios)) {
                    mostrarMensagemMedicacao("Não é possível cadastrar horários repetidos para a mesma medicação.", "danger");
                    return;
                }

                if (!camposObrigatoriosPreenchidos(medicacao)) {
                    mostrarMensagemMedicacao("Por favor, informe a medicação corretamente!", "danger");
                    return;
                }

                if (Number(medicacao.id_tipo_medicacao) !== 1) {
                    if (!todosCamposMedicacaoPreenchidos(medicacao)) {
                        mostrarMensagemMedicacao("Por favor, informe a medicação corretamente!", "danger");
                        return;
                    }

                }

                adicionarLinhaMedicacao(medicacao);
                limparCamposMedicacao();
                atualizarAcervoInputPelaTabela();
            });

            $("#tabmed").on("click", "button", function(e) {
                e.preventDefault();
                $(this).closest("tr").remove();
                atualizarAcervoInputPelaTabela();
            });

            $("#doc").on("submit", function(e) {
                // Garante que nada ficou digitado mas não adicionado na tabela.
                const medicacaoDigitada = lerCamposMedicacao();

                if (algumCampoMedicacaoPreenchido(medicacaoDigitada)) {
                    e.preventDefault();
                    mostrarMensagemFichaMedica('Para incluir esta medicação, clique em "Cadastrar medicação" antes de enviar o cadastro.', "danger");
                    return;
                }

                atualizarAcervoInputPelaTabela();
            });
        });
    </script>
        
    <!-- end: page -->
    <!-- Vendor -->
        <script src="<?php echo WWW;?>assets/vendor/select2/select2.js"></script>
        <script src="<?php echo WWW;?>assets/vendor/jquery-datatables/media/js/jquery.dataTables.js"></script>
        <script src="<?php echo WWW;?>assets/vendor/jquery-datatables/extras/TableTools/js/dataTables.tableTools.min.js"></script>
        <script src="<?php echo WWW;?>assets/vendor/jquery-datatables-bs3/assets/js/datatables.js"></script>
        
        <!-- Theme Base, Components and Settings -->
        <!-- <script src="<?php echo WWW;?>assets/javascripts/theme.js"></script> -->
        
        <!-- Theme Custom -->
        <script src="<?php echo WWW;?>assets/javascripts/theme.custom.js"></script>
        
        <!-- Theme Initialization Files -->
        <script src="<?php echo WWW;?>assets/javascripts/theme.init.js"></script>
        <!-- Examples -->
        <script src="<?php echo WWW;?>assets/javascripts/tables/examples.datatables.default.js"></script>
        <script src="<?php echo WWW;?>assets/javascripts/tables/examples.datatables.row.with.details.js"></script>
        <script src="<?php echo WWW;?>assets/javascripts/tables/examples.datatables.tabletools.js"></script>
	
	<div align="right">
	<iframe src="https://www.wegia.org/software/footer/saude.html" width="200" height="60" style="border:none;"></iframe>
	</div>
    </body>
</html>
