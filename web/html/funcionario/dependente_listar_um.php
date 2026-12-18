<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

session_start();
if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit;
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 11, 7);

require_once '../../dao/DependenteDAO.php';
require_once '../../dao/Conexao.php';
$id = filter_input(INPUT_POST, 'id_dependente', FILTER_VALIDATE_INT);
if ($id < 1) {
    http_response_code(400);
    exit;
}

try {
    $dados = (new DependenteDAO(Conexao::connect()))->buscarPorId($id);
    if (!$dados) {
        http_response_code(404);
    }
    echo json_encode($dados);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao consultar o cadastro.']);
}
