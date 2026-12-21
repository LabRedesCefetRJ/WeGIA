<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require("../conexao.php");

if (session_status() === PHP_SESSION_NONE)
    session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    header("Location: ../../../index.php");
    exit();
} else {
    session_regenerate_id(true);
}

$id_pessoa = filter_var($_SESSION['id_pessoa'], FILTER_SANITIZE_NUMBER_INT);

if (!$id_pessoa || $id_pessoa < 1) {
    http_response_code(412);
    echo json_encode(['erro' => 'O id do funcionário não é válido.']);
    exit();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($id_pessoa, 4, 7);
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

if (!isset($_POST) or empty($_POST)) {
    $data = file_get_contents("php://input");
    $data = json_decode($data, true);
    $_POST = $data;
} else if (is_string($_POST)) {
    $_POST = json_decode($_POST, true);
}
$cadastrado =  false;

function normalizarTagsSocio($tagsBrutas): array
{
    if (!is_array($tagsBrutas)) {
        $tagsBrutas = [$tagsBrutas];
    }

    $tags = [];

    foreach ($tagsBrutas as $tag) {
        if ($tag === null || $tag === '' || $tag === 'none') {
            continue;
        }

        if (!is_numeric($tag) || (int) $tag < 1) {
            continue;
        }

        $tagId = (int) $tag;
        $tags[$tagId] = $tagId;
    }

    return array_values($tags);
}

extract($_REQUEST);
if (!isset($data_nasc)) {
    $data_nasc = null;
}

if (!isset($contribuinte)) {
    $contribuinte = null;
}

if (!isset($auto_status_contribuicoes) || empty($auto_status_contribuicoes)) {
    $auto_status_contribuicoes = 0;
} else {
    $auto_status_contribuicoes = 1;
}
$auto_renovation = isset($_REQUEST['auto_renovation']) ? (int) (bool) $_REQUEST['auto_renovation'] : null;

// Data de nascimento (opcional)
if (empty($data_nasc)) {
    $data_nasc = null;
} elseif (!Util::validarData($data_nasc)) {
    http_response_code(400);
    echo json_encode(['erro' => 'A data de nascimento informada é inválida.']);
    exit();
}

// Data de referência (obrigatória)
if (empty($data_referencia)) {
    http_response_code(400);
    echo json_encode(['erro' => 'A data de referência não pode ser vazia.']);
    exit();
}

if (!Util::validarData($data_referencia)) {
    http_response_code(400);
    echo json_encode(['erro' => 'A data de referência informada é inválida.']);
    exit();
}

// Regra de negócio
if ($data_nasc !== null && $data_referencia < $data_nasc) {
    http_response_code(400);
    echo json_encode(['erro' => 'A data de referência não pode ser anterior à data de nascimento.']);
    exit();
}


if (!isset($valor_periodo) or ($valor_periodo == null) or ($valor_periodo == "") or empty($valor_periodo) or ($valor_periodo == "imp")) {
    $valor_periodo = null;
} else $valor_periodo = $valor_periodo;

$tags = normalizarTagsSocio($_REQUEST['tags'] ?? $_REQUEST['tag'] ?? []);

if (count($tags) < 1) {
    http_response_code(400);
    echo json_encode(['erro' => 'Selecione ao menos uma tag válida para o sócio']);
    exit();
}

$sqlBuscaIdPessoa = "SELECT id_pessoa FROM socio WHERE id_socio = ?";

$stmt = mysqli_prepare($conexao, $sqlBuscaIdPessoa);
$stmt->bind_param('s', $id_socio);

if ($stmt->execute()) {
    $resultado = $stmt->get_result();
    if ($resultado) {
        $id_pessoa = $resultado->fetch_assoc()['id_pessoa'];
    }
} else {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro no servidor']);
    exit();
}

$sqlUpdatePessoa = "UPDATE pessoa 
                    SET cpf = ?, 
                        nome = ?,
                        sobrenome = ?,
                        sexo = ?,
                        telefone = ?, 
                        email = ?, 
                        data_nascimento = ?, 
                        cep = ?, 
                        estado = ?, 
                        cidade = ?, 
                        bairro = ?, 
                        logradouro = ?, 
                        numero_endereco = ?, 
                        complemento = ? 
                    WHERE id_pessoa = ?";

$stmt = mysqli_prepare($conexao, $sqlUpdatePessoa);

//sanitização das entradas
$verificar_documento = boolval(filter_var($_REQUEST['verificar_documento'], FILTER_VALIDATE_BOOLEAN));
$cpf_cnpj = $verificar_documento || $cpf_cnpj ? filter_var($cpf_cnpj, FILTER_SANITIZE_SPECIAL_CHARS) : null;
$socio_nome = filter_var($socio_nome, FILTER_SANITIZE_SPECIAL_CHARS);
$socio_sobrenome = filter_var($socio_sobrenome, FILTER_SANITIZE_SPECIAL_CHARS);
$genero = filter_var($_REQUEST['genero'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
if ($genero !== '' && !Util::validarGenero($genero)) {
    http_response_code(422);
    echo json_encode(['erro' => 'O gênero informado não é válido.']);
    exit();
}
$telefone = filter_var($telefone, FILTER_SANITIZE_SPECIAL_CHARS);
$email = filter_var($email, FILTER_SANITIZE_EMAIL);
$cep = filter_var($cep, FILTER_SANITIZE_SPECIAL_CHARS);
$estado = filter_var($estado, FILTER_SANITIZE_SPECIAL_CHARS);
$cidade = filter_var($cidade, FILTER_SANITIZE_SPECIAL_CHARS);
$bairro = filter_var($bairro, FILTER_SANITIZE_SPECIAL_CHARS);
$rua = filter_var($rua, FILTER_SANITIZE_SPECIAL_CHARS);
$numero = filter_var($numero, FILTER_SANITIZE_SPECIAL_CHARS);
$complemento = filter_var($complemento, FILTER_SANITIZE_SPECIAL_CHARS);
$id_pessoa = filter_var($id_pessoa, FILTER_SANITIZE_NUMBER_INT);

if ($stmt) {
    // Bind dos parâmetros (tipos: 's' para string, 'i' para inteiro, 'd' para float/double)
    $stmt->bind_param(
        'sssssssssssssssi',
        $cpf_cnpj,
        $socio_nome,
        $socio_sobrenome,
        $genero,
        $telefone,
        $email,
        $data_nasc,
        $cep,
        $estado,
        $cidade,
        $bairro,
        $rua,
        $numero,
        $complemento,
        $id_pessoa
    );

    // Executa o statement
    if ($stmt->execute()) {
        switch ($pessoa) {
            case "juridica":
                if ($contribuinte == "mensal") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 23;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 43;
                    } else {
                        $id_sociotipo = 3;
                    }
                } else if ($contribuinte == "casual") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 21;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 41;
                    } else {
                        $id_sociotipo = 1;
                    }
                } else if ($contribuinte == "bimestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 25;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 45;
                    } else {
                        $id_sociotipo = 7;
                    }
                } else if ($contribuinte == "trimestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 27;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 47;
                    } else {
                        $id_sociotipo = 9;
                    }
                } else if ($contribuinte == "semestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 29;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 49;
                    } else {
                        $id_sociotipo = 11;
                    }
                }

                if ($contribuinte == null || $contribuinte == "si" || $contribuinte == "") {
                    $id_sociotipo = 5;
                }
                break;

            case "fisica":
                if ($contribuinte == "mensal") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 22;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 42;
                    } else {
                        $id_sociotipo = 2;
                    }
                } else if ($contribuinte == "casual") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 20;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 40;
                    } else {
                        $id_sociotipo = 0;
                    }
                } else if ($contribuinte == "bimestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 24;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 44;
                    } else {
                        $id_sociotipo = 6;
                    }
                } else if ($contribuinte == "trimestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 26;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 46;
                    } else {
                        $id_sociotipo = 8;
                    }
                } else if ($contribuinte == "semestral") {
                    if ($tipo_contribuicao == 2) {
                        $id_sociotipo = 28;
                    } else if ($tipo_contribuicao == 3) {
                        $id_sociotipo = 48;
                    } else {
                        $id_sociotipo = 10;
                    }
                }


                if ($contribuinte == null || $contribuinte == "si" || $contribuinte == "") {
                    $id_sociotipo = 4;
                }
                break;
        }
        $sqlUpdateSocio = "UPDATE socio 
                   SET id_sociostatus = ?, 
                       id_sociotipo = ?,  
                       data_referencia = ?, 
                       valor_periodo = ?, 
                       auto_status_contribuicoes = ?,
                       auto_renovation = COALESCE(?, auto_renovation)
                   WHERE id_socio = ?";

        $stmt = mysqli_prepare($conexao, $sqlUpdateSocio);

        $status = filter_var($status, FILTER_VALIDATE_INT);
        $auto_status_contribuicoes = filter_var($auto_status_contribuicoes, FILTER_VALIDATE_INT);
        $data_referencia = filter_var($data_referencia, FILTER_SANITIZE_SPECIAL_CHARS);
        $valor_periodo = filter_var($valor_periodo, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $id_socio = filter_var($id_socio, FILTER_SANITIZE_NUMBER_INT);

        if ($stmt) {
            // Bind dos parâmetros
            $stmt->bind_param(
                'iisdiii',
                $status,               // Inteiro (id_sociostatus)
                $id_sociotipo,         // Inteiro (id_sociotipo)
                $data_referencia,      // String (data_referencia)
                $valor_periodo,        // Double (valor_periodo)
                $auto_status_contribuicoes, // Inteiro (auto_status_contribuicoes)
                $auto_renovation,
                $id_socio              // Inteiro (id_socio)
            );

            // Executa o statement
            if ($stmt->execute()) {
                $stmtDeleteTags = $conexao->prepare("DELETE FROM socio_has_tag WHERE id_socio = ?");
                $stmtDeleteTags->bind_param('i', $id_socio);

                if ($stmtDeleteTags->execute()) {
                    $stmtInsertTag = $conexao->prepare("INSERT INTO socio_has_tag (id_socio, id_sociotag) VALUES (?, ?)");

                    if ($stmtInsertTag) {
                        $cadastrado = true;
                        foreach ($tags as $tagId) {
                            $stmtInsertTag->bind_param('ii', $id_socio, $tagId);
                            if (!$stmtInsertTag->execute()) {
                                $cadastrado = false;
                                break;
                            }
                        }
                        $stmtInsertTag->close();
                    }
                }

                $stmtDeleteTags->close();
            }
        }
    }

    // Fecha o statement
    $stmt->close();
}

echo json_encode($cadastrado);
