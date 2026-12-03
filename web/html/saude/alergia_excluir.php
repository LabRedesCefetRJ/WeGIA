<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if(session_status() === PHP_SESSION_NONE)
    iniciarSessaoWeb();

if (!isset($_SESSION["usuario"])) {
    header("Location: ../index.php");
    exit();
}else{
    session_regenerate_id();
}

// Verifica Permissão do Usuário
require_once '../permissao/permissao.php';
permissao($_SESSION['id_pessoa'], 53, 7);

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'Conexao.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'EnfermidadeSaude.php';
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';

$idEnfermidade = filter_input(INPUT_GET, 'id_enfermidade', FILTER_VALIDATE_INT);
$idFichaMedica = filter_input(INPUT_GET, 'id_fichamedica', FILTER_VALIDATE_INT);

try {
    if (!$idEnfermidade || !$idFichaMedica) {
        throw new InvalidArgumentException('Parâmetros inválidos para exclusão de alergia.', 400);
    }

    $enfermidade = new EnfermidadeSaude($idEnfermidade);

    if($enfermidade->delete($idFichaMedica) === false)
        throw new LogicException('Erro na operação de remoção de uma enfermidade de um paciente.', 500);

    $sql = "SELECT sf.id_enfermidade, sf.id_CID, sf.data_diagnostico, sf.status, stc.descricao
            FROM saude_enfermidades sf
            JOIN saude_tabelacid stc ON sf.id_CID = stc.id_CID
            WHERE stc.CID LIKE 'T78.4%' AND sf.status = 1 AND sf.id_fichamedica = :idFichaMedica";

    $pdo = Conexao::connect();
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':idFichaMedica', $idFichaMedica, PDO::PARAM_INT);
    $stmt->execute();

    $alergias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($alergias);
} catch (Exception $e) {
    Util::tratarException($e);
}
