<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit();
}else{
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);
require_once '../../dao/Conexao.php';
$pdo = Conexao::connect();

// Pessoa
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'geral' . DIRECTORY_SEPARATOR . 'msg.php';

$cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);
$id_parentesco = filter_input(INPUT_POST, 'id_parentesco', FILTER_VALIDATE_INT);
$idatendido = filter_input(INPUT_POST, 'idatendido', FILTER_VALIDATE_INT);

$redirectProfile = "Profile_Atendido.php?idatendido=" . urlencode((string)$idatendido);

function redirectFamiliarError(string $message, string $field = 'global'): void
{
    global $redirectProfile;
    setSessionFormData($_POST);
    setSessionFormErrors([$field => $message]);
    setSessionOpenModal('depFormModal');
    setSessionMsg($message, 'err');
    header("Location: $redirectProfile");
    exit();
}

$util = new Util();
if($cpf && !$util->validarCPF($cpf)){
    redirectFamiliarError('O CPF informado não é válido.', 'cpf');
}

if(!$id_parentesco || $id_parentesco < 1){
    redirectFamiliarError('O parentesco informado não é válido.', 'id_parentesco');
}

if(!$idatendido || $idatendido < 1){
    redirectFamiliarError('O id do atendido não é válido.');
}

require_once '../../dao/ParentescoDAO.php';
if (!$id_parentesco || !(new ParentescoDAO($pdo))->buscarParentescoPorId($id_parentesco)) {
    redirectFamiliarError('Selecione um parentesco válido.', 'id_parentesco');
}

try {
    $titular = $pdo->prepare('SELECT pessoa_id_pessoa FROM atendido WHERE idatendido = ?');
    $titular->execute([$idatendido]);
    $idTitular = $titular->fetchColumn();
    if (!$idTitular) {
        redirectFamiliarError('O atendido informado não foi encontrado.');
    }
    $busca = $pdo->prepare("SELECT id_pessoa FROM pessoa
        WHERE REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?");
    $busca->execute([preg_replace('/\D/', '', (string)$cpf)]);
    $id_pessoa = $cpf ? $busca->fetchColumn() : null;
    if (!$id_pessoa) {
        $_SESSION['cpf_digitado'] = $cpf;
        $_SESSION['parentesco_previo'] = $id_parentesco;
        header("Location: cadastro_atendido_parentesco_pessoa_nova.php?idatendido=$idatendido");
        exit();
    }
    if ((int)$id_pessoa === (int)$idTitular) {
        redirectFamiliarError('Você está adicionando o CPF do próprio atendido.', 'cpf');
    }

    $pdo->beginTransaction();
    $titular = $pdo->prepare('SELECT pessoa_id_pessoa FROM atendido WHERE idatendido = ? FOR UPDATE');
    $titular->execute([$idatendido]);
    if ($titular->fetchColumn() !== $idTitular) {
        throw new RuntimeException('Atendido alterado durante o cadastro.');
    }
    $duplicado = $pdo->prepare('SELECT 1 FROM atendido_familiares WHERE id_atendido = ? AND id_pessoa = ?');
    $duplicado->execute([$idatendido, $id_pessoa]);
    if ($duplicado->fetchColumn()) {
        $pdo->rollBack();
        redirectFamiliarError('Essa pessoa já foi cadastrada como familiar deste atendido.', 'cpf');
    }

    $vinculo = $pdo->prepare('INSERT INTO atendido_familiares (id_atendido, id_pessoa, id_parentesco) VALUES (?, ?, ?)');
    $vinculo->execute([$idatendido, $id_pessoa, $id_parentesco]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirectFamiliarError('Não foi possível cadastrar o vínculo.');
}

header("Location: $redirectProfile");
exit;
