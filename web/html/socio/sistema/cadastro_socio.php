<?php
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
//redirecionar o fluxo para uma controladora e apagar o arquivo
if (session_status() === PHP_SESSION_NONE)
    session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    header("Location: ../../../index.php");
    exit;
} else {
    session_regenerate_id();
}

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao($_SESSION['id_pessoa'], 4, 3);

require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Csrf.php';
require_once dirname(__FILE__, 4) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

require("../conexao.php");
require_once dirname(__FILE__, 5) . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'utils' . DIRECTORY_SEPARATOR . 'UuidGenerator.php';
if (!isset($_POST) or empty($_POST)) {
    $data = file_get_contents("php://input");
    $data = json_decode($data, true);
    $_POST = $data;
} else if (is_string($_POST)) {
    $_POST = json_decode($_POST, true);
}

if (!Csrf::validateToken($_POST['csrf_token'])) {
    http_response_code(401);
    exit('Token CSRF inválido ou ausente.');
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

$socio_nome = trim($_REQUEST['socio_nome']);
$socio_sobrenome = trim($_REQUEST['socio_sobrenome']);
$genero = trim($_REQUEST['genero'] ?? '');
$pessoa = trim($_REQUEST['pessoa']);
$contribuinte = trim($_REQUEST['contribuinte']);
$status = trim($_REQUEST['status']);
$email = trim($_REQUEST['email']);
$tags = normalizarTagsSocio($_REQUEST['tags'] ?? $_REQUEST['tag'] ?? []);
$telefone = trim($_REQUEST['telefone']);
$cpf_cnpj = trim($_REQUEST['cpf_cnpj']);
$verificar_documento = boolval(filter_var($_REQUEST['verificar_documento'], FILTER_VALIDATE_BOOLEAN));
$rua = trim($_REQUEST['rua']);
$numero = trim($_REQUEST['numero']);
$complemento = trim($_REQUEST['complemento']);
$bairro = trim($_REQUEST['bairro']);
$estado = trim($_REQUEST['estado']);
$cidade = trim($_REQUEST['cidade']);
$data_nasc = trim($_REQUEST['data_nasc']);
$cep = trim($_REQUEST['cep']);
$data_referencia = trim($_REQUEST['data_referencia']);
$valor_periodo = trim($_REQUEST['valor_periodo']);
$tipo_contribuicao = trim($_REQUEST['tipo_contribuicao']);
$auto_status_contribuicoes = isset($_REQUEST['auto_status_contribuicoes']) && !empty($_REQUEST['auto_status_contribuicoes']) ? 1 : 0;
$auto_renovation = isset($_REQUEST['auto_renovation']) && !empty($_REQUEST['auto_renovation']) ? 1 : 0;

if ($genero !== '' && !Util::validarGenero($genero)) {
    http_response_code(422);
    exit('O gênero informado não é válido.');
}

if (!$socio_nome || empty($socio_nome)) {
    http_response_code(400);
    exit('O nome de um sócio não pode ser vazio.');
}

if (!$socio_sobrenome || empty($socio_sobrenome)) {
    http_response_code(400);
    exit('O sobrenome de um sócio não pode ser vazio.');
}

if ($pessoa !== 'fisica' && $pessoa !== 'juridica') {
    http_response_code(400);
    exit('O tipo de pessoa informado não é válido.');
}

if (!$contribuinte || empty($contribuinte)) {
    http_response_code(400);
    exit('O tipo do contribuinte não pode ser vazio.');
}

if (count($tags) < 1) {
    http_response_code(400);
    exit('Selecione ao menos uma tag válida para o sócio.');
}

if ($verificar_documento && (!$cpf_cnpj || empty($cpf_cnpj))) { //posteriormente adicionar validações de formato
    http_response_code(400);
    exit('Um cpf/cpnj não pode ser vazio.');
}

// Data de nascimento (opcional)
if (empty($data_nasc)) {
    $data_nasc = null;
} elseif (!Util::validarData($data_nasc)) {
    http_response_code(400);
    exit('A data de nascimento informada é inválida.');
}

// Data de referência (obrigatória)
if (empty($data_referencia)) {
    http_response_code(400);
    exit('A data de referência não pode ser vazia.');
}

if (!Util::validarData($data_referencia)) {
    http_response_code(400);
    exit('A data de referência informada é inválida.');
}

// Regra de negócio
if ($data_nasc !== null && $data_referencia < $data_nasc) {
    http_response_code(400);
    exit('A data de referência não pode ser anterior à data de nascimento.');
}

if (!$valor_periodo || !is_numeric($valor_periodo) || $valor_periodo <= 0) {
    http_response_code(400);
    exit('O valor de doação durante determinado perído deve ser um número com valor maior que 0.');
}

if (!$tipo_contribuicao || !is_numeric($tipo_contribuicao) || $tipo_contribuicao < 1) {
    http_response_code(400);
    exit('O tipo da contribuição deve ter um id maior ou igual a 1.');
}

// si = sem informação

$stmtBuscaSocio = $conexao->prepare("SELECT p.id_pessoa FROM pessoa p JOIN socio s ON(s.id_pessoa=p.id_pessoa) WHERE cpf=?");
$stmtBuscaSocio->bind_param('s', $cpf_cnpj);

if ($stmtBuscaSocio->execute()) {
    $resultado = $stmtBuscaSocio->get_result();
    if ($stmtBuscaSocio->affected_rows > 0) {
        http_response_code(400);
        echo json_encode(['erro' => 'já existe um sócio com esse CPF']);
        exit();
    }
} else {
    http_response_code(500);
    echo json_encode(['erro' => 'erro ao buscar o sócio no banco de dados']);
    exit();
}

// Se uma pessoa foi encontrada e tem um ID válido, usar ela. Caso contrário, criar uma nova

$id_pessoa = null;

if ($verificar_documento) {
    // Trecho 1
    $stmtBuscaPessoa = $conexao->prepare("SELECT id_pessoa FROM pessoa WHERE cpf = ?");
    $stmtBuscaPessoa->bind_param('s', $cpf_cnpj);
    $stmtBuscaPessoa->execute();

    $resultado = $stmtBuscaPessoa->get_result();

    // Trecho 2
    if ($resultado->num_rows > 0) {
        $id_pessoa = $resultado->fetch_assoc()['id_pessoa'];

        // Atualizar e-mail da pessoa
        $stmtEmail = $conexao->prepare("UPDATE pessoa SET email = ?, sexo = COALESCE(NULLIF(?, ''), sexo) WHERE id_pessoa = ?");
        $stmtEmail->bind_param('ssi', $email, $genero, $id_pessoa);

        if (!$stmtEmail->execute()) {
            http_response_code(500);
            echo json_encode([
                'erro' => 'Erro ao atualizar o email da pessoa no banco de dados'
            ]);
            exit();
        }
    }
}

// Trecho 3
// Executa se:
// - não for verificar documento; OU
// - for verificar documento, mas a pessoa não existir.
if (!$verificar_documento || $id_pessoa === null) {

    $cpf_cnpj = $verificar_documento ? $cpf_cnpj : null;

    $stmt = $conexao->prepare("
        INSERT INTO pessoa (
            cpf,
            nome,
            sobrenome,
            telefone,
            email,
            sexo,
            data_nascimento,
            cep,
            estado,
            cidade,
            bairro,
            logradouro,
            numero_endereco,
            complemento
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        'ssssssssssssss',
        $cpf_cnpj,
        $socio_nome,
        $socio_sobrenome,
        $telefone,
        $email,
        $genero,
        $data_nasc,
        $cep,
        $estado,
        $cidade,
        $bairro,
        $rua,
        $numero,
        $complemento
    );

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            'erro' => 'Erro ao inserir pessoa no banco de dados'
        ]);
        exit();
    }

    $id_pessoa = mysqli_insert_id($conexao);
}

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

