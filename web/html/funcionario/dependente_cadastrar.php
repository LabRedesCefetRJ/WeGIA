<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if(session_status() === PHP_SESSION_NONE)
    session_start();

if (!isset($_SESSION["usuario"])){
    header("Location: ../../index.php");
    exit();
}else{
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 11, 7);
require_once '../../dao/Conexao.php';
require_once '../../classes/Util.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'geral' . DIRECTORY_SEPARATOR . 'msg.php';
$pdo = Conexao::connect();

// Pessoa

$cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);
$id_parentesco = filter_input(INPUT_POST, 'id_parentesco', FILTER_VALIDATE_INT);
$id_funcionario = filter_input(INPUT_POST, 'id_funcionario', FILTER_VALIDATE_INT);

$redirectProfile = 'profile_funcionario.php?id_funcionario=' . urlencode((string)$id_funcionario);

function redirectDependenteError(string $message, string $field = 'global'): void
{
    global $redirectProfile;
    setSessionFormData($_POST);
    setSessionFormErrors([$field => $message]);
    setSessionOpenModal('depFormModal');
    setSessionMsg($message, 'err');
    header("Location: $redirectProfile");
    exit();
}

if (!$id_funcionario || $id_funcionario < 1) {
    redirectDependenteError('O id do funcionário informado não é válido.');
}

if (!$id_parentesco || $id_parentesco < 1) {
    redirectDependenteError('O parentesco informado não é válido.', 'id_parentesco');
}

if (!$cpf || !Util::validarCPF($cpf)) {
    redirectDependenteError('O CPF informado não é válido.', 'cpf');
}

require_once '../../dao/ParentescoDAO.php';
if (!$id_parentesco || !(new ParentescoDAO($pdo))->buscarParentescoPorId($id_parentesco)) {
    redirectDependenteError('Selecione um parentesco válido.', 'id_parentesco');
}

try {
    $titular = $pdo->prepare('SELECT id_pessoa FROM funcionario WHERE id_funcionario = ?');
    $titular->execute([$id_funcionario]);
    $idTitular = $titular->fetchColumn();
    if (!$idTitular) {
        redirectDependenteError('O funcionário informado não foi encontrado.');
    }
    $busca = $pdo->prepare("SELECT id_pessoa FROM pessoa
        WHERE REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?");
    $busca->execute([preg_replace('/\D/', '', (string)$cpf)]);
    $id_pessoa = $cpf ? $busca->fetchColumn() : null;
    if (!$id_pessoa) {
        $_SESSION['cpf_digitado'] = $cpf;
        $_SESSION['parentesco_previo'] = $id_parentesco;
        header('Location: cadastro_dependente_pessoa_nova.php?id_funcionario=' . htmlspecialchars($id_funcionario));
        exit();
    }
    if ((int)$id_pessoa === (int)$idTitular) {
        redirectDependenteError('Você está adicionando o CPF do próprio funcionário.', 'cpf');
    }

    $pdo->beginTransaction();
    $titular = $pdo->prepare('SELECT id_pessoa FROM funcionario WHERE id_funcionario = ? FOR UPDATE');
    $titular->execute([$id_funcionario]);
    if ($titular->fetchColumn() !== $idTitular) {
        throw new RuntimeException('Funcionário alterado durante o cadastro.');
    }
    $duplicado = $pdo->prepare('SELECT 1 FROM funcionario_dependentes WHERE id_funcionario = ? AND id_pessoa = ?');
    $duplicado->execute([$id_funcionario, $id_pessoa]);
    if ($duplicado->fetchColumn()) {
        $pdo->rollBack();
        redirectDependenteError('Essa pessoa já foi cadastrada como dependente deste funcionário.', 'cpf');
    }

    $vinculo = $pdo->prepare('INSERT INTO funcionario_dependentes (id_funcionario, id_pessoa, id_parentesco) VALUES (?, ?, ?)');
    $vinculo->execute([$id_funcionario, $id_pessoa, $id_parentesco]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirectDependenteError('Não foi possível cadastrar o vínculo.');
}

header("Location: $redirectProfile");
exit;
