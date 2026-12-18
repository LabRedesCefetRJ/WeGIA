<?php
require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if(session_status()===PHP_SESSION_NONE)
    session_start();

require_once dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'config.php';

require_once ROOT .'/html/permissao/permissao.php';
require_once ROOT . '/classes/Csrf.php';
require_once ROOT . '/dao/Conexao.php';

if(!isset($_SESSION['usuario'], $_SESSION['id_pessoa'])){
    header('Location:' . WWW . 'html/index.php');
    exit;
}

permissao($_SESSION['id_pessoa'], 91);
try{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new InvalidArgumentException('Requisição inválida.');
    }

    if (!isset($_POST['csrf_token']) ||
        !Csrf::validateToken($_POST['csrf_token'])) {

        throw new InvalidArgumentException(
            'O Token CSRF informado é inválido.'
        );
    }

    $id_funcionario = filter_var(
        $_POST['id_funcionario'] ?? null,
        FILTER_VALIDATE_INT
    );

    $ids_almoxarifados = $_POST['id_almoxarifado'] ?? [];

    if (!$id_funcionario || $id_funcionario < 1) {
        throw new InvalidArgumentException(
            'Selecione um funcionário válido.'
        );
    }

    if (!is_array($ids_almoxarifados) ||
        count($ids_almoxarifados) === 0) {

        throw new InvalidArgumentException(
            'Selecione pelo menos um almoxarifado.'
        );
    }

    $ids_almoxarifados = array_values(array_unique(array_filter(
        array_map(
            'filter_var',
            $ids_almoxarifados,
            array_fill(
                0,
                count($ids_almoxarifados),
                FILTER_VALIDATE_INT
            )
        ),
        function ($id) {
            return $id !== false &&
                $id !== null &&
                $id > 0;
        }
    )));

    $pdo = Conexao::connect();

    $stmtFuncionario = $pdo->prepare(
        'SELECT COUNT(*)
        FROM funcionario
        WHERE id_funcionario = :id'
    );

    $stmtFuncionario->execute([
        ':id' => $id_funcionario
    ]);

    if ((int) $stmtFuncionario->fetchColumn() === 0) {
        throw new InvalidArgumentException(
            'O funcionário selecionado não foi encontrado.'
        );
    }
    $placeholders = implode(
        ',',
        array_fill(0, count($ids_almoxarifados), '?')
    );

    $stmtAlmoxarifados = $pdo->prepare(
        "SELECT id_almoxarifado
        FROM almoxarifado
        WHERE id_almoxarifado IN ($placeholders)"
    );

    $stmtAlmoxarifados->execute($ids_almoxarifados);

    $idsEncontrados = array_map(
        'intval',
        $stmtAlmoxarifados->fetchAll(PDO::FETCH_COLUMN)
    );

    if (count($idsEncontrados) !== count($ids_almoxarifados)) {
        throw new InvalidArgumentException(
            'Um ou mais almoxarifados selecionados não foram encontrados.'
        );
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT 1
        FROM almoxarife
        WHERE id_funcionario = :idFuncionario
        AND id_almoxarifado = :idAlmoxarifado
    ");

    $stmt2 = $pdo->prepare("
        INSERT INTO almoxarife
        (id_funcionario, id_almoxarifado)
        VALUES (:idFuncionario, :idAlmoxarifado)
    ");

    $inseridos = 0;
    $duplicados = 0;

    foreach ($ids_almoxarifados as $id_almoxarifado) {

        $stmt->bindValue(':idFuncionario', $id_funcionario);
        $stmt->bindValue(':idAlmoxarifado', $id_almoxarifado);

        $stmt->execute();

        if ($stmt->fetch()) {
            $duplicados++;
            continue;
        }

        $stmt2->bindValue(':idFuncionario', $id_funcionario);
        $stmt2->bindValue(':idAlmoxarifado', $id_almoxarifado);

        $stmt2->execute();

        $inseridos++;
    }

    $pdo->commit();

    $pagina = WWW . "html/geral/cadastrar_permissoes.php";

    if ($inseridos === 0) {

        $mensagem =
            'O funcionário já estava cadastrado em todos os almoxarifados selecionados!';

        $flag = 'warn';

    } else {

        $mensagem =
            $inseridos . ' almoxarifado(s) cadastrado(s) para o funcionário.';

        if ($duplicados > 0) {
            $mensagem .=
                ' ' . $duplicados .
                ' vínculo(s) já existente(s) foram ignorados.';
        }

        $flag = 'success';
    }

    header(
        'Location: ' . $pagina .
        '?msg=' . urlencode($mensagem) .
        '&flag=' . $flag
    );

    exit;

} catch (InvalidArgumentException $e) {

    header(
        "Location: " . WWW .
        "html/geral/cadastrar_permissoes.php?msg=" .
        urlencode($e->getMessage()) .
        "&flag=warn"
    );
    exit;

} catch (PDOException $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    header(
        "Location: " . WWW .
        "html/geral/cadastrar_permissoes.php?msg=Erro ao cadastrar almoxarife!&flag=erro"
    );
    exit;
}