<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["usuario"])) {
    header("Location: ../../index.php");
    exit();
} else {
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 11, 7);

require_once "../../dao/Conexao.php";

try {

    $idDependente = filter_input(INPUT_POST, 'id_dependente', FILTER_VALIDATE_INT);

    $idFuncionario = filter_input(INPUT_POST, 'id_funcionario', FILTER_VALIDATE_INT);

    if (!$idDependente || $idDependente < 1) {
        throw new InvalidArgumentException('O id do dependente não está dentro dos limites permitidos.');
    }

    if (!$idFuncionario || $idFuncionario < 1) {
        throw new InvalidArgumentException('O id do funcionário não está dentro dos limites permitidos.');
    }

    $pdo = Conexao::connect();

    require_once '../../dao/FuncionarioDAO.php';
    $stmt = $pdo->prepare('DELETE FROM funcionario_dependentes
        WHERE id_dependente = ? AND id_funcionario = ?
        AND NOT EXISTS (SELECT 1 FROM funcionario_dependentes_docs d
            WHERE d.id_dependente = funcionario_dependentes.id_dependente)');
    $stmt->execute([$idDependente, $idFuncionario]);
    if (!$stmt->rowCount()) {
        $docs = $pdo->prepare('SELECT 1 FROM funcionario_dependentes_docs d
            JOIN funcionario_dependentes v ON v.id_dependente = d.id_dependente
            WHERE v.id_dependente = ? AND v.id_funcionario = ? LIMIT 1');
        $docs->execute([$idDependente, $idFuncionario]);
        throw new InvalidArgumentException($docs->fetchColumn()
            ? 'O dependente possui documentos vinculados e não pode ser removido.'
            : 'Dependente não encontrado para este funcionário.');
    }
    echo json_encode((new FuncionarioDAO($pdo))->listarDependentes($idFuncionario));
} catch (InvalidArgumentException $e) {
    echo json_encode(['erro' => $e->getMessage()]);
} catch (PDOException $e) {
    // A FK impede a remoção mesmo se um anexo for cadastrado simultaneamente.
    echo json_encode(['erro' => ($e->errorInfo[1] ?? null) === 1451
        ? 'O dependente possui documentos vinculados e não pode ser removido.'
        : 'Erro ao remover o dependente.']);
}
