<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if(session_status()===PHP_SESSION_NONE)
    iniciarSessaoWeb();

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

require_once ROOT .'/html/permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 91);
if (!isset($id_funcionario) && !isset($id_almoxarifado)) {
    header("Location: ". WWW ."html/geral/cadastrar_permissoes.php?msg=Preencha todos os campos antes de prosseguir!&flag=warn");
}
extract($_REQUEST);

if (!isset($_SESSION['usuario'])) {
    header("Location: ". WWW ."html/index.php");
    exit;
}

require_once ROOT . '/dao/Conexao.php';
$pdo = Conexao::connect();

$stmt = $pdo->prepare("SELECT * FROM almoxarife WHERE id_funcionario=:idFuncionario AND id_almoxarifado=:idAlmoxarifado");

$stmt->bindParam(':idFuncionario', $id_funcionario);
$stmt->bindParam(':idAlmoxarifado', $id_almoxarifado);

$stmt->execute();

if ($stmt->rowCount() > 0) {
    header("Location: " . WWW . "html/geral/cadastrar_permissoes.php?msg=Funcionário já cadastrado para o Almoxarifado escolhido!&flag=warn");
    exit;
} else {
    try {
        $stmt2 = $pdo->prepare("INSERT INTO almoxarife (id_funcionario, id_almoxarifado) VALUES (:idFuncionario , :idAlmoxarifado)");

        $stmt2->bindParam(':idFuncionario', $id_funcionario);
        $stmt2->bindParam(':idAlmoxarifado', $id_almoxarifado);

        $stmt2->execute();

        header("Location: " . WWW . "html/geral/cadastrar_permissoes.php?msg=Funcionário cadastrado como almoxarife!&flag=success");
        exit;
    } catch (PDOException $e) {
        header("Location: " . WWW . "html/geral/cadastrar_permissoes.php?msg=Erro: &flag=erro&log={$e->getMessage()}");
        exit;
    }
}
