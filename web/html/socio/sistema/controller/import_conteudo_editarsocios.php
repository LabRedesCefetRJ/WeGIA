<?php
// Fragmento incluído por páginas de socio/sistema que exigem permissao(4, 7),
// mas também acessível direto pela URL (o .htaccess desta pasta está
// desativado): exige o mesmo acesso aqui, como em import_conteudo_graficos.php.
require_once dirname(__FILE__, 5) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario'])) die("Você não está logado(a).");

require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 4, 7);
?>
<?php
// Sanitizar e validar $id_socio como inteiro para prevenir SQL Injection
if (!isset($id_socio) || !is_numeric($id_socio)) {
  die("ID de sócio inválido");
}

$id_socio = (int)$id_socio;

// Usar prepared statement para prevenir SQL Injection
$stmt = $conexao->prepare("SELECT * FROM socio AS s LEFT JOIN pessoa AS p ON s.id_pessoa = p.id_pessoa LEFT JOIN socio_tipo st ON st.id_sociotipo = s.id_sociotipo WHERE s.id_socio = ?");
$stmt->bind_param("i", $id_socio);
$stmt->execute();
$resultado = $stmt->get_result();
$registro = mysqli_fetch_array($resultado);

if (!$registro) {
  die("Sócio não encontrado");
}

$nome_socio = $registro['nome'];
$socio_sobrenome = $registro['sobrenome'];
$email = $registro['email'];
$telefone = $registro['telefone'];
$status = $registro['id_sociostatus'];
$data_nasc = $registro['data_nascimento'];
$cpf_cnpj = $registro['cpf'];
$logradouro = $registro['logradouro'];
$numero = $registro['numero_endereco'];
$tagsSelecionadas = [];
$stmt_tags_socio = $conexao->prepare("SELECT id_sociotag FROM socio_has_tag WHERE id_socio = ?");
$stmt_tags_socio->bind_param("i", $id_socio);
$stmt_tags_socio->execute();
$resultado_tags_socio = $stmt_tags_socio->get_result();

while ($row_tag_socio = $resultado_tags_socio->fetch_assoc()) {
  $tagsSelecionadas[] = (int) $row_tag_socio['id_sociotag'];
}
$complemento = $registro['complemento'];
$cep = $registro['cep'];
$socio_tipo = $registro['id_sociotipo'];
$socio_tipo_str = $registro['tipo'];
$bairro = $registro['bairro'];
$cidade = $registro['cidade'];
$estado = $registro['estado'];
$auto_status_contribuicoes = isset($registro['auto_status_contribuicoes']) ? (int)$registro['auto_status_contribuicoes'] : 0;
$auto_renovation = isset($registro['auto_renovation']) ? (int)$registro['auto_renovation'] : 0;

$data_referencia = $registro['data_referencia'];
$valor_periodo = $registro['valor_periodo'];
?>

