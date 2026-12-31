<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

iniciarSessaoWeb();
if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 11, 7);

require_once "../../dao/Conexao.php";

try{
    $pdo = Conexao::connect();
    $resultado = $pdo->query("SELECT * FROM funcionario_dependente_parentesco ORDER BY descricao ASC;");
    $parentescos = $resultado->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($parentescos as $index => $parentesco){
        $parentescos[$index]['descricao'] = htmlspecialchars($parentesco['descricao']);
    }

    echo json_encode($parentescos);
}catch(PDOException $e){
    http_response_code(500);
    echo json_encode(['erro' => 'Erro no servidor ao buscar parentescos.']);
    exit();
}