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

$id_funcionario = filter_input(INPUT_POST, 'id_funcionario', FILTER_VALIDATE_INT);
$redirectCadastro = 'cadastro_dependente_pessoa_nova.php?id_funcionario=' . urlencode((string)$id_funcionario);

function redirectNovoDependenteError(string $message, string $field = 'global'): void
{
    global $redirectCadastro;
    setSessionFormData($_POST);
    setSessionFormErrors([$field => $message]);
    setSessionMsg($message, 'err');
    header("Location: $redirectCadastro");
    exit();
}

if (!$id_funcionario || $id_funcionario < 1) {
    redirectNovoDependenteError('O id do funcionário informado não é válido.');
}
 
// Pessoa

$nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
$sobrenome = filter_input(INPUT_POST, 'sobrenome', FILTER_SANITIZE_SPECIAL_CHARS);
$sexo = filter_input(INPUT_POST, 'sexo', FILTER_SANITIZE_SPECIAL_CHARS);
$telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$data_nascimento = filter_input(INPUT_POST, 'nascimento', FILTER_SANITIZE_SPECIAL_CHARS);
$id_parentesco = filter_input(INPUT_POST, 'id_parentesco', FILTER_VALIDATE_INT);
$cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);
$registro_geral = filter_input(INPUT_POST, 'rg', FILTER_SANITIZE_SPECIAL_CHARS);
$orgao_emissor = filter_input(INPUT_POST, 'orgao_emissor', FILTER_SANITIZE_SPECIAL_CHARS);
$data_expedicao = filter_input(INPUT_POST, 'data_expedicao', FILTER_SANITIZE_SPECIAL_CHARS);

try {
    Util::validarNomePessoaOuLancar($nome, 'nome', 400);
    Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 400);
} catch (InvalidArgumentException $e) {
    setSessionFormErrorFromMessage($e->getMessage());
    redirectNovoDependenteError($e->getMessage(), getSessionFormErrors(false) ? array_key_first(getSessionFormErrors(false)) : 'global');
}

if (!$cpf || !Util::validarCPF($cpf)) {
    redirectNovoDependenteError('O CPF informado não é válido.', 'cpf');
}

if (!Util::validarGenero($sexo)) {
    redirectNovoDependenteError('O gênero informado não é válido.', 'sexo');
}

if (!$telefone || !Util::validarTelefone($telefone)) {
    redirectNovoDependenteError('O telefone informado não é válido.', 'telefone');
}

if (!$id_parentesco || $id_parentesco < 1) {
    redirectNovoDependenteError('O parentesco informado não é válido.', 'id_parentesco');
}

if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectNovoDependenteError('Informe um e-mail válido.', 'email');
}
if (!$data_nascimento || !Util::validarData($data_nascimento) || $data_nascimento > date('Y-m-d')) {
    redirectNovoDependenteError('Data de nascimento inválida.', 'nascimento');
}
if ($data_expedicao && (!Util::validarData($data_expedicao) || $data_expedicao > date('Y-m-d')
    || ($data_nascimento && $data_expedicao <= $data_nascimento))) {
    redirectNovoDependenteError('Data de expedição inválida.', 'data_expedicao');
}

require_once '../../dao/ParentescoDAO.php';
if (!$id_parentesco || !(new ParentescoDAO($pdo))->buscarParentescoPorId($id_parentesco)) {
    redirectNovoDependenteError('Selecione um parentesco válido.', 'id_parentesco');
}

try {
    $titular = $pdo->prepare('SELECT id_pessoa FROM funcionario WHERE id_funcionario = ?');
    $titular->execute([$id_funcionario]);
    $idTitular = $titular->fetchColumn();
    if (!$idTitular) {
        redirectNovoDependenteError('O funcionário informado não foi encontrado.');
    }
    $busca = $pdo->prepare("SELECT id_pessoa FROM pessoa
        WHERE REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?");
    $busca->execute([preg_replace('/\D/', '', (string)$cpf)]);
    $id_pessoa = $cpf ? $busca->fetchColumn() : null;
    if ($id_pessoa) {
        redirectNovoDependenteError('CPF já cadastrado. Utilize o cadastro de pessoa existente.', 'cpf');
    }

    $pdo->beginTransaction();
    $pessoa = $pdo->prepare('INSERT INTO pessoa
        (cpf, nome, sobrenome, sexo, email, telefone, data_nascimento, registro_geral, orgao_emissor, data_expedicao)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $pessoa->execute([$cpf, $nome, $sobrenome, $sexo, $email, $telefone, $data_nascimento ?: null,
        $registro_geral, $orgao_emissor, $data_expedicao ?: null]);
    $id_pessoa = (int)$pdo->lastInsertId();
    $vinculo = $pdo->prepare('INSERT INTO funcionario_dependentes (id_funcionario, id_pessoa, id_parentesco) VALUES (?, ?, ?)');
    $vinculo->execute([$id_funcionario, $id_pessoa, $id_parentesco]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirectNovoDependenteError('Não foi possível cadastrar a pessoa e o vínculo.');
}

header("Location: profile_funcionario.php?id_funcionario=$id_funcionario");
exit;
