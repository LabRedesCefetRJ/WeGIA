<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
Util::definirFusoHorario();
//Refatorar para MVC
if (session_status() === PHP_SESSION_NONE)
    session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);
require_once '../../dao/Conexao.php';

$id = filter_input(INPUT_GET, 'id_pessoa', FILTER_VALIDATE_INT);
$idatendido_familiares = filter_input(INPUT_GET, 'idatendido_familiares', FILTER_VALIDATE_INT);

$nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
$sobrenome = filter_input(INPUT_POST, 'sobrenomeForm', FILTER_SANITIZE_SPECIAL_CHARS);
$sexo = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_SPECIAL_CHARS);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

$telefone = filter_input(
    INPUT_POST,
    'telefone',
    FILTER_UNSAFE_RAW
);

$data_nascimento = filter_input(
    INPUT_POST,
    'nascimento',
    FILTER_SANITIZE_SPECIAL_CHARS
);


require_once '../../dao/ParentescoDAO.php';
$idParentesco = filter_input(INPUT_POST, 'id_parentesco', FILTER_VALIDATE_INT);
$pdo = Conexao::connect();
define("ALTERAR_INFO_PESSOAL", "UPDATE pessoa p JOIN atendido_familiares v ON v.id_pessoa = p.id_pessoa
        SET nome=:nome, sobrenome=:sobrenome, sexo=:sexo, data_nascimento=:data_nascimento, email=:email, telefone=:telefone, v.id_parentesco=:id_parentesco
        WHERE p.id_pessoa = :id AND v.id_familiar = :vinculo");

if (!$id || !is_numeric($id)) {
    $_SESSION['msg'] = 'Erro, o valor do id fornecido para uma pessoa não é válido.';
    $_SESSION['tipo'] = 'error';
    header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
    exit();
}

if (!$idatendido_familiares || !is_numeric($idatendido_familiares)) {
    $_SESSION['msg'] = 'Erro, o valor do id fornecido para um familiar não é válido.';
    $_SESSION['tipo'] = 'error';
    header("Location: ../home.php");
    exit();
}

if (!$nome || empty($nome) || !$sobrenome || empty($sobrenome)) {
    $_SESSION['msg'] = 'Erro, as informações de nome e sobrenome estão faltando.';
    $_SESSION['tipo'] = 'error';
    header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
    exit();
}

try {
    if (!$idParentesco || !(new ParentescoDAO($pdo))->buscarParentescoPorId($idParentesco)) {
        throw new InvalidArgumentException('Selecione um parentesco válido.');
    }
    Util::validarNomePessoaOuLancar($nome, 'nome', 400);
    Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 400);
} catch (InvalidArgumentException $e) {
    $_SESSION['msg'] = $e->getMessage();
    $_SESSION['tipo'] = 'error';
    header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
    exit();
}

if (!Util::validarGenero($sexo)) {
    $_SESSION['msg'] = 'Erro, a opção de gênero fornecida não é válida.';
    $_SESSION['tipo'] = 'error';
    header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
    exit();
}

if (!empty($email)) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['msg'] = 'Erro, o e-mail fornecido não está em um formato válido.';
        $_SESSION['tipo'] = 'error';
        header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
        exit();
    }
    $email = mb_strtolower($email, 'UTF-8');
} else {
    $email = null;
}

if (!$telefone || empty($telefone)) {
    $telefone = '';
} else {
    $telefone = Util::validarTelefone($telefone);

    if (!$telefone) {
        $_SESSION['msg'] = 'Erro, o telefone fornecido não está em um formato válido.';
        $_SESSION['tipo'] = 'error';
        header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
        exit();
    }
}

if (!$data_nascimento || empty($data_nascimento)) {
    $data_nascimento = null;
} else {
    try {
        if (!Util::validarData($data_nascimento) || $data_nascimento > date('Y-m-d')) {
            throw new InvalidArgumentException('Data de nascimento inválida.');
        }
    } catch (Exception $e) {
        $_SESSION['msg'] = 'Erro, a data de nascimento fornecida não está em um formato válido.';
        $_SESSION['tipo'] = 'error';
        header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
        exit();
    }
}

if ($data_nascimento && $id) {
    try {

        // Buscar data de expedição atual da pessoa
        $sql_expedicao = "SELECT data_expedicao FROM pessoa WHERE id_pessoa = :id_pessoa";
        $stmt_expedicao = $pdo->prepare($sql_expedicao);
        $stmt_expedicao->bindParam(':id_pessoa', $id);
        $stmt_expedicao->execute();
        $pessoa_doc = $stmt_expedicao->fetch(PDO::FETCH_ASSOC);

        // Só valida se existe data de expedição no banco
        if ($pessoa_doc && $pessoa_doc['data_expedicao']) {
            $data_nascimento_obj = new DateTime($data_nascimento);
            $data_expedicao_obj = new DateTime($pessoa_doc['data_expedicao']);

            if ($data_nascimento_obj >= $data_expedicao_obj) {
                $_SESSION['msg'] = 'A data de nascimento não pode ser posterior ou igual à data de expedição do documento!';
                $_SESSION['tipo'] = 'error';
                header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
                exit();
            }
        }
        // Se não existe data de expedição no banco, permite a alteração sem validação
    } catch (PDOException $e) {
        $_SESSION['msg'] = "Erro ao consultar o banco de dados para verificação das datas de nascimento e expedição.";
        $_SESSION['tipo'] = 'error';
        header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
        exit();
    }
}

try {
    $pessoa = $pdo->prepare(ALTERAR_INFO_PESSOAL);
    $pessoa->bindValue(":vinculo", $idatendido_familiares, PDO::PARAM_INT);
    $pessoa->bindValue(":id", $id);
    $pessoa->bindValue(":nome", $nome);
    $pessoa->bindValue(":sobrenome", $sobrenome);
    $pessoa->bindValue(":sexo", $sexo);
    $pessoa->bindValue(":email", $email);
    $pessoa->bindValue(":telefone", $telefone);
    $pessoa->bindValue(":data_nascimento", $data_nascimento);
    $pessoa->bindValue(":id_parentesco", $idParentesco, PDO::PARAM_INT);
    $pessoa->execute();
} catch (PDOException $th) {
    if ($th->getCode() == 23000) {
        $_SESSION['msg'] = "Erro: Dados duplicados ou inválidos.";
    } else {
        $_SESSION['msg'] = "Erro ao atualizar as informações.";
    }
    $_SESSION['tipo'] = "error";
    header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
    exit();
}

header("Location: profile_familiar.php?id_dependente=$idatendido_familiares");
exit;
