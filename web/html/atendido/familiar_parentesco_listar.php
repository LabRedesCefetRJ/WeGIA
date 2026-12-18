<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

session_start();
if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit;
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);

require_once "../../dao/Conexao.php";
try {
    $pdo = Conexao::connect();
    $parentesco = $pdo->query("SELECT id_parentesco AS idatendido_parentesco, descricao AS parentesco FROM parentesco ORDER BY descricao ASC;");
    $parentesco = $parentesco->fetchAll(PDO::FETCH_ASSOC);
    $parentesco = json_encode($parentesco);
    echo $parentesco;
} catch (PDOException $e) {
    echo "Erro ao acessar os dados da tabela: " . $e->getMessage();
}