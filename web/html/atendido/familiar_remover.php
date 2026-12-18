<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';
if (session_status() === PHP_SESSION_NONE)
    session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit;
} else {
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 12, 7);

require_once "../../dao/Conexao.php";

require_once '../../dao/FamiliarDAO.php';
$idFamiliar = filter_input(INPUT_POST, 'id_dependente', FILTER_VALIDATE_INT);
$idAtendido = filter_input(INPUT_POST, 'idatendido', FILTER_VALIDATE_INT);
if ($idFamiliar < 1 || $idAtendido < 1) {
    echo json_encode(['erro' => 'Identificação do familiar ou atendido inválida.']);
    exit;
}

try {
    $pdo = Conexao::connect();
    $stmt = $pdo->prepare('DELETE FROM atendido_familiares WHERE id_familiar = ? AND id_atendido = ?');
    $stmt->execute([$idFamiliar, $idAtendido]);
    if (!$stmt->rowCount()) {
        echo json_encode(['erro' => 'Familiar não encontrado para este atendido.']);
        exit;
    }
    echo json_encode((new FamiliarDAO($pdo))->listar($idAtendido));
} catch (PDOException $e) {
    echo json_encode(['erro' => 'Erro ao remover o familiar.']);
}
