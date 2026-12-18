<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

session_start();
if (!isset($_SESSION["usuario"])){
    header("Location: ../../index.php");
    exit;
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);


require_once "../../dao/Conexao.php";
$pdo = Conexao::connect();
require_once '../../dao/FamiliarDAO.php';
$idAtendido = filter_input(INPUT_POST, 'idatendido', FILTER_VALIDATE_INT);
if ($idAtendido < 1) {
    http_response_code(400);
    exit;
}

$familiares = (new FamiliarDAO($pdo))->listar($idAtendido);
foreach ($familiares as &$familiar) {
    unset($familiar['telefone']);
    $cpf = $familiar['cpf'];
    $familiar['cpf'] = $cpf ? substr($cpf, 0, 3) . '.***.***-' . substr($cpf, -2) : null;
}
echo json_encode($familiares);