$uuidBinary = \api\utils\UuidGenerator::generateBinary();
$stmt2 = $conexao->prepare("INSERT INTO socio (id_pessoa, id_sociostatus, id_sociotipo, valor_periodo, data_referencia, auto_status_contribuicoes, auto_renovation, uuid) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt2->bind_param('iiidsiis', $id_pessoa, $status, $id_sociotipo, $valor_periodo, $data_referencia, $auto_status_contribuicoes, $auto_renovation, $uuidBinary);
$stmt2->execute();

if ($stmt2->affected_rows > 0) {
    $id_socio = mysqli_insert_id($conexao);
    $stmtTag = $conexao->prepare("INSERT INTO socio_has_tag (id_socio, id_sociotag) VALUES (?, ?)");

    if (!$stmtTag) {
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao preparar o vínculo das tags do sócio']);
        exit();
    }

    $cadastrado = true;
    foreach ($tags as $tagId) {
        $stmtTag->bind_param('ii', $id_socio, $tagId);
        if (!$stmtTag->execute()) {
            $cadastrado = false;
            break;
        }
    }

    $stmtTag->close();
}

// Fechar statements conforme necessário
if (isset($stmt)) {
    $stmt->close();
}
if (isset($stmt2)) {
    $stmt2->close();
}

echo (json_encode($cadastrado));
