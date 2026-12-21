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
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'geral' . DIRECTORY_SEPARATOR . 'msg.php';

$idatendido = filter_input(INPUT_POST, 'idatendido', FILTER_VALIDATE_INT);
$redirectCadastro = 'cadastro_atendido_parentesco_pessoa_nova.php?idatendido=' . urlencode((string)$idatendido);

function redirectNovoFamiliarError(string $message, string $field = 'global'): void
{
    global $redirectCadastro;
    setSessionFormData($_POST);
    setSessionFormErrors([$field => $message]);
    setSessionMsg($message, 'err');
    header("Location: $redirectCadastro");
    exit();
}

if(!$idatendido || $idatendido < 1){
    redirectNovoFamiliarError('O id do atendido não é válido.');
}

$cpf = filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
$util = new Util();

if($cpf && !$util->validarCPF($cpf)){
    redirectNovoFamiliarError('O CPF informado não é válido.', 'cpf');
}

$nome = filter_input(INPUT_POST, 'nome', FILTER_UNSAFE_RAW);
$sobrenome = filter_input(INPUT_POST, 'sobrenome', FILTER_UNSAFE_RAW);
$sexo = filter_input(INPUT_POST, 'sexo', FILTER_SANITIZE_SPECIAL_CHARS);

try {
    Util::validarNomePessoaOuLancar($nome, 'nome', 400);
    Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 400);
} catch (InvalidArgumentException $e) {
    setSessionFormErrorFromMessage($e->getMessage());
    redirectNovoFamiliarError($e->getMessage(), getSessionFormErrors(false) ? array_key_first(getSessionFormErrors(false)) : 'global');
}

if(!Util::validarGenero($sexo)){
    redirectNovoFamiliarError('O gênero informado não é válido no sistema.', 'sexo');
}

$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_SPECIAL_CHARS);
$telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS);
$data_nascimento = filter_input(INPUT_POST, 'nascimento', FILTER_SANITIZE_SPECIAL_CHARS);
$id_parentesco = filter_input(INPUT_POST, 'id_parentesco', FILTER_VALIDATE_INT);
$registro_geral = filter_input(INPUT_POST, 'rg', FILTER_SANITIZE_SPECIAL_CHARS);
$orgao_emissor = filter_input(INPUT_POST, 'orgao_emissor', FILTER_SANITIZE_SPECIAL_CHARS);
$data_expedicao = filter_input(INPUT_POST, 'data_expedicao', FILTER_SANITIZE_SPECIAL_CHARS);

$cns = trim((string)filter_input(INPUT_POST, 'cns', FILTER_UNSAFE_RAW));
if (!Util::validaCNS($cns)) {
    redirectNovoFamiliarError('O CNS informado não é válido.', 'cns');
}
$cns = preg_replace('/\D/', '', $cns) ?: null;

if ($cpf === '') {
    $cpf = null;
}

if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectNovoFamiliarError('Informe um e-mail válido.', 'email');
}
if ($data_nascimento && (!Util::validarData($data_nascimento) || $data_nascimento > date('Y-m-d'))) {
    redirectNovoFamiliarError('Data de nascimento inválida.', 'nascimento');
}
if ($data_expedicao && (!Util::validarData($data_expedicao) || $data_expedicao > date('Y-m-d')
    || ($data_nascimento && $data_expedicao <= $data_nascimento))) {
    redirectNovoFamiliarError('Data de expedição inválida.', 'data_expedicao');
}

if ($telefone && !Util::validarTelefone($telefone)) {
    redirectNovoFamiliarError('O telefone informado não é válido.', 'telefone');
}

require_once '../../dao/ParentescoDAO.php';
if (!$id_parentesco || !(new ParentescoDAO($pdo))->buscarParentescoPorId($id_parentesco)) {
    redirectNovoFamiliarError('Selecione um parentesco válido.', 'id_parentesco');
}

try {
    $titular = $pdo->prepare('SELECT pessoa_id_pessoa FROM atendido WHERE idatendido = ?');
    $titular->execute([$idatendido]);
    $idTitular = $titular->fetchColumn();
    if (!$idTitular) {
        redirectNovoFamiliarError('O atendido informado não foi encontrado.');
    }
    $busca = $pdo->prepare("SELECT id_pessoa FROM pessoa
        WHERE REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?");
    $busca->execute([preg_replace('/\D/', '', (string)$cpf)]);
    $id_pessoa = $cpf ? $busca->fetchColumn() : null;
    if ($id_pessoa) {
        redirectNovoFamiliarError('CPF já cadastrado. Utilize o cadastro de pessoa existente.', 'cpf');
    }

    $pdo->beginTransaction();
    $pessoa = $pdo->prepare('INSERT INTO pessoa
        (cpf, nome, sobrenome, sexo, email, telefone, data_nascimento, registro_geral, orgao_emissor, data_expedicao, cns)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $pessoa->execute([$cpf, $nome, $sobrenome, $sexo, $email, $telefone, $data_nascimento ?: null,
        $registro_geral, $orgao_emissor, $data_expedicao ?: null, $cns]);
    $id_pessoa = (int)$pdo->lastInsertId();
    $vinculo = $pdo->prepare('INSERT INTO atendido_familiares (id_atendido, id_pessoa, id_parentesco) VALUES (?, ?, ?)');
    $vinculo->execute([$idatendido, $id_pessoa, $id_parentesco]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirectNovoFamiliarError('Não foi possível cadastrar a pessoa e o vínculo.');
}

header("Location: Profile_Atendido.php?idatendido=$idatendido");
exit;