<section class="body">

  <!-- start: header -->
  <header id="header" class="header">

    <!-- end: search & user box -->
  </header>
  <!-- end: header -->
  <div class="inner-wrapper">
    <!-- start: sidebar -->
    <aside id="sidebar-left" class="sidebar-left menuu"></aside>
    <!-- end: sidebar -->

    <section role="main" class="content-body">
      <header class="page-header">
        <h2>Sócios</h2>

        <div class="right-wrapper pull-right">
          <ol class="breadcrumbs">
            <li>
              <a href="home.php">
                <i class="fa fa-home"></i>
              </a>
            </li>
            <li><span>Páginas</span></li>
            <li><span>Sócios</span></li>
          </ol>

          <a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
        </div>
      </header>

      <!-- start: page -->
      <div class="row">
        <div class="box box-info box-solid socioModal">
          <div class="box-header">
            <h3 class="box-title"><i class="fa fa-user-plus"></i> Editar sócio</h3>
          </div>
          <div class="box-body">
            <form id="frm_editar_socio" method="POST">
              <input type="hidden" id="id_socio" name="id_socio" value="<?= htmlspecialchars($id_socio) ?>">

              <div class="row">

                <div class="form-group col-xs-4">
                  <label for="pessoa">Pessoa</label>
                  <select class="form-control" name="pessoa" id="pessoa">
                    <?php
                    if (strpos($socio_tipo_str, "Física") !== false) {
                      $pessoa = "fisica";
                    } else $pessoa = "juridica";
                    if ($pessoa == "fisica") {
                    ?>
                      <option value="fisica" selected>Física</option>
                      <option value="juridica">Jurídica</option>
                    <?php
                    } else {
                    ?>
                      <option value="fisica">Física</option>
                      <option value="juridica" selected>Jurídica</option>
                    <?php
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group col-xs-6 cpf_div">
                  <label id="label_cpf_cnpj" for="valor">CPF</label>

                  <div class="inline-fields">
                    <input type="text" class="form-control" value="<?php echo isset($cpf_cnpj) ? htmlspecialchars($cpf_cnpj) : ''; ?>" id="cpf_cnpj" name="cpf">

                    <div class="form-check">
                      <input type="checkbox" class="form-check-input" id="check_veri_cpf" checked>
                      <label class="form-check-label" for="exampleCheck1">Desligar verificação de documento</label>
                    </div>
                  </div>
                </div>

              </div>

              <div class="row">
                <div class="form-group mb-2 col-xs-6">
                  <label for="nome_cliente">Nome</label>
                  <input type="text" class="form-control" id="socio_nome" name="socio_nome" value="<?php echo isset($nome_socio) ? htmlspecialchars($nome_socio) : ''; ?>" placeholder="" required>
                </div>

                <div class="form-group mb-2 col-xs-6">
                  <label for="socio_sobrenome">Sobrenome *</label>
                  <!-- Puxar sobrenome automaticamente -->
                  <input type="text" class="form-control" id="socio_sobrenome" name="socio_sobrenome" value="<?php echo isset($socio_sobrenome) ? htmlspecialchars($socio_sobrenome) : ''; ?>" placeholder="" required>
                </div>
              </div>
              <div class="row">
                <div class="form-group mb-2 col-xs-6">
                  <label for="genero">Gênero</label>
                  <select class="form-control" id="genero" name="genero">
                    <option value="" disabled <?= empty($registro['sexo']) ? 'selected' : '' ?>>Selecionar</option>
                    <option value="m" <?= ($registro['sexo'] ?? '') === 'm' ? 'selected' : '' ?>>Masculino</option>
                    <option value="f" <?= ($registro['sexo'] ?? '') === 'f' ? 'selected' : '' ?>>Feminino</option>
                    <option value="o" <?= ($registro['sexo'] ?? '') === 'o' ? 'selected' : '' ?>>Outro</option>
                    <option value="n" <?= ($registro['sexo'] ?? '') === 'n' ? 'selected' : '' ?>>Prefiro não informar</option>
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="form-group col-xs-6">
                  <label for="obs">E-mail</label>
                  <input type="email" class="form-control" id="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" name="email" placeholder="">
                </div>
                <div class="form-group col-xs-6">
                  <label for="valor">Telefone</label>
                  <input type="tel" min="0" class="form-control" id="telefone" value="<?php echo isset($telefone) ? htmlspecialchars($telefone) : ''; ?>" name="telefone">
                </div>
              </div>

              <div class="row">
                <div class="form-group col-xs-6">
                  <label for="pessoa">Contribuinte</label>
                  <select class="form-control" name="contribuinte" id="contribuinte">
                    <option value="mensal">Mensal</option>
                    <option value="bimestral">Bimestral</option>
                    <option value="trimestral">Trimestral</option>
                    <option value="semestral">Semestral</option>
                    <option value="casual">Casual (avulso)</option>
                    <option value="si">Sem informação</option>
                  </select>
                </div>
                <div class="form-group col-xs-6">
                  <label for="valor">Data de nascimento</label>
                  <input type="date" class="form-control" id="data_nasc" value="<?php echo isset($data_nasc) ? htmlspecialchars($data_nasc) : ''; ?>" name="data_nasc" min="1900-01-01" max="<?= date('Y-m-d') ?>">
                </div>
              </div>
              <div class="row">
                <div class="form-group col-xs-6">
                  <label for="pessoa">Status</label>
                  <select class="form-control" name="status" id="status" required>
                    <option value="" disabled>Selecionar Status</option>
                    <?php
                    $stmt_status = $conexao->prepare("SELECT id_sociostatus, status FROM socio_status ORDER BY id_sociostatus");
                    $stmt_status->execute();
                    $statuses = $stmt_status->get_result();
                    while ($row_status = $statuses->fetch_assoc()) {
                      $selected = ($row_status['id_sociostatus'] == $status) ? 'selected' : '';
                      echo "<option value=" . htmlspecialchars($row_status['id_sociostatus']) . " $selected>" . htmlspecialchars($row_status['status']) . "</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group col-xs-6" style="margin-top: 1.8em;">
                  <div class="form-check">
                    <label class="form-check-label" for="auto_status_contribuicoes">
                      <input type="checkbox" class="form-check-input" id="auto_status_contribuicoes" name="auto_status_contribuicoes" value="1" <?php echo $auto_status_contribuicoes ? 'checked' : ''; ?>>
                      Atualizar status com base nas contribuições do sistema
                    </label>
                  </div>
                </div>
                <div class="form-group col-xs-6">
                  <label><input type="checkbox" id="auto_renovation" name="auto_renovation" value="1" <?php echo $auto_renovation ? 'checked' : ''; ?>> Renovar carnê automaticamente ao término</label>
                </div>
              </div>
              <div class="row">
                <div class="form-group col-xs-6">
                  <label for="valor">Data referência (ínicio contribuição)</label>
                  <input type="date" class="form-control" id="data_referencia" name="data_referencia" value="<?php echo isset($data_referencia) ? htmlspecialchars($data_referencia) : ''; ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group col-xs-6">
                  <label for="valor">Valor/período em R$</label>
                  <input type="number" class="form-control" id="valor_periodo" name="valor_periodo" value="<?php echo isset($valor_periodo) ? htmlspecialchars($valor_periodo) : ''; ?>" min="0" step="0.01">
                </div>
              </div>
              <div class="row">
                <div class="form-group col-xs-12">
                  <label for="valor">Tipo de contribuição</label>
                  <select class="form-control" name="tipo_contribuicao" id="tipo_contribuicao">
                    <option value="1">Boleto</option>
                    <option value="2">Cartão de crédito</option>
                    <option value="3">Outros</option>
                  </select>
                </div>
              </div>
              <div class="row">
                <div style="margin-bottom:  1em" class="form-group col-xs-12 mb-2">
                  <label for="valor">Grupos</label>
                  <a onclick="adicionar_tag()">
                    <i class="fas fa-plus w3-xlarge" style="margin-top: 0.75vw"></i>
                  </a>
                  <select class="form-control" name="tags[]" id="tags" multiple size="6">
                    <?php
                    $tags = mysqli_query($conexao, "SELECT * FROM socio_tag");
                    while ($row = $tags->fetch_array(MYSQLI_NUM)) {
                      $selected = in_array((int) $row[0], $tagsSelecionadas, true) ? ' selected' : '';
                      echo ('<option value="' . htmlspecialchars($row[0]) . '"' . $selected . '>' . htmlspecialchars($row[1]) . '</option>');
                    }

                    ?>
                  </select>
                </div>
              </div>

              <div class="box box-info endereco">
                <div class="box-header with-border">
                  <h3 class="box-title">Endereço</h3>
                </div>
                <div class="box-body">
                  <div class="row">
                    <div class="form-group mb-2 col-xs-6">
                      <label for="cep">CEP</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" id="cep" class="form-control" value="<?php echo isset($cep) ? htmlspecialchars($cep) : ''; ?>" placeholder="">
                      </div>
                      <div class="status_cep col-xs-12"></div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="form-group mb-2 col-xs-8">
                      <label for="rua">Rua</label>
                      <input type="text" class="form-control" id="rua" name="rua" value="<?php echo isset($logradouro) ? htmlspecialchars($logradouro) : ''; ?>" placeholder="">
                    </div>
                    <div class="form-group col-xs-4">
                      <label for="data_corte">Número</label>
                      <input type="text" class="form-control" id="numero" name="numero" value="<?php echo isset($numero) ? htmlspecialchars($numero) : ''; ?>" placeholder="">
                    </div>
                  </div>
                  <div class="row">
                    <div class="form-group mb-2 col-xs-6">
                      <label for="nome_cliente">Complemento</label>
                      <input type="text" class="form-control" id="complemento" name="complemento" value="<?php echo isset($complemento) ? htmlspecialchars($complemento) : ''; ?>" placeholder="">
                    </div>
                    <div class="form-group col-xs-6">
                      <label for="data_corte">Bairro</label>
                      <input type="text" class="form-control" id="bairro" name="bairro" value="<?php echo isset($bairro) ? htmlspecialchars($bairro) : ''; ?>" placeholder="">
                    </div>
                  </div>
                  <div class="row">
                    <div class="form-group mb-2 col-xs-6">
                      <label for="nome_cliente">Estado</label>
                      <input type="text" class="form-control" id="estado" name="estado" value="<?php echo isset($estado) ? htmlspecialchars($estado) : ''; ?>" placeholder="">
                    </div>
                    <div class="form-group col-xs-6">
                      <label for="data_corte">Cidade</label>
                      <input type="text" class="form-control" id="cidade" name="cidade" value="<?php echo isset($cidade) ? htmlspecialchars($cidade) : ''; ?>" placeholder="">
                    </div>
                  </div>
                  <div class="pull-right">
                    <a href="./" id="btn_reset" type="reset" class="btn btn-danger">Cancelar</a>
                    <button type="submit" class="btn btn-primary btn_salvar_socio">Salvar sócio</button>
                  </div>
                </div>
                <!-- /.box-body -->
              </div>
              <!-- /.box -->
          </div>
        </div>
        <!-- end: page -->
    </section>
  </div>
</section>
</body>
<script>
  var sociotipo = <?php echo htmlspecialchars($socio_tipo); ?>;
  var status = <?php echo htmlspecialchars($status); ?>;

  var tagsSelecionadas = <?php echo json_encode($tagsSelecionadas); ?>;
  $("#tags").val(tagsSelecionadas);

  $("#status").val(status);
  if (status == 4) {
    $("#contribuinte").val("si");
  }

  switch (sociotipo) {
    case 0:
    case 1:
    case 20:
    case 21:
    case 40:
    case 41:
      $("#contribuinte").val("casual");
      break;
    case 2:
    case 3:
    case 22:
    case 23:
    case 42:
    case 43:
      $("#contribuinte").val("mensal");
      break;
    case 6:
    case 7:
    case 24:
    case 25:
    case 44:
    case 45:
      $("#contribuinte").val("bimestral");
      break;
    case 8:
    case 9:
    case 26:
    case 27:
    case 46:
    case 47:
      $("#contribuinte").val("trimestral");
      break;
    case 10:
    case 11:
    case 28:
    case 29:
    case 48:
    case 49:
      $("#contribuinte").val("semestral");
      break;
    default:
      $("#contribuinte").val("si");
      break;
  }

  if (sociotipo >= 0 && sociotipo <= 13) {
    console.log("boleto");
  } else if (sociotipo >= 10 && sociotipo <= 31) {
    $("#tipo_contribuicao").val("2");
    console.log("cartão");
  } else {
    $("#tipo_contribuicao").val("3");
    console.log("outro");
  }
</script>
