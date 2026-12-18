<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit(); 
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);
require_once '../../dao/Conexao.php';
require_once '../../classes/Util.php';

$descricao = trim((string)filter_input(INPUT_POST, 'descricao', FILTER_UNSAFE_RAW));
if (!Util::validarDescricaoParentesco($descricao)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Informe um parentesco de até 128 caracteres. Use letras e, entre elas, apenas espaço, hífen, apóstrofo ou acento grave.']);
    exit;
}

try {
    $stmt = Conexao::connect()->prepare('INSERT INTO parentesco (descricao) VALUES (:descricao)');
    $stmt->execute([':descricao' => $descricao]);
    echo json_encode(['mensagem' => 'Parentesco cadastrado com sucesso.']);
} catch (PDOException $e) {
    $duplicado = ($e->errorInfo[1] ?? null) === 1062;
    http_response_code($duplicado ? 409 : 500);
    echo json_encode(['erro' => $duplicado ? 'Parentesco já cadastrado.' : 'Erro ao adicionar parentesco.']);
}
